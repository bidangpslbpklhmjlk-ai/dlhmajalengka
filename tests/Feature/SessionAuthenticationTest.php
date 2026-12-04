<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pengujian autentikasi berbasis sesi Laravel (menggantikan Bearer token). */
class SessionAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia123!';

    /**
     * Buat user uji untuk skenario autentikasi sesi.
     */
    private function makeUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'fullname' => 'PETUGAS SESSI',
            'email' => 'sesi@uji.test',
            'phone' => '0801',
            'password' => self::PASSWORD,
            'bio' => 'uji sesi',
        ], $attributes));
    }

    /**
     * Menguji: test login creates authenticated session and records user id.
     */
    public function test_login_creates_authenticated_session_and_records_user_id(): void
    {
        // phpunit.xml memakai driver array; paksa driver database untuk
        // membuktikan kolom sessions.user_id benar-benar terisi di produksi.
        config(['session.driver' => 'database']);

        $user = $this->makeUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('sessions', ['user_id' => $user->id]);
    }

    /**
     * Menguji: test login response does not issue an api token.
     */
    public function test_login_response_does_not_issue_an_api_token(): void
    {
        $user = $this->makeUser();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->assertArrayNotHasKey('api_token', $response->json());
        $this->assertNull($user->fresh()->api_token_hash);
    }

    /**
     * Menguji: test protected endpoint returns 401 json for guest.
     */
    public function test_protected_endpoint_returns_401_json_for_guest(): void
    {
        $this->getJson('/api/profile')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Sesi login tidak valid. Silakan login kembali.');
    }

    /**
     * Menguji: test authenticated session can access protected endpoint.
     */
    public function test_authenticated_session_can_access_protected_endpoint(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('user.email', $user->email);
    }

    /**
     * Menguji: test session endpoint reports current login state.
     */
    public function test_session_endpoint_reports_current_login_state(): void
    {
        $this->getJson('/api/session')
            ->assertStatus(200)
            ->assertJsonPath('authenticated', false);

        $user = $this->makeUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->getJson('/api/session')
            ->assertStatus(200)
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('user.id', $user->id);
    }

    /**
     * Menguji: test logout invalidates the session on the server.
     */
    public function test_logout_invalidates_the_session_on_the_server(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(200);

        $this->postJson('/api/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertGuest();
        $this->getJson('/api/profile')->assertStatus(401);
    }

    /**
     * Menguji: test login page renders csrf meta tag for javascript clients.
     */
    public function test_login_page_renders_csrf_meta_tag_for_javascript_clients(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('name="csrf-token"', false);
    }

    /**
     * Menguji: perubahan password oleh admin mengakhiri sesi pengguna terkait.
     */
    public function test_admin_password_change_invalidates_user_sessions(): void
    {
        $admin = $this->makeUser(['email' => 'admin@uji.test', 'role' => User::ROLE_ADMIN]);
        $user = $this->makeUser(['email' => 'user@uji.test', 'role' => User::ROLE_USER]);

        DB::table('sessions')->insert([
            'id' => 'test-session-user',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin)
            ->postJson('/api/admin/users/'.$user->id, [
                'fullname' => 'User Uji',
                'email' => $user->email,
                'phone' => '08123456789',
                'role' => 'user',
                'password' => 'Baru123!@#',
                'password_confirmation' => 'Baru123!@#',
            ])->assertOk();

        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    /**
     * Menguji: test stale session hash on api request returns json 401 not redirect.
     */
    public function test_stale_session_hash_on_api_request_returns_json_401_not_redirect(): void
    {
        $user = $this->makeUser();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertOk();

        // Simulasikan hash password basi di sesi (persis yang dicek
        // AuthenticateSession saat password berubah di perangkat lain).
        session()->put('password_hash_web', 'hash-sesi-basi');

        $response = $this->getJson('/api/profile');

        $response->assertStatus(401);
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
    }

    /**
     * Menguji: test app page renders csrf meta tag for javascript clients.
     */
    public function test_app_page_renders_csrf_meta_tag_for_javascript_clients(): void
    {
        $this->followingRedirects()->get('/')
            ->assertStatus(200)
            ->assertSee('name="csrf-token"', false);
    }
}
