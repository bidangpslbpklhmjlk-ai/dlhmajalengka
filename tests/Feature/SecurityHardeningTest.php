<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian pengamanan autentikasi, token, validasi, dan eksposur informasi.
 * Fokus pada perubahan perilaku yang diperkenalkan oleh hardening.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia123!';

    /**
     * Buat user uji untuk skenario hardening keamanan.
     */
    private function makeUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'fullname' => 'PETUGAS UJI',
            'email' => 'petugas@uji.test',
            'phone' => '0800',
            'password' => self::PASSWORD,
            'bio' => 'uji keamanan',
        ], $attributes));
    }

    /**
     * Menguji: test login uses one generic error for unknown email and wrong password.
     */
    public function test_login_uses_one_generic_error_for_unknown_email_and_wrong_password(): void
    {
        $this->makeUser();

        $unknown = $this->postJson('/api/login', [
            'email' => 'tidak-ada@uji.test',
            'password' => self::PASSWORD,
        ])->assertStatus(401)->assertJsonPath('success', false);

        $wrongPassword = $this->postJson('/api/login', [
            'email' => 'petugas@uji.test',
            'password' => 'Salah123!',
        ])->assertStatus(401)->assertJsonPath('success', false);

        $this->assertSame($unknown->json('message'), $wrongPassword->json('message'));
        $this->assertStringNotContainsString('tidak ditemukan', (string) $unknown->json('message'));
    }

    /**
     * Menguji: test login does not issue a bearer token.
     */
    public function test_login_does_not_issue_a_bearer_token(): void
    {
        $user = $this->makeUser();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertArrayNotHasKey('api_token', $response->json());
        $this->assertNull($user->fresh()->api_token_hash);
    }

    /**
     * Menguji: test logout returns 401 without an authenticated session.
     */
    public function test_logout_returns_401_without_an_authenticated_session(): void
    {
        $this->postJson('/api/logout')
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    /**
     * Menguji: test login is throttled after repeated failures.
     */
    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $user = $this->makeUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'Salah123!',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(429);
    }

    /**
     * Menguji: registrasi publik tertutup dan akun dibuat admin dengan password kuat.
     */
    public function test_public_registration_is_closed_and_admin_creates_strong_password_account(): void
    {
        $this->postJson('/api/register/request-otp', [
            'fullname' => 'PETUGAS BARU',
            'email' => 'baru@uji.test',
            'password' => self::PASSWORD,
        ])->assertStatus(404);

        $admin = $this->makeUser(['role' => User::ROLE_ADMIN, 'email' => 'admin@uji.test']);
        $this->actingAs($admin);

        $this->postJson('/api/admin/users', [
            'fullname' => 'Baru Uji',
            'email' => 'baru@uji.test',
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
            'phone' => '08123456789',
            'role' => 'user',
        ])->assertStatus(422);

        $this->postJson('/api/admin/users', [
            'fullname' => 'Baru Uji',
            'email' => 'baru@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'phone' => '08123456789',
            'role' => 'user',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $created = User::query()->where('email', 'baru@uji.test')->firstOrFail();
        $this->assertTrue(Hash::check(self::PASSWORD, $created->password));
    }

    /**
     * Menguji: perubahan password profil mandiri tidak tersedia pada closed registration.
     */
    public function test_profile_self_password_change_is_not_available(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'new_password' => 'Baru123!@#',
        ])->assertStatus(200);

        $this->postJson('/api/logout')->assertOk();
        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Baru123!@#',
        ])->assertStatus(401);
        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);
    }

    /**
     * Menguji: test profile rejects untrusted photo url.
     */
    public function test_profile_rejects_untrusted_photo_url(): void
    {
        $user = $this->makeUser(['photo_path' => 'uploads/profile/aman.jpg']);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->postJson('/api/profile', [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'photo' => 'https://pihak-ketiga.example/track.png',
        ])->assertStatus(422)->assertJsonPath('success', false);

        $this->assertSame('uploads/profile/aman.jpg', $user->fresh()->photo_path);
    }

    /**
     * Menguji: test health endpoint does not expose database details.
     */
    public function test_health_endpoint_does_not_expose_database_details(): void
    {
        $response = $this->getJson('/api/health')->assertStatus(200)->assertJsonPath('success', true);
        $payload = $response->json();

        $this->assertArrayNotHasKey('total_master_trucks', $payload);
        $this->assertStringNotContainsString('db_ritasi', (string) $payload['message']);
    }

    /**
     * Menguji: konfigurasi sesi menjaga login tetap aktif dan aman.
     */
    public function test_session_configuration_keeps_users_logged_in_safely(): void
    {
        $this->assertGreaterThanOrEqual(43200, (int) config('session.lifetime'));
        $this->assertFalse((bool) config('session.expire_on_close'));
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }
}
