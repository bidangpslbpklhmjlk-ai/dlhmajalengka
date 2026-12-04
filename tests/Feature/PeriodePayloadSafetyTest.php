<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PeriodSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengujian bahwa payload periode tanpa kategori tidak menghapus transaksi lama.
 */
class PeriodePayloadSafetyTest extends TestCase
{
    use RefreshDatabase;

    private const DATE_KEY = '2026-11-19';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-19 09:00:00');
    }

    private function makePetugas(): User
    {
        return User::query()->create([
            'fullname' => 'PETUGAS UJI',
            'email' => 'petugas-payload@uji.test',
            'password' => 'Rahasia123!',
            'role' => User::ROLE_USER,
        ]);
    }

    /**
     * @return array{period_id: int, transaction_ids: array<int, int>}
     */
    private function makePeriodWithTransactions(User $petugas): array
    {
        $periodId = (int) DB::table('periods')->insertGetId([
            'title' => 'PERIODE UJI',
            'date_key' => self::DATE_KEY,
            'is_closed' => 0,
            'saved_at' => now(),
            'updated_at' => now(),
            'user_id' => $petugas->id,
        ]);

        $transactionIds = [];
        for ($index = 1; $index <= 2; $index++) {
            $transactionId = (int) DB::table('ritasi_transactions')->insertGetId([
                'period_id' => $periodId,
                'truck_id' => null,
                'nopol_snapshot' => 'B 1111 AA',
                'sopir_snapshot' => 'SOPIR UJI',
                'rit' => $index,
                'tonase' => $index * 2.5,
                'user_id' => $petugas->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('ritasi_sources')->insert([
                'transaction_id' => $transactionId,
                'source_name' => 'TPA',
                'source_order' => 1,
                'user_id' => $petugas->id,
            ]);

            $transactionIds[] = $transactionId;
        }

        return ['period_id' => $periodId, 'transaction_ids' => $transactionIds];
    }

    /**
     * @param  array<int, int>  $transactionIds
     */
    private function assertPeriodDataIntact(int $periodId, array $transactionIds): void
    {
        $this->assertSame(2, DB::table('ritasi_transactions')->where('period_id', $periodId)->count());
        $this->assertSame(2, DB::table('ritasi_sources')->whereIn('transaction_id', $transactionIds)->count());
    }

    public function test_missing_categories_returns_422_without_clearing_period(): void
    {
        $petugas = $this->makePetugas();
        $fixture = $this->makePeriodWithTransactions($petugas);

        $this->actingAs($petugas)->postJson('/api/periode', [
            'dateKey' => self::DATE_KEY,
            'title' => 'X',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data kategori periode wajib diisi.');

        $this->assertPeriodDataIntact($fixture['period_id'], $fixture['transaction_ids']);
    }

    public function test_empty_categories_returns_422_without_clearing_period(): void
    {
        $petugas = $this->makePetugas();
        $fixture = $this->makePeriodWithTransactions($petugas);

        $this->actingAs($petugas)->postJson('/api/periode', [
            'dateKey' => self::DATE_KEY,
            'title' => 'X',
            'categories' => [],
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data kategori periode wajib diisi.');

        $this->assertPeriodDataIntact($fixture['period_id'], $fixture['transaction_ids']);
    }

    public function test_malformed_category_returns_422_without_clearing_period(): void
    {
        $petugas = $this->makePetugas();
        $fixture = $this->makePeriodWithTransactions($petugas);

        $this->actingAs($petugas)->postJson('/api/periode', [
            'dateKey' => self::DATE_KEY,
            'title' => 'X',
            'categories' => ['x'],
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data kategori periode tidak valid.');

        $this->assertPeriodDataIntact($fixture['period_id'], $fixture['transaction_ids']);
    }

    public function test_service_rejects_malformed_category_before_deleting_transactions(): void
    {
        $petugas = $this->makePetugas();
        $fixture = $this->makePeriodWithTransactions($petugas);

        try {
            app(PeriodSyncService::class)->sync([
                'dateKey' => self::DATE_KEY,
                'title' => 'X',
                'categories' => [[]],
            ], $petugas->id);
            $this->fail('Kategori malformed seharusnya ditolak.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Data kategori periode tidak valid.', $exception->getMessage());
        }

        $this->assertPeriodDataIntact($fixture['period_id'], $fixture['transaction_ids']);
    }
}
