<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SingleLoginManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.driver' => 'database']);
    }

    public function test_registration_creates_pending_account_without_logging_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Pendaftaran Petugas')
            ->assertSee('Tepat 8 karakter')
            ->assertSee('maxlength="8"', false)
            ->assertSee('password-visibility', false)
            ->assertSee('akun harus disetujui admin sebelum dapat digunakan untuk masuk');

        $this->post(route('register.post'), [
            'name' => 'Petugas Baru',
            'email' => '  PETUGAS@DLH.TEST ',
            'password' => 'Kuat123!',
            'password_confirmation' => 'Kuat123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Pendaftaran berhasil dikirim. Silakan menunggu persetujuan admin sebelum masuk.');

        $user = User::where('email', 'petugas@dlh.test')->firstOrFail();
        $this->assertTrue(Hash::check('Kuat123!', $user->password));
        $this->assertNull($user->approved_at);
        $this->assertFalse($user->is_admin);
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_pending_account_cannot_sign_in_before_admin_approval(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'Kuat123!',
            'approved_at' => null,
        ]);

        $this->from(route('login'))->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'Kuat123!',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Akun Anda masih menunggu persetujuan admin.',
            ]);

        $this->assertGuest();
    }

    public function test_registration_rejects_password_without_all_complexity_rules(): void
    {
        $this->from(route('register'))->post(route('register.post'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@dlh.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'petugas@dlh.test']);
    }

    public function test_registration_rejects_password_longer_than_eight_characters(): void
    {
        $this->from(route('register'))->post(route('register.post'), [
            'name' => 'Petugas Baru',
            'email' => 'petugas@dlh.test',
            'password' => 'Kuat123!Lebih',
            'password_confirmation' => 'Kuat123!Lebih',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'petugas@dlh.test']);
    }

    public function test_login_page_has_forgot_password_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa Kata Sandi?')
            ->assertSee(route('password.request'), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset Kata Sandi')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_password_can_be_reset_using_registered_email_and_new_password(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'Lama123!',
        ]);

        $this->from(route('password.request'))->post(route('password.reset'), [
            'email' => '  PETUGAS@DLH.TEST  ',
            'password' => 'Baru456!',
            'password_confirmation' => 'Baru456!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi berhasil direset. Silakan masuk menggunakan kata sandi baru.');

        $user->refresh();
        $this->assertTrue(Hash::check('Baru456!', $user->password));

        $this->post(route('login.post'), [
            'email' => 'petugas@dlh.test',
            'password' => 'Baru456!',
        ])
            ->assertRedirect(route('dashboard'));
    }

    public function test_password_reset_rejects_unknown_email_and_weak_password(): void
    {
        $this->from(route('password.request'))->post(route('password.reset'), [
            'email' => 'tidakada@dlh.test',
            'password' => 'Baru456!',
            'password_confirmation' => 'Baru456!',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'Lama123!',
        ]);

        $this->from(route('password.request'))->post(route('password.reset'), [
            'email' => $user->email,
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('password');
    }

    public function test_existing_approved_user_can_sign_in(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@dlh.test',
            'password' => 'rahasia123',
        ]);

        $response = $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->withCookie(
            config('session.cookie'),
            $response->getCookie(config('session.cookie'))->getValue()
        );
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_admin_can_approve_pending_accounts(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
        ]);
        $pendingUser = User::factory()->create([
            'approved_at' => null,
        ]);
        $loginResponse = $this->post(route('login.post'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->withCookie(config('session.cookie'), $loginResponse->getCookie(config('session.cookie'))->getValue());

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee($pendingUser->email)
            ->assertSee('Persetujuan Akun Petugas');

        $this->post(route('admin.users.approve', $pendingUser))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', "Akun {$pendingUser->name} telah disetujui.");

        $this->assertNotNull($pendingUser->fresh()->approved_at);
    }

    public function test_non_admin_cannot_manage_account_approvals(): void
    {
        $user = User::factory()->create(['is_admin' => false]);
        $loginResponse = $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->withCookie(config('session.cookie'), $loginResponse->getCookie(config('session.cookie'))->getValue());

        $this->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_only_one_active_session_can_be_acquired(): void
    {
        $manager = app(SingleLoginManager::class);
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $this->assertTrue($manager->acquire($firstUser, 'first-session'));
        $this->assertFalse($manager->acquire($secondUser, 'second-session'));

        $manager->release($firstUser, 'first-session');
        $this->assertTrue($manager->acquire($secondUser, 'second-session'));
    }

    public function test_login_is_rejected_while_another_session_is_active(): void
    {
        $activeUser = User::factory()->create();
        $attemptingUser = User::factory()->create();
        app(SingleLoginManager::class)->acquire($activeUser, 'active-session');

        $this->from(route('login'))->post(route('login.post'), [
            'email' => $attemptingUser->email,
            'password' => 'password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Akun sedang digunakan pada sesi lain. Silakan coba lagi setelah pengguna tersebut keluar atau sesinya berakhir.',
            ]);

        $this->assertDatabaseHas('active_login', [
            'id' => 1,
            'user_id' => $activeUser->id,
            'session_id' => 'active-session',
        ]);
        $this->assertGuest();
    }

    public function test_login_lock_with_a_missing_persisted_session_is_recovered(): void
    {
        $manager = app(SingleLoginManager::class);
        $orphanedUser = User::factory()->create();
        $newUser = User::factory()->create();

        $this->assertTrue($manager->acquire($orphanedUser, 'orphaned-session'));
        DB::table('active_login')->where('id', 1)->update([
            'last_activity_at' => now()->subMinute(),
        ]);

        $this->assertTrue($manager->acquire($newUser, 'new-session'));
        $this->assertDatabaseHas('active_login', [
            'id' => 1,
            'user_id' => $newUser->id,
            'session_id' => 'new-session',
        ]);
    }

    public function test_logout_releases_the_single_active_login_lock(): void
    {
        $user = User::factory()->create();
        $loginResponse = $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->withCookie(config('session.cookie'), $loginResponse->getCookie(config('session.cookie'))->getValue());

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertDatabaseHas('active_login', [
            'id' => 1,
            'user_id' => null,
            'session_id' => null,
        ]);
    }
}
