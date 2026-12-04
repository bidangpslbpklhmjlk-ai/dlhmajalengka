<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureSessionAuthenticated;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserLifecycleTest extends TestCase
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

    public function test_disabled_user_cannot_login(): void
    {
        $user = $this->makeUser(['is_disabled' => true, 'disabled_at' => now()]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertStatus(403)->assertJsonPath('success', false);
    }

    public function test_admin_can_disable_and_enable_user(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser(['email' => 'petugas@uji.test']);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}/toggle-disabled")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.is_disabled', true);

        $user->refresh();
        $this->assertTrue((bool) $user->is_disabled);
        $this->assertNotNull($user->disabled_at);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}/toggle-disabled")
            ->assertOk()
            ->assertJsonPath('user.is_disabled', false);
    }

    public function test_admin_cannot_disable_self_or_last_admin(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}/toggle-disabled")
            ->assertStatus(422);

        $admin2 = $this->makeAdmin(['email' => 'admin2@uji.test', 'fullname' => 'ADMIN DUA']);
        // admin can disable admin2? yes, another admin exists (self)
        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin2->id}/toggle-disabled")
            ->assertOk();
    }

    public function test_last_active_admin_cannot_be_disabled_by_another_disabled_admin(): void
    {
        $target = $this->makeAdmin();
        $actor = $this->makeAdmin([
            'email' => 'admin-nonaktif-toggle@uji.test',
            'is_disabled' => true,
        ]);

        $this->withoutMiddleware(EnsureSessionAuthenticated::class);
        $this->actingAs($actor)
            ->postJson("/api/admin/users/{$target->id}/toggle-disabled")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tidak dapat menonaktifkan administrator terakhir yang masih aktif.');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'is_disabled' => 0]);
    }

    public function test_admin_can_change_password_only_for_user_without_phone(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser([
            'fullname' => 'Belum diisi',
            'email' => 'belum-diisi@uji.test',
            'phone' => null,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}", [
                'password' => 'RahasiaBaru123!',
                'password_confirmation' => 'RahasiaBaru123!',
                'password_only' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('RahasiaBaru123!', (string) $fresh->password));
        $this->assertSame('Belum diisi', $fresh->fullname);
        $this->assertSame('belum-diisi@uji.test', $fresh->email);
        $this->assertNull($fresh->phone);
        $this->assertSame(User::ROLE_USER, $fresh->role);

        $audit = AuditLog::query()
            ->where('action', 'user.updated')
            ->where('target_id', $user->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertTrue((bool) $audit->metadata['password_only']);
    }

    public function test_password_only_ignores_profile_fields_sent_by_client(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser(['email' => 'profil-asli@uji.test']);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}", [
                'fullname' => 'NAMA DIUBAH',
                'email' => 'profil-baru@uji.test',
                'phone' => '0899',
                'role' => User::ROLE_ADMIN,
                'password' => 'RahasiaBaru123!',
                'password_confirmation' => 'RahasiaBaru123!',
                'password_only' => true,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $fresh = $user->fresh();
        $this->assertSame('USER UJI', $fresh->fullname);
        $this->assertSame('profil-asli@uji.test', $fresh->email);
        $this->assertSame(User::ROLE_USER, $fresh->role);
        $this->assertTrue(Hash::check('RahasiaBaru123!', (string) $fresh->password));
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->makeAdmin();
        $other = $this->makeAdmin(['email' => 'other@uji.test']);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}/delete")
            ->assertStatus(422);
    }

    public function test_admin_cannot_delete_user_with_operational_data(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser(['email' => 'petugas@uji.test']);

        $periodId = DB::table('periods')->insertGetId([
            'title' => 'PERIODE TEST',
            'date_key' => '2026-11-20',
            'is_closed' => false,
            'saved_at' => now(),
            'updated_at' => now(),
            'user_id' => $user->id,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}/delete")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('periods', ['id' => $periodId]);
    }

    public function test_admin_can_delete_clean_user_without_operational_data(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser(['email' => 'clean@uji.test']);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}/delete")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_edit_own_account_except_password(): void
    {
        $admin = $this->makeAdmin([
            'fullname' => 'ADMIN ASLI',
            'email' => 'admin@uji.test',
            'phone' => '0811111111',
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}", [
                'fullname' => 'NAMA DIUBAH',
                'email' => 'admin-baru@uji.test',
                'phone' => '0822222222',
                'role' => User::ROLE_ADMIN,
                'password' => 'RahasiaBaru123!',
                'password_confirmation' => 'RahasiaBaru123!',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $admin->refresh();
        $this->assertSame('ADMIN ASLI', $admin->fullname);
        $this->assertSame('admin@uji.test', $admin->email);
        $this->assertSame('0811111111', $admin->phone);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
    }

    public function test_admin_can_change_own_password_only(): void
    {
        $admin = $this->makeAdmin([
            'fullname' => 'ADMIN ASLI',
            'email' => 'admin@uji.test',
            'phone' => '0811111111',
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}", [
                'password' => 'RahasiaBaru123!',
                'password_confirmation' => 'RahasiaBaru123!',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $admin->refresh();
        $this->assertSame('ADMIN ASLI', $admin->fullname);
        $this->assertSame('admin@uji.test', $admin->email);
        $this->assertSame('0811111111', $admin->phone);
        $this->assertTrue(Hash::check('RahasiaBaru123!', $admin->password));
    }

    public function test_validation_lengths_match_user_table_columns(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();

        $this->actingAs($admin)
            ->postJson('/api/admin/users', [
                'email' => str_repeat('a', 92).'@uji.test',
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])
            ->assertUnprocessable();

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$user->id}", [
                'fullname' => str_repeat('N', 101),
                'email' => 'panjang@uji.test',
                'phone' => str_repeat('8', 21),
                'role' => User::ROLE_USER,
            ])
            ->assertUnprocessable();

        $this->assertSame('USER UJI', $user->fresh()->fullname);
    }

    public function test_password_with_edge_spaces_is_stored_exactly_and_can_login(): void
    {
        $admin = $this->makeAdmin();
        $newPassword = ' Rahasia123! ';

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}", [
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check($newPassword, (string) $admin->fresh()->password));

        $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => $newPassword,
        ])->assertOk();
    }

    public function test_another_admin_can_disable_or_delete_other_admin_but_not_self(): void
    {
        $admin = $this->makeAdmin(['email' => 'admin1@uji.test']);
        $admin2 = $this->makeAdmin(['email' => 'admin2@uji.test', 'fullname' => 'ADMIN DUA']);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin2->id}/toggle-disabled")
            ->assertOk()
            ->assertJsonPath('user.is_disabled', true);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}/toggle-disabled")
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson("/api/admin/users/{$admin->id}/delete")
            ->assertStatus(422);
    }

    public function test_admin_user_password_requires_confirmation(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $this->postJson('/api/admin/users', [
            'fullname' => 'Petugas Baru',
            'email' => 'baru@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => 'TidakSama123!',
            'phone' => '08123456789',
            'role' => User::ROLE_USER,
        ])->assertStatus(422);

        $user = $this->makeUser(['email' => 'target@uji.test']);
        $this->postJson("/api/admin/users/{$user->id}", [
            'fullname' => $user->fullname,
            'email' => $user->email,
            'phone' => '08123456789',
            'role' => User::ROLE_USER,
            'password' => 'Baru123!@#',
            'password_confirmation' => 'Salah123!@#',
        ])->assertStatus(422);
    }

    public function test_admin_creates_account_with_email_password_and_confirmation_only(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $this->postJson('/api/admin/users', [
            'email' => 'tiga@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'tiga@uji.test')
            ->assertJsonPath('user.role', User::ROLE_USER);

        $user = User::query()->where('email', 'tiga@uji.test')->firstOrFail();
        $this->assertSame('Belum diisi', $user->fullname);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertNull($user->phone);
        $this->assertSame('', $user->bio);
        $this->assertNull($user->photo_path);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_admin_store_ignores_client_supplied_profile_and_role(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $this->postJson('/api/admin/users', [
            'email' => 'aman@uji.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'fullname' => 'Admin Tiruan',
            'phone' => '08123456789',
            'role' => User::ROLE_ADMIN,
        ])->assertStatus(201)
            ->assertJsonPath('user.role', User::ROLE_USER);

        $user = User::query()->where('email', 'aman@uji.test')->firstOrFail();
        $this->assertSame('Belum diisi', $user->fullname);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertNull($user->phone);
    }
}
