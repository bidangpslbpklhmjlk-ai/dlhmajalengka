<?php

namespace Tests\Feature;

use App\Models\CategoryTruck;
use App\Models\Period;
use App\Models\RitasiSource;
use App\Models\RitasiTransaction;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ImportLocalStorageJsonCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Ambil path fixture backup localStorage untuk pengujian impor.
     */
    private function fixturePath(): string
    {
        return __DIR__.'/../Fixtures/localstorage-backup-sample.json';
    }

    /**
     * Buat user uji untuk kebutuhan impor.
     */
    private function makeUser(): User
    {
        return User::query()->create([
            'fullname' => 'USER IMPORT',
            'email' => 'import@periode.test',
            'phone' => '0800',
            'password' => 'Rahasia123!',
            'bio' => 'uji impor',
        ]);
    }

    /** @return array{file: string, --user: int} */
    private function commandArguments(User $user): array
    {
        return ['file' => $this->fixturePath(), '--user' => $user->id];
    }

    public function test_import_requires_explicit_user(): void
    {
        $this->artisan('ritasi:import-localstorage-json', ['file' => $this->fixturePath()])
            ->expectsOutputToContain('User wajib ditentukan.')
            ->assertFailed();

        $this->assertSame(0, Period::query()->count());
    }

    /**
     * Menguji: test dry run writes nothing.
     */
    public function test_dry_run_writes_nothing(): void
    {
        $user = $this->makeUser();

        $this->artisan('ritasi:import-localstorage-json', $this->commandArguments($user) + ['--dry-run' => true])
            ->expectsOutputToContain('4 periode')
            ->assertSuccessful();

        $this->assertSame(0, Period::query()->count());
    }

    /**
     * Menguji: test import creates closed periods and preserves truck master.
     */
    public function test_import_creates_closed_periods_and_preserves_truck_master(): void
    {
        $user = $this->makeUser();
        $category = CategoryTruck::query()->create([
            'name' => 'ARM ROLL',
            'priority_order' => 1,
            'tonase_factor' => 2.5,
        ]);
        Truck::query()->create([
            'category_id' => $category->id,
            'nopol' => 'B 1111 AA',
            'sopir' => 'MASTER',
        ]);

        $this->artisan('ritasi:import-localstorage-json', $this->commandArguments($user))->assertSuccessful();

        $this->assertSame(4, Period::query()->count());
        $this->assertSame(0, Period::query()->where('is_closed', false)->count());
        $this->assertSame(4, Period::query()->where('user_id', $user->id)->count());
        $this->assertSame('MASTER', Truck::query()->where('nopol', 'B 1111 AA')->value('sopir'));
        $this->assertSame(1, RitasiTransaction::query()->where('sopir_snapshot', 'SOPIR BARU')->count());
        $this->assertSame(1, (int) RitasiSource::query()->where('source_name', 'TPS BARU')->value('source_order'));
        $this->assertSame(
            '2026-10-23 14:45:18',
            DB::table('periods')->whereDate('date_key', '2025-08-19')->value('saved_at'),
        );
    }

    /**
     * Menguji: test second run skips existing dates.
     */
    public function test_second_run_skips_existing_dates(): void
    {
        $user = $this->makeUser();

        $this->artisan('ritasi:import-localstorage-json', $this->commandArguments($user))->assertSuccessful();
        $this->artisan('ritasi:import-localstorage-json', $this->commandArguments($user))->assertSuccessful();

        $this->assertSame(4, Period::query()->count());
    }

    public function test_import_skips_period_without_categories_without_aborting(): void
    {
        $user = $this->makeUser();
        $fixturePath = (string) tempnam(sys_get_temp_dir(), 'siperit-import-');
        file_put_contents($fixturePath, json_encode([
            [
                'id' => 'period_valid',
                'title' => 'SENIN 19 MEI 2025',
                'savedAt' => '2026-10-22T03:53:08.848Z',
                'updatedAt' => '2026-10-22T03:53:08.848Z',
                'categories' => [[
                    'name' => 'ARM ROLL',
                    'trucks' => [[
                        'nopol' => 'E 8175 U',
                        'sopir' => 'DIDI SUHARDI',
                        'sources' => ['TPA'],
                        'rit' => 1,
                        'tonase' => 2.5,
                    ]],
                ]],
            ],
            [
                'id' => 'period_tanpa_kategori',
                'title' => 'SELASA 20 MEI 2025',
                'savedAt' => '2026-10-22T03:53:08.848Z',
                'updatedAt' => '2026-10-22T03:53:08.848Z',
                'categories' => [],
            ],
        ]));

        try {
            $this->artisan('ritasi:import-localstorage-json', ['file' => $fixturePath, '--user' => $user->id])
                ->expectsOutputToContain('1 dilewati')
                ->assertSuccessful();
        } finally {
            @unlink($fixturePath);
        }

        $this->assertSame(1, Period::query()->count());
    }
}
