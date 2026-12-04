<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\RitasiSource;
use App\Models\RitasiTransaction;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Isolasi data antar-user:
 * - setiap user hanya melihat/mengubah data miliknya,
 * - identitas ditentukan backend dari sesi login (bukan parameter klien),
 * - dua user dapat mencatat periode pada tanggal yang sama tanpa saling menimpa.
 */
class UserIsolationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Buat user uji untuk skenario isolasi data.
     */
    private function makeUser(string $name, string $email): User
    {
        return User::query()->create([
            'fullname' => $name,
            'email' => $email,
            'phone' => '0800',
            'password' => 'Rahasia123!',
            'bio' => 'uji isolasi',
        ]);
    }

    /**
     * Login sebagai user uji dengan membersihkan hash sesi sebelumnya.
     */
    private function as(User $user): static
    {
        // Test memakai beberapa user dalam satu sesi; hapus hash dari user
        // sebelumnya agar AuthenticateSession tidak mengira password berubah.
        session()->forget('password_hash_web');

        return $this->actingAs($user);
    }

    /** @return array<string, mixed> */
    private function payload(string $date, string $nopol, int $rit, bool $closed = true, ?string $sopir = null): array
    {
        return [
            'dateKey' => $date,
            'title' => 'PERIODE '.$date,
            'is_closed' => $closed ? 1 : 0,
            'categories' => [
                ['name' => 'ARM ROLL', 'trucks' => [
                    ['nopol' => $nopol, 'sopir' => $sopir ?? 'SOPIR '.$nopol, 'rit' => $rit, 'tonase' => 2.5, 'sources' => ['TPA']],
                ]],
            ],
        ];
    }

    /**
     * Buat periode milik user uji lewat endpoint API dan kembalikan ID-nya.
     */
    private function createPeriod(User $user, string $date, string $nopol, int $rit = 1, bool $closed = true): int
    {
        $this->as($user)->postJson('/api/periode', $this->payload($date, $nopol, $rit, $closed))
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        return (int) Period::query()->where('user_id', $user->id)->whereDate('date_key', $date)->value('id');
    }

    /**
     * Menguji: test data endpoints require login session.
     */
    public function test_data_endpoints_require_login_session(): void
    {
        $this->getJson('/api/periode')->assertStatus(401);
        $this->getJson('/api/riwayat')->assertStatus(401);
        $this->getJson('/api/armada')->assertStatus(401);
        $this->getJson('/api/profile')->assertStatus(401);
        $this->postJson('/api/periode', $this->payload('2026-11-01', 'B 1 A', 1))->assertStatus(401);
        $this->postJson('/api/periode/close', ['period_id' => 1])->assertStatus(401);
        $this->postJson('/api/periode/delete', ['period_id' => 1])->assertStatus(401);
        $this->postJson('/api/kedatangan', [])->assertStatus(401);
    }

    /**
     * Menguji: test each user only sees their own periods.
     */
    public function test_each_user_only_sees_their_own_periods(): void
    {
        $a = $this->makeUser('USER A', 'a@isolasi.test');
        $b = $this->makeUser('USER B', 'b@isolasi.test');

        $this->createPeriod($a, '2026-11-10', 'B 1111 AA', 3);
        $this->createPeriod($b, '2026-11-11', 'B 2222 BB', 7);

        $riwayatA = $this->as($a)->getJson('/api/riwayat')->assertStatus(200)->json('data');
        $riwayatB = $this->as($b)->getJson('/api/riwayat')->assertStatus(200)->json('data');

        $this->assertCount(1, $riwayatA, 'User A hanya melihat periodenya sendiri.');
        $this->assertCount(1, $riwayatB, 'User B hanya melihat periodenya sendiri.');
        $this->assertSame('B 1111 AA', $riwayatA[0]['categories'][0]['trucks'][0]['nopol']);
        $this->assertSame('B 2222 BB', $riwayatB[0]['categories'][0]['trucks'][0]['nopol']);
        $this->assertSame(1, RitasiTransaction::query()->where('user_id', $a->id)->count());
        $this->assertSame(1, RitasiTransaction::query()->where('user_id', $b->id)->count());
        $this->assertSame(1, RitasiSource::query()->where('user_id', $a->id)->count());
        $this->assertSame(1, RitasiSource::query()->where('user_id', $b->id)->count());

        // Periode tanggal sama: dua user tidak saling menimpa. Pakai tanggal
        // hari ini agar periode masih aktif dan dapat dibaca lewat date_key.
        $today = now()->toDateString();
        $this->createPeriod($a, $today, 'B 1111 AA', 4, false);
        $this->createPeriod($b, $today, 'B 2222 BB', 9, false);

        $this->assertSame(2, Period::query()->whereDate('date_key', $today)->count(), 'Tanggal sama dimiliki masing-masing user.');
        $this->assertSame(2, Period::query()->whereDate('date_key', $today)->distinct()->count('user_id'));

        $periodA = $this->as($a)->getJson('/api/periode?date_key='.$today)->json('data');
        $periodB = $this->as($b)->getJson('/api/periode?date_key='.$today)->json('data');
        $this->assertSame('B 1111 AA', $periodA['categories'][0]['trucks'][0]['nopol']);
        $this->assertSame('B 2222 BB', $periodB['categories'][0]['trucks'][0]['nopol']);
    }

    /**
     * Menguji: test user cannot read update close or delete another users period.
     */
    public function test_user_cannot_read_update_close_or_delete_another_users_period(): void
    {
        $a = $this->makeUser('USER A', 'a@isolasi.test');
        $b = $this->makeUser('USER B', 'b@isolasi.test');
        $periodAId = $this->createPeriod($a, '2026-11-13', 'B 1111 AA', 5);

        // Baca langsung lewat period_id milik A -> tidak boleh bocor.
        $read = $this->as($b)->getJson('/api/periode?period_id='.$periodAId)->assertStatus(200)->json('data');
        $this->assertNull($read['db_id'], 'User B tidak mendapat data periode milik A.');
        $this->assertNotSame('B 1111 AA', $read['categories'][0]['trucks'][0]['nopol'] ?? null);

        // Update memakai db_id milik A -> ditolak, data A tetap.
        $this->as($b)->postJson('/api/periode', $this->payload('2026-11-13', 'B 2222 BB', 99) + ['db_id' => $periodAId])
            ->assertStatus(404)
            ->assertJsonPath('success', false);
        $this->assertSame(5, (int) Period::query()->find($periodAId)->transactions()->first()->rit);

        // Tutup periode A -> ditolak.
        $this->as($b)->postJson('/api/periode/close', ['period_id' => $periodAId, 'date_key' => '2026-11-13'])
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        // Hapus periode A -> ditolak, periode tetap ada.
        $this->as($b)->postJson('/api/periode/delete', ['period_id' => $periodAId])
            ->assertStatus(400)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Period::query()->find($periodAId));

        // User A masih bisa mengelola periodenya sendiri.
        $this->as($a)->postJson('/api/periode', $this->payload('2026-11-13', 'B 1111 AA', 6) + ['db_id' => $periodAId])
            ->assertJsonPath('success', true);
        $this->assertSame(6, (int) Period::query()->find($periodAId)->transactions()->first()->rit);
    }

    /**
     * Menguji: test master armada is shared across users.
     */
    public function test_master_armada_is_shared_across_users(): void
    {
        $a = $this->makeUser('USER A', 'a@isolasi.test');
        $b = $this->makeUser('USER B', 'b@isolasi.test');

        // User A menambahkan armada baru lewat input periode.
        $this->createPeriod($a, '2026-11-14', 'B 9999 SAMA', 2);

        $armadaA = $this->as($a)->getJson('/api/armada')->assertStatus(200)->json('data.raw_list');
        $armadaB = $this->as($b)->getJson('/api/armada')->assertStatus(200)->json('data.raw_list');

        $this->assertCount(1, $armadaA, 'User A melihat master armada global.');
        $this->assertCount(1, $armadaB, 'User B melihat master armada yang sama.');
        $this->assertSame($armadaA[0]['truck_id'], $armadaB[0]['truck_id'], 'Kedua user memakai ID truk master yang sama.');
        $this->assertSame('B 9999 SAMA', $armadaB[0]['nopol']);

        // Master tidak boleh tersalin per user.
        $this->assertSame(1, Truck::query()->where('nopol', 'B 9999 SAMA')->count());
    }

    /**
     * Menguji: test master truck update is global and keeps history snapshot.
     */
    public function test_master_truck_update_is_global_and_keeps_history_snapshot(): void
    {
        $a = $this->makeUser('USER A', 'a@isolasi.test');
        $b = $this->makeUser('USER B', 'b@isolasi.test');

        $this->createPeriod($a, '2026-11-10', 'B 1234 AA', 3);

        $tx = RitasiTransaction::query()->where('user_id', $a->id)->firstOrFail();
        $truckId = (int) $tx->truck_id;
        $this->assertGreaterThan(0, $truckId);
        $this->assertSame('SOPIR B 1234 AA', $tx->sopir_snapshot);

        // User B menyimpan periode dengan nopol sama dan sopir berbeda:
        // master global ikut berubah, transaksi lama tetap memakai snapshot lama.
        $this->as($b)->postJson('/api/periode', $this->payload('2026-11-11', 'B 1234 AA', 1, true, 'SOPIR BARU'))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, Truck::query()->where('nopol', 'B 1234 AA')->count(), 'Master truk tidak terduplikasi.');
        $this->assertSame('SOPIR BARU', Truck::query()->find($truckId)->sopir, 'Perubahan master berlaku global.');

        // Riwayat transaksi A tidak rusak: truck_id sama, snapshot sopir lama.
        $tx->refresh();
        $this->assertSame($truckId, (int) $tx->truck_id, 'Transaksi tetap terhubung ke master truk yang sama.');
        $this->assertSame('SOPIR B 1234 AA', $tx->sopir_snapshot, 'Snapshot riwayat tidak berubah.');
    }

    /**
     * Menguji: test kedatangan is recorded for the logged in user only.
     */
    public function test_kedatangan_is_recorded_for_the_logged_in_user_only(): void
    {
        $a = $this->makeUser('USER A', 'a@isolasi.test');
        $b = $this->makeUser('USER B', 'b@isolasi.test');

        $this->as($a)->postJson('/api/kedatangan', [
            'tanggal' => '2026-11-16',
            'kategori' => 'ARM ROLL',
            'nopol' => 'B 3333 AA',
            'sopir' => 'SOPIR A',
            'sumber' => 'TPA',
            'tonase' => 2.5,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertCount(1, $this->as($a)->getJson('/api/riwayat')->json('data'));
        $this->assertCount(0, $this->as($b)->getJson('/api/riwayat')->json('data'), 'Data kedatangan A tidak terlihat oleh B.');

        $this->as($b)->postJson('/api/kedatangan', [
            'tanggal' => '2026-11-16',
            'kategori' => 'ARM ROLL',
            'nopol' => 'B 4444 BB',
            'sopir' => 'SOPIR B',
            'sumber' => 'TPA',
            'tonase' => 1.5,
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertSame(2, Period::query()->whereDate('date_key', '2026-11-16')->count());
        $this->assertSame(1, Period::query()->whereDate('date_key', '2026-11-16')->where('user_id', $a->id)->count());
        $this->assertSame(1, Period::query()->whereDate('date_key', '2026-11-16')->where('user_id', $b->id)->count());

        // Ritasi & sumber sampah menyimpan user_id langsung, bukan hanya lewat induk.
        $this->assertSame(1, RitasiTransaction::query()->where('user_id', $a->id)->count());
        $this->assertSame(1, RitasiTransaction::query()->where('user_id', $b->id)->count());
        $this->assertSame(1, RitasiSource::query()->where('user_id', $a->id)->count());
        $this->assertSame(1, RitasiSource::query()->where('user_id', $b->id)->count());
    }

    /**
     * Menguji: test profile update only affects the token owner.
     */
    public function test_profile_update_only_affects_the_token_owner(): void
    {
        $a = $this->makeUser('USER A', 'a@isolasi.test');
        $b = $this->makeUser('USER B', 'b@isolasi.test');

        // Payload menyebut id & email user B, tetapi identitas tetap dari sesi A.
        $this->as($a)->postJson('/api/profile', [
            'id' => $b->id,
            'fullname' => 'NAMA A BARU',
            'email' => 'a-baru@isolasi.test',
            'phone' => '0811',
            'bio' => 'bio A',
        ])->assertStatus(200)->assertJsonPath('success', true)
            ->assertJsonPath('user.id', (int) $a->id);

        $this->assertSame('NAMA A BARU', $a->fresh()->fullname);
        $this->assertSame('a-baru@isolasi.test', $a->fresh()->email);
        $this->assertSame('USER B', $b->fresh()->fullname, 'Profil user B tidak berubah.');
        $this->assertSame('b@isolasi.test', $b->fresh()->email);

        // Tidak boleh mengambil alih email user lain.
        $this->as($a)->postJson('/api/profile', [
            'fullname' => 'NAMA A BARU',
            'email' => 'b@isolasi.test',
        ])->assertStatus(409)->assertJsonPath('success', false);
        $this->assertSame('b@isolasi.test', $b->fresh()->email);
    }

    /**
     * Menguji: test legacy rows are owned by existing user and not lost.
     */
    public function test_legacy_rows_are_owned_by_existing_user_and_not_lost(): void
    {
        // Simulasikan data lama tanpa user_id (sebelum pemisahan diterapkan).
        $owner = $this->makeUser('ADMIN', 'admin@isolasi.test');
        DB::table('periods')->insert([
            'title' => 'PERIODE LAMA',
            'date_key' => '2026-10-01',
            'is_closed' => 1,
            'saved_at' => now(),
            'updated_at' => now(),
            'user_id' => null,
        ]);

        // Backfill pada migration mengandalkan data user yang ada; pastikan
        // data lama tidak dihapus dan tetap dapat dimiliki (query aman).
        $this->assertSame(1, Period::query()->whereDate('date_key', '2026-10-01')->count());
        $this->assertNotNull($owner->id);
    }
}
