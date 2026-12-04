<?php

namespace Tests\Feature;

use App\Services\LocalStorageBackupParser;
use Tests\TestCase;

class LocalStorageBackupParserTest extends TestCase
{
    /**
     * Ambil path fixture backup localStorage untuk pengujian parser.
     */
    private function fixturePath(): string
    {
        return __DIR__.'/../Fixtures/localstorage-backup-sample.json';
    }

    /**
     * Menguji: test it normalizes known typo titles.
     */
    public function test_it_normalizes_known_typo_titles(): void
    {
        $periods = collect(app(LocalStorageBackupParser::class)->parse($this->fixturePath())['periods'])
            ->keyBy('dateKey');

        $this->assertSame('SENIN 19 MEI 2025', $periods['2025-05-19']['title']);
        $this->assertSame('KAMIS 28 AGUSTUS 2025', $periods['2025-08-28']['title']);
        $this->assertSame('SENIN 01 SEPTEMBER 2025', $periods['2025-09-01']['title']);
    }

    /**
     * Menguji: test it skips invalid as entry.
     */
    public function test_it_skips_invalid_as_entry(): void
    {
        $skipped = app(LocalStorageBackupParser::class)->parse($this->fixturePath())['skipped'];

        $this->assertCount(1, $skipped);
        $this->assertSame('period_6', $skipped[0]['sourceId']);
        $this->assertSame('judul_tidak_valid', $skipped[0]['reason']);
    }

    /**
     * Menguji: test it keeps newest duplicate date.
     */
    public function test_it_keeps_newest_duplicate_date(): void
    {
        $result = app(LocalStorageBackupParser::class)->parse($this->fixturePath());
        $duplicate = collect($result['duplicates'])->firstWhere('dateKey', '2025-08-19');
        $kept = collect($result['periods'])->firstWhere('dateKey', '2025-08-19');

        $this->assertSame('period_5', $duplicate['kept']);
        $this->assertSame('period_4', $duplicate['discarded']);
        $this->assertSame('period_5', $kept['sourceId']);
    }

    /**
     * Menguji: test fixture yields four periods.
     */
    public function test_fixture_yields_four_periods(): void
    {
        $result = app(LocalStorageBackupParser::class)->parse($this->fixturePath());

        $this->assertCount(4, $result['periods']);
    }
}
