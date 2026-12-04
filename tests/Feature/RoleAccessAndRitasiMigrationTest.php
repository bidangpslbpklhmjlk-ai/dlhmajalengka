<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleAccessAndRitasiMigrationTest extends TestCase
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

    public function test_admin_cannot_perform_operational_ritasi_writes(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $this->postJson('/api/periode', [])->assertStatus(403);
        $this->postJson('/api/periode/close', [])->assertStatus(403);
        $this->postJson('/api/periode/delete', [])->assertStatus(403);
        $this->postJson('/api/kedatangan', [])->assertStatus(403);
    }

    public function test_admin_can_view_riwayat_for_monitoring(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        $this->getJson('/api/riwayat')->assertOk()->assertJsonPath('success', true);
        $this->getJson('/api/periode')->assertOk()->assertJsonPath('success', true);
    }

    public function test_user_can_access_operational_write_endpoints_role_check(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        // Harus lolos middleware role petugas (bukan 403). Validasi/payload dapat gagal.
        $this->assertNotSame(403, $this->postJson('/api/periode', [])->status());
        $this->assertNotSame(403, $this->postJson('/api/periode/close', [])->status());
        $this->assertNotSame(403, $this->postJson('/api/periode/delete', [])->status());
        $this->assertNotSame(403, $this->postJson('/api/kedatangan', [])->status());
    }

    public function test_user_cannot_access_admin_user_management(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->getJson('/api/admin/users')->assertStatus(403);
        $this->getJson('/api/admin/dashboard')->assertStatus(403);
    }

    public function test_migration_moves_ritasi_ownership_from_user_1_to_27_and_preserves_data(): void
    {
        // Create users with explicit IDs to match migration contract.
        DB::table('users')->insert([
            ['id' => 1, 'fullname' => 'ADMIN', 'email' => 'admin1@test.local', 'password' => bcrypt(self::PASSWORD), 'role' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 27, 'fullname' => 'PETUGAS', 'email' => 'petugas27@test.local', 'password' => bcrypt(self::PASSWORD), 'role' => 'user', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $catId = DB::table('categories_truck')->insertGetId(['name' => 'ARM ROLL', 'priority_order' => 1, 'tonase_factor' => 2.5, 'created_at' => now()]);
        $truckId = DB::table('trucks')->insertGetId(['category_id' => $catId, 'nopol' => 'T 1234 AB', 'sopir' => 'SOPIR', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        // User 1 periods including conflict date
        $p1 = DB::table('periods')->insertGetId(['title' => 'P1', 'date_key' => '2026-01-01', 'is_closed' => 1, 'saved_at' => now(), 'updated_at' => now(), 'user_id' => 1]);
        $pConflict1 = DB::table('periods')->insertGetId(['title' => 'KONFLIK1', 'date_key' => '2026-01-02', 'is_closed' => 1, 'saved_at' => now(), 'updated_at' => now(), 'user_id' => 1]);
        // User 27 conflicting period
        $pConflict27 = DB::table('periods')->insertGetId(['title' => 'KONFLIK27', 'date_key' => '2026-01-02', 'is_closed' => 1, 'saved_at' => now(), 'updated_at' => now(), 'user_id' => 27]);

        $tx1 = DB::table('ritasi_transactions')->insertGetId(['period_id' => $p1, 'truck_id' => $truckId, 'nopol_snapshot' => 'T 1234 AB', 'sopir_snapshot' => 'SOPIR', 'rit' => 2, 'tonase' => 5.0, 'user_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $txConflict = DB::table('ritasi_transactions')->insertGetId(['period_id' => $pConflict1, 'truck_id' => $truckId, 'nopol_snapshot' => 'T 1234 AB', 'sopir_snapshot' => 'SOPIR', 'rit' => 3, 'tonase' => 7.5, 'user_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $tx27 = DB::table('ritasi_transactions')->insertGetId(['period_id' => $pConflict27, 'truck_id' => $truckId, 'nopol_snapshot' => 'T 1234 AB', 'sopir_snapshot' => 'SOPIR', 'rit' => 1, 'tonase' => 2.5, 'user_id' => 27, 'created_at' => now(), 'updated_at' => now()]);

        DB::table('ritasi_sources')->insert(['transaction_id' => $tx1, 'source_name' => 'A', 'source_order' => 1, 'user_id' => 1]);
        DB::table('ritasi_sources')->insert(['transaction_id' => $txConflict, 'source_name' => 'B', 'source_order' => 1, 'user_id' => 1]);
        DB::table('ritasi_sources')->insert(['transaction_id' => $tx27, 'source_name' => 'C', 'source_order' => 1, 'user_id' => 27]);

        $before = [
            'periods_1' => DB::table('periods')->where('user_id', 1)->count(),
            'periods_27' => DB::table('periods')->where('user_id', 27)->count(),
            'tx_1' => DB::table('ritasi_transactions')->where('user_id', 1)->count(),
            'tx_27' => DB::table('ritasi_transactions')->where('user_id', 27)->count(),
            'src_1' => DB::table('ritasi_sources')->where('user_id', 1)->count(),
            'src_27' => DB::table('ritasi_sources')->where('user_id', 27)->count(),
        ];

        $migration = require base_path('database/migrations/2026_11_25_155304_migrate_ritasi_ownership_from_user_1_to_user_27.php');
        $migration->up();

        $this->assertSame(0, DB::table('periods')->where('user_id', 1)->count());
        $this->assertSame(0, DB::table('ritasi_transactions')->where('user_id', 1)->count());
        $this->assertSame(0, DB::table('ritasi_sources')->where('user_id', 1)->count());

        // Non-conflicting period moved, conflict merged into existing user 27 period.
        $this->assertSame($before['periods_1'] + $before['periods_27'] - 1, DB::table('periods')->where('user_id', 27)->count());
        $this->assertSame($before['tx_1'] + $before['tx_27'], DB::table('ritasi_transactions')->where('user_id', 27)->count());
        $this->assertSame($before['src_1'] + $before['src_27'], DB::table('ritasi_sources')->where('user_id', 27)->count());
        $this->assertSame(2, (int) DB::table('ritasi_transactions')->where('period_id', $pConflict27)->count());
    }
}
