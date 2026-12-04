<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Penutupan periode: status is_closed harus berubah pada record yang
 * sebenarnya ditutup, tanpa membuat/mengubah record lain.
 */
class PeriodeCloseTest extends TestCase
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
     * Buat user uji untuk skenario penutupan periode.
     */
    private function makeUser(string $email): User
    {
        return User::query()->create([
            'fullname' => 'USER UJI',
            'email' => $email,
            'phone' => '0800',
            'password' => 'Rahasia123!',
            'bio' => 'uji penutupan periode',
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

    /**
     * Susun payload periode uji untuk skenario tutup periode.
     *
     * @return array<string, mixed>
     */
    private function payload(string $date, string $nopol): array
    {
        return [
            'dateKey' => $date,
            'title' => 'PERIODE '.$date,
            'is_closed' => 0,
            'categories' => [
                ['name' => 'ARM ROLL', 'trucks' => [
                    ['nopol' => $nopol, 'sopir' => 'SOPIR '.$nopol, 'rit' => 2, 'tonase' => 5, 'sources' => ['TPA']],
                ]],
            ],
        ];
    }

    /**
     * Buat periode terbuka milik user uji dan kembalikan ID periodenya.
     */
    private function createOpenPeriod(User $user, string $date, string $nopol): int
    {
        $response = $this->loginAs($user)->postJson('/api/periode', $this->payload($date, $nopol));

        $response->assertOk()->assertJsonPath('success', true);

        return (int) $response->json('period_id');
    }

    /**
     * Menguji: test close marks only the requested period as closed.
     */
    public function test_close_marks_only_the_requested_period_as_closed(): void
    {
        $user = $this->makeUser('close-1@periode.test');
        $targetId = $this->createOpenPeriod($user, '2026-11-19', 'B 1111 AA');
        $otherId = $this->createOpenPeriod($user, '2026-11-20', 'B 2222 BB');

        $this->loginAs($user)->postJson('/api/periode/close', [
            'period_id' => $targetId,
            'date_key' => '2026-11-19',
            'title' => 'PERIODE 2026-11-19',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, (int) Period::query()->findOrFail($targetId)->is_closed);
        $this->assertSame(0, (int) Period::query()->findOrFail($otherId)->is_closed);
        $this->assertSame(2, Period::query()->count());
    }

    /**
     * Menguji: test close rejects missing target instead of creating a new period.
     */
    public function test_close_rejects_missing_target_instead_of_creating_a_new_period(): void
    {
        $user = $this->makeUser('close-2@periode.test');

        $this->loginAs($user)->postJson('/api/periode/close', [
            'date_key' => '2026-11-10',
            'title' => 'PERIODE 2026-11-10',
        ])->assertNotFound()->assertJsonPath('success', false);

        $this->assertSame(0, Period::query()->count());
    }

    /**
     * Menguji: test close rejects another users period without changing either period.
     */
    public function test_close_rejects_another_users_period_without_changing_either_period(): void
    {
        $owner = $this->makeUser('close-3a@periode.test');
        $other = $this->makeUser('close-3b@periode.test');
        $ownerId = $this->createOpenPeriod($owner, '2026-11-19', 'B 1111 AA');
        $otherId = $this->createOpenPeriod($other, '2026-11-19', 'B 2222 BB');

        $this->loginAs($owner)->postJson('/api/periode/close', [
            'period_id' => $otherId,
            'date_key' => '2026-11-19',
            'title' => 'PERIODE 2026-11-19',
        ])->assertNotFound()->assertJsonPath('success', false);

        $this->assertSame(0, (int) Period::query()->findOrFail($ownerId)->is_closed);
        $this->assertSame(0, (int) Period::query()->findOrFail($otherId)->is_closed);
    }

    /**
     * Menguji: test close by date updates the existing period without inserting another.
     */
    public function test_close_by_date_updates_the_existing_period_without_inserting_another(): void
    {
        $user = $this->makeUser('close-4@periode.test');
        $periodId = $this->createOpenPeriod($user, '2026-11-19', 'B 1111 AA');

        $this->loginAs($user)->postJson('/api/periode/close', [
            'date_key' => '2026-11-19',
            'title' => 'PERIODE 2026-11-19',
        ])->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('period_id', $periodId);

        $this->assertSame(1, (int) Period::query()->findOrFail($periodId)->is_closed);
        $this->assertSame(1, Period::query()->count());
    }

    /**
     * Menguji: test reading history does not close periods and keeps today open.
     */
    public function test_reading_history_does_not_close_periods_and_keeps_today_open(): void
    {
        $user = $this->makeUser('close-5@periode.test');
        $overdueId = (int) Period::query()->create([
            'user_id' => $user->id,
            'title' => 'PERIODE 2026-11-10',
            'date_key' => '2026-11-10',
            'is_closed' => false,
        ])->id;
        $todayId = (int) Period::query()->create([
            'user_id' => $user->id,
            'title' => 'PERIODE 2026-11-19',
            'date_key' => '2026-11-19',
            'is_closed' => false,
        ])->id;

        $history = collect($this->loginAs($user)->getJson('/api/riwayat')
            ->assertOk()->json('data'))->keyBy('db_id');

        // Membaca riwayat tidak mengubah status apa pun. Periode lampau tetap
        // tampil dengan status aslinya; periode hari ini tidak masuk riwayat.
        $this->assertCount(1, $history);
        $this->assertSame(0, (int) $history[$overdueId]['is_closed']);
        $this->assertArrayNotHasKey($todayId, $history->all());
        $this->assertSame(0, (int) Period::query()->findOrFail($overdueId)->is_closed);
        $this->assertSame(0, (int) Period::query()->findOrFail($todayId)->is_closed);
    }

    /**
     * Menguji: test reading a period by id does not close it when overdue.
     */
    public function test_reading_a_period_by_id_does_not_close_it_when_overdue(): void
    {
        $user = $this->makeUser('close-6@periode.test');
        $periodId = (int) Period::query()->create([
            'user_id' => $user->id,
            'title' => 'PERIODE 2026-11-10',
            'date_key' => '2026-11-10',
            'is_closed' => false,
        ])->id;

        $this->loginAs($user)->getJson('/api/periode?period_id='.$periodId)
            ->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('data.is_closed', 0);

        $this->assertSame(0, (int) Period::query()->findOrFail($periodId)->is_closed);
    }
}
