<?php

namespace Tests\Feature;

use App\Models\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

/**
 * Penutupan otomatis: hanya periode lampau yang masih terbuka yang diubah,
 * berulang kali aman, dan tetap terdaftar di scheduler Laravel.
 */
class AutoClosePeriodeCommandTest extends TestCase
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

    /** @return array<string, mixed> */
    private function attributes(string $dateKey, bool $closed): array
    {
        return [
            'title' => 'PERIODE '.$dateKey,
            'date_key' => $dateKey,
            'is_closed' => $closed,
            'saved_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ];
    }

    /**
     * Menguji: test auto close closes only past open periods.
     */
    public function test_auto_close_closes_only_past_open_periods(): void
    {
        $yesterdayOpen = Period::query()->create($this->attributes('2026-11-18', false));
        $yesterdayClosed = Period::query()->create($this->attributes('2026-11-18', true));
        $todayOpen = Period::query()->create($this->attributes('2026-11-19', false));
        $tomorrowOpen = Period::query()->create($this->attributes('2026-11-20', false));

        $this->artisan('periode:auto-close')->assertSuccessful();

        $this->assertSame(1, (int) $yesterdayOpen->fresh()->is_closed);
        $this->assertSame(1, (int) $yesterdayClosed->fresh()->is_closed);
        $this->assertSame(0, (int) $todayOpen->fresh()->is_closed);
        $this->assertSame(0, (int) $tomorrowOpen->fresh()->is_closed);
        $this->assertSame(4, Period::query()->count());
    }

    /**
     * Menguji: test auto close is idempotent and does not create duplicate periods.
     */
    public function test_auto_close_is_idempotent_and_does_not_create_duplicate_periods(): void
    {
        $period = Period::query()->create($this->attributes('2026-11-18', false));

        $this->artisan('periode:auto-close')->assertSuccessful();
        $this->artisan('periode:auto-close')->assertSuccessful();

        $this->assertSame(1, (int) $period->fresh()->is_closed);
        $this->assertSame(1, Period::query()->count());
    }

    /**
     * Menguji: test auto close is scheduled daily at midnight jakarta.
     */
    public function test_auto_close_is_scheduled_daily_at_midnight_jakarta(): void
    {
        $event = collect(Schedule::events())
            ->first(fn ($event): bool => str_contains($event->command, 'periode:auto-close'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
        $this->assertSame('Asia/Jakarta', $event->timezone);
    }
}
