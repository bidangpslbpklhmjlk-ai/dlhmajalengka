<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\RitasiTransaction;
use App\Models\Truck;
use App\Models\User;
use App\Services\PeriodSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sinkronisasi periode: tanggal yang sudah lewat harus tertutup,
 * tanggal hari ini tetap aktif, dan status tertutup tidak boleh dibuka lagi.
 */
class PeriodSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Siapkan kondisi awal sebelum setiap test dijalankan.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-19 09:00:00');
    }

    /**
     * Buat user uji untuk skenario sinkronisasi periode.
     */
    private function makeUser(): User
    {
        return User::query()->create([
            'fullname' => 'USER UJI',
            'email' => 'sync@periode.test',
            'phone' => '0800',
            'password' => 'Rahasia123!',
            'bio' => 'uji sinkronisasi',
        ]);
    }

    /**
     * Login sebagai user uji dengan membersihkan hash sesi sebelumnya.
     */
    private function loginAs(User $user): static
    {
        // Test memakai beberapa user dalam satu sesi; hapus hash dari user
        // sebelumnya agar AuthenticateSession tidak mengira password berubah.
        session()->forget('password_hash_web');

        return $this->actingAs($user);
    }

    /** @return array<string, mixed> */
    private function payload(string $dateKey, int $isClosed = 0): array
    {
        return [
            'dateKey' => $dateKey,
            'title' => 'PERIODE '.$dateKey,
            'is_closed' => $isClosed,
            'categories' => [
                ['name' => 'ARM ROLL', 'trucks' => [
                    ['nopol' => 'B 1111 AA', 'sopir' => 'SOPIR UJI', 'rit' => 2, 'tonase' => 5, 'sources' => ['TPA']],
                ]],
            ],
        ];
    }

    /**
     * Menguji: test syncing a past period closes it automatically.
     */
    public function test_syncing_a_past_period_closes_it_automatically(): void
    {
        $user = $this->makeUser();

        $this->loginAs($user)->postJson('/api/periode', $this->payload('2026-11-18'))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, (int) Period::query()->where('user_id', $user->id)->value('is_closed'));
        $this->assertSame(1, Period::query()->count());
    }

    /**
     * Menguji: test syncing today keeps the period open.
     */
    public function test_syncing_today_keeps_the_period_open(): void
    {
        $user = $this->makeUser();

        $this->loginAs($user)->postJson('/api/periode', $this->payload('2026-11-19'))
            ->assertOk()->assertJsonPath('success', true);

        $this->assertSame(0, (int) Period::query()->where('user_id', $user->id)->value('is_closed'));
        $this->assertSame(1, Period::query()->count());
    }

    /**
     * Menguji: test syncing an existing open past period closes it without inserting another.
     */
    public function test_syncing_an_existing_open_past_period_closes_it_without_inserting_another(): void
    {
        $user = $this->makeUser();
        $firstId = (int) $this->loginAs($user)
            ->postJson('/api/periode', $this->payload('2026-11-19'))
            ->json('period_id');

        $secondId = (int) $this->loginAs($user)
            ->postJson('/api/periode', array_merge($this->payload('2026-11-18'), ['period_id' => $firstId]))
            ->json('period_id');

        $this->assertSame($firstId, $secondId);
        $this->assertSame(1, Period::query()->count());
        $this->assertSame(1, (int) Period::query()->findOrFail($firstId)->is_closed);
        $this->assertSame('2026-11-18', Period::query()->findOrFail($firstId)->date_key->toDateString());
    }

    /**
     * Menguji: test syncing a closed past period does not reopen it.
     */
    public function test_syncing_a_closed_past_period_does_not_reopen_it(): void
    {
        $user = $this->makeUser();
        $periodId = (int) $this->loginAs($user)
            ->postJson('/api/periode', $this->payload('2026-11-18', 1))
            ->json('period_id');

        $this->loginAs($user)
            ->postJson('/api/periode', array_merge($this->payload('2026-11-18'), ['period_id' => $periodId]))
            ->assertStatus(500)->assertJsonPath('success', false);

        $this->assertSame(1, (int) Period::query()->findOrFail($periodId)->is_closed);
        $this->assertSame(1, Period::query()->count());
    }

    /** @param list<string> $sources */
    private function syncWithDriver(User $user, string $dateKey, string $sopir, bool $preserveTruckMaster): void
    {
        app(PeriodSyncService::class)->sync([
            'dateKey' => $dateKey,
            'title' => 'PERIODE '.$dateKey,
            'categories' => [
                ['name' => 'ARM ROLL', 'trucks' => [
                    ['nopol' => 'B 1111 AA', 'sopir' => $sopir, 'rit' => 1, 'tonase' => 2.5, 'sources' => ['TPA']],
                ]],
            ],
        ], $user->id, $preserveTruckMaster);
    }

    /**
     * Menguji: test preserve truck master flag keeps existing driver but stores snapshot.
     */
    public function test_preserve_truck_master_flag_keeps_existing_driver_but_stores_snapshot(): void
    {
        $user = $this->makeUser();

        $this->syncWithDriver($user, '2026-11-17', 'MASTER', false);
        $this->syncWithDriver($user, '2026-11-16', 'BARU', true);

        $this->assertSame('MASTER', Truck::query()->where('nopol', 'B 1111 AA')->value('sopir'));
        $this->assertSame(1, RitasiTransaction::query()->where('sopir_snapshot', 'MASTER')->count());
        $this->assertSame(1, RitasiTransaction::query()->where('sopir_snapshot', 'BARU')->count());
    }

    /**
     * Menguji: test default sync still updates existing driver.
     */
    public function test_default_sync_still_updates_existing_driver(): void
    {
        $user = $this->makeUser();

        $this->syncWithDriver($user, '2026-11-17', 'MASTER', false);
        $this->syncWithDriver($user, '2026-11-16', 'BARU', false);

        $this->assertSame('BARU', Truck::query()->where('nopol', 'B 1111 AA')->value('sopir'));
    }
}
