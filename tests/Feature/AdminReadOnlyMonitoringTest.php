<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\User;
use App\Services\PeriodClosureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Pengujian bahwa pemantauan admin tidak mengubah data operasional petugas.
 */
class AdminReadOnlyMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private const SAVED_AT = '2026-06-15 07:30:00';

    private function makeAdmin(): User
    {
        return User::query()->create([
            'fullname' => 'ADMIN PEMANTAU',
            'email' => 'admin-monitor@uji.test',
            'password' => 'Rahasia123!',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function makePetugas(): User
    {
        return User::query()->create([
            'fullname' => 'PETUGAS UJI',
            'email' => 'petugas-monitor@uji.test',
            'password' => 'Rahasia123!',
            'role' => User::ROLE_USER,
        ]);
    }

    private function makeOverduePeriod(User $petugas): int
    {
        return (int) DB::table('periods')->insertGetId([
            'title' => 'PERIODE LAMPAU',
            'date_key' => '2026-06-15',
            'is_closed' => 0,
            'saved_at' => self::SAVED_AT,
            'updated_at' => self::SAVED_AT,
            'user_id' => $petugas->id,
        ]);
    }

    public function test_admin_get_endpoints_do_not_mutate_periods(): void
    {
        $admin = $this->makeAdmin();
        $petugas = $this->makePetugas();
        $periodId = $this->makeOverduePeriod($petugas);

        $this->actingAs($admin)
            ->getJson('/api/riwayat')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/periode')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('periods', [
            'id' => $periodId,
            'user_id' => $petugas->id,
            'is_closed' => 0,
            'saved_at' => self::SAVED_AT,
        ]);
    }

    public function test_close_overdue_preserves_original_saved_at(): void
    {
        $petugas = $this->makePetugas();
        $periodId = $this->makeOverduePeriod($petugas);

        $closedCount = app(PeriodClosureService::class)->closeOverdue($petugas->id);

        $this->assertSame(1, $closedCount);
        $this->assertDatabaseHas('periods', [
            'id' => $periodId,
            'is_closed' => 1,
            'saved_at' => self::SAVED_AT,
        ]);
        $this->assertNotSame(self::SAVED_AT, Period::query()->findOrFail($periodId)->updated_at->toDateTimeString());
    }
}
