<?php

namespace App\Services;

/**
 * Membaca dan merapikan data backup JSON localStorage tanpa mengubah database.
 *
 * Parser murni untuk backup localStorage: menormalkan judul, memetakan
 * tanggal, dan menyelesaikan duplikat tanpa menyentuh database.
 */
class LocalStorageBackupParser
{
    /** @var array<string, string> */
    private const TITLE_FIXES = [
        'SENI 19 MEI 2025' => 'SENIN 19 MEI 2025',
        'KAMIS 28 AGUSTIS 2025' => 'KAMIS 28 AGUSTUS 2025',
        'SENIN 01 SEPTEMBER 202' => 'SENIN 01 SEPTEMBER 2025',
    ];

    /** @var array<string, int> */
    private const MONTHS = [
        'JANUARI' => 1,
        'FEBRUARI' => 2,
        'MARET' => 3,
        'APRIL' => 4,
        'MEI' => 5,
        'JUNI' => 6,
        'JULI' => 7,
        'AGUSTUS' => 8,
        'SEPTEMBER' => 9,
        'OKTOBER' => 10,
        'NOVEMBER' => 11,
        'DESEMBER' => 12,
    ];

    /**
     * @return array{
     *     periods: array<int, array<string, mixed>>,
     *     skipped: array<int, array<string, string>>,
     *     duplicates: array<int, array<string, string>>
     * }
     */
    public function parse(string $filePath): array
    {
        // Baca file backup dan pastikan format JSON-nya valid.
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            throw new \RuntimeException("Gagal membaca file: {$filePath}");
        }

        $entries = json_decode($raw, true);
        if (! is_array($entries)) {
            throw new \RuntimeException('JSON backup tidak valid.');
        }

        // Penampung periode per tanggal, plus daftar entri yang dilewati karena tidak valid.
        $byDate = [];
        $skipped = [];

        // Proses ini memvalidasi setiap entri, menormalkan judul, dan mengelompokkan kandidat berdasarkan tanggal.
        foreach ($entries as $entry) {
            $sourceId = (string) ($entry['id'] ?? '');
            $title = self::TITLE_FIXES[$entry['title'] ?? ''] ?? (string) ($entry['title'] ?? '');

            // Validasi format judul periode; entri yang tidak cocok dilewati dengan alasan jelas.
            if (! preg_match('/^(?:SENIN|SELASA|RABU|KAMIS|JUMAT|SABTU|MINGGU|AHAD) (\d{2}) ([A-Z]+) (\d{4})$/u', $title, $matches)) {
                $skipped[] = ['sourceId' => $sourceId, 'title' => $title, 'reason' => 'judul_tidak_valid'];

                continue;
            }

            $month = self::MONTHS[$matches[2]] ?? null;
            if ($month === null) {
                $skipped[] = ['sourceId' => $sourceId, 'title' => $title, 'reason' => 'bulan_tidak_valid'];

                continue;
            }

            // Bentuk dateKey standar dan simpan kandidat periode untuk tanggal tersebut.
            $dateKey = sprintf('%04d-%02d-%02d', (int) $matches[3], $month, (int) $matches[1]);
            $byDate[$dateKey][] = [
                'sourceId' => $sourceId,
                'title' => $title,
                'dateKey' => $dateKey,
                'isClosed' => 1,
                'savedAt' => (string) ($entry['savedAt'] ?? ''),
                'updatedAt' => (string) ($entry['updatedAt'] ?? ''),
                'categories' => array_values((array) ($entry['categories'] ?? [])),
            ];
        }

        // Jika ada duplikat tanggal, simpan entri dengan updatedAt terbaru dan catat sisanya sebagai duplikat.
        $periods = [];
        $duplicates = [];

        foreach ($byDate as $dateKey => $candidates) {
            usort($candidates, fn (array $left, array $right): int => strcmp($left['updatedAt'], $right['updatedAt']));
            $kept = array_pop($candidates);

            foreach ($candidates as $discarded) {
                $duplicates[] = [
                    'dateKey' => $dateKey,
                    'kept' => $kept['sourceId'],
                    'discarded' => $discarded['sourceId'],
                ];
            }

            $periods[] = $kept;
        }

        // Urutkan hasil akhir berdasarkan tanggal agar mudah diproses/dibaca.
        usort($periods, fn (array $left, array $right): int => strcmp($left['dateKey'], $right['dateKey']));

        return ['periods' => $periods, 'skipped' => $skipped, 'duplicates' => $duplicates];
    }
}
