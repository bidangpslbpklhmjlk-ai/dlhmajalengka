<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureSessionAuthenticated;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian closed registration: registrasi/lupa password mandiri ditutup,
 * akun dikelola Administrator.
 */
class ClosedRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia123!';

    private function makeAdmin(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'fullname' => 'ADMIN UJI',
            'email' => 'admin@uji.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_ADMIN,
        ], $attributes));
    }

    private function makeUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'fullname' => 'USER UJI',
            'email' => 'user@uji.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_USER,
        ], $attributes));
    }

    public function test_public_registration_and_forgot_password_endpoints_are_unavailable(): void
    {
        $this->postJson('/api/register', [])->assertStatus(404);
        $this->postJson('/api/register/request-otp', [])->assertStatus(404);
        $this->postJson('/api/register/verify-otp', [])->assertStatus(404);
        $this->postJson('/api/password/forgot', [])->assertStatus(404);
        $this->postJson('/api/password/verify-otp', [])->assertStatus(404);
        $this->postJson('/api/password/reset', [])->assertStatus(404);
    }

    public function test_admin_can_create_user_with_email_and_password(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $response = $this->postJson('/api/admin/users', [
            'fullname' => 'Petugas Uji',
            'email' => 'petugas@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'phone' => '08123456789',
            'role' => 'user',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'petugas@uji.test')
            ->assertJsonPath('user.role', 'user');

        $user = User::query()->where('email', 'petugas@uji.test')->firstOrFail();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_admin_created_account_can_login_immediately(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);
        $this->postJson('/api/admin/users', [
            'fullname' => 'Petugas Uji',
            'email' => 'petugas@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'phone' => '08123456789',
            'role' => 'user',
        ])->assertStatus(201);

        $this->post('/logout'); // clear actingAs session state
        $this->postJson('/api/login', [
            'email' => 'petugas@uji.test',
            'password' => self::PASSWORD,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'petugas@uji.test');
    }

    public function test_regular_user_cannot_access_admin_user_management(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->getJson('/api/admin/users')->assertStatus(403);
        $this->postJson('/api/admin/users', [
            'email' => 'baru@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertStatus(403);
    }

    public function test_admin_can_update_email_and_password_without_old_password(): void
    {
        $admin = $this->makeAdmin();
        $target = $this->makeUser(['email' => 'lama@uji.test']);
        $this->actingAs($admin);

        $this->postJson('/api/admin/users/'.$target->id, [
            'fullname' => 'User Baru',
            'email' => 'baru@uji.test',
            'password' => 'Baru123!@#',
            'password_confirmation' => 'Baru123!@#',
            'phone' => '08999999999',
            'role' => 'user',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'baru@uji.test');

        $target->refresh();
        $this->assertSame('baru@uji.test', $target->email);
        $this->assertTrue(Hash::check('Baru123!@#', $target->password));
    }

    public function test_deleted_account_cannot_login(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser(['email' => 'hapus@uji.test']);
        $this->actingAs($admin);

        $this->postJson('/api/admin/users/'.$user->id.'/delete', [])->assertOk();
        $this->assertDatabaseMissing('users', ['email' => 'hapus@uji.test']);

        $this->postJson('/api/login', [
            'email' => 'hapus@uji.test',
            'password' => self::PASSWORD,
        ])->assertStatus(401);
    }

    public function test_last_active_admin_cannot_be_deleted_or_demoted(): void
    {
        $target = $this->makeAdmin();
        $actor = $this->makeAdmin([
            'email' => 'admin-nonaktif@uji.test',
            'is_disabled' => true,
        ]);

        // Actor berbeda dari target agar guard akun sendiri tidak menutupi guard admin terakhir.
        $this->withoutMiddleware(EnsureSessionAuthenticated::class);
        $this->actingAs($actor);

        $this->postJson('/api/admin/users/'.$target->id, [
            'fullname' => $target->fullname,
            'email' => $target->email,
            'phone' => '08123456789',
            'role' => 'user',
            'password' => 'Baru123!@#',
            'password_confirmation' => 'Baru123!@#',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'Tidak dapat menurunkan role administrator terakhir yang masih aktif.');

        $this->postJson('/api/admin/users/'.$target->id.'/delete', [])->assertStatus(422)
            ->assertJsonPath('message', 'Tidak dapat menghapus administrator terakhir yang masih aktif.');
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => User::ROLE_ADMIN]);
    }

    public function test_admin_cannot_create_duplicate_email(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser(['email' => 'duplikat@uji.test']);
        $this->actingAs($admin);

        $this->postJson('/api/admin/users', [
            'fullname' => 'Duplikat',
            'email' => 'duplikat@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'phone' => '08123456789',
            'role' => 'user',
        ])->assertStatus(409);
    }
}
