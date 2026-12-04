<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CloseOverduePeriodsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_401_when_cron_secret_is_missing(): void
    {
        config(['services.cron.secret' => null]);

        $this->getJson('/api/cron/close-periods')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_returns_401_when_cron_bearer_token_is_invalid(): void
    {
        config(['services.cron.secret' => 'configured-secret']);

        $this->getJson('/api/cron/close-periods', [
            'Authorization' => 'Bearer wrong-secret',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false);
    }

    public function test_authorized_cron_request_closes_overdue_periods_for_all_users(): void
    {
        $this->travelTo('2026-11-19 00:07:00');
        config(['services.cron.secret' => 'configured-secret']);

        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstOverduePeriod = $this->createPeriod($firstUser, '2026-11-18');
        $secondOverduePeriod = $this->createPeriod($secondUser, '2026-11-17');
        $todayPeriod = $this->createPeriod($firstUser, '2026-11-19');

        $this->getJson('/api/cron/close-periods', [
            'Authorization' => 'Bearer configured-secret',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('closed_periods', 2);

        $this->assertDatabaseHas('periods', ['id' => $firstOverduePeriod->id, 'is_closed' => 1]);
        $this->assertDatabaseHas('periods', ['id' => $secondOverduePeriod->id, 'is_closed' => 1]);
        $this->assertDatabaseHas('periods', ['id' => $todayPeriod->id, 'is_closed' => 0]);
    }

    private function createPeriod(User $user, string $dateKey): Period
    {
        return Period::query()->create([
            'user_id' => $user->id,
            'title' => 'PERIODE '.$dateKey,
            'date_key' => $dateKey,
            'is_closed' => false,
            'saved_at' => now(),
        ]);
    }
}
