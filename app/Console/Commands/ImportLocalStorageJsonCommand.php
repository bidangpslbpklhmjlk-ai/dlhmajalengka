<?php

namespace App\Console\Commands;

use App\Models\Period;
use App\Models\User;
use App\Services\LocalStorageBackupParser;
use App\Services\PeriodSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Mengimpor backup JSON localStorage ke MySQL untuk pengguna tertentu.
 */
class ImportLocalStorageJsonCommand extends Command
{
    /** @var string */
    protected $signature = 'ritasi:import-localstorage-json {file} {--user=} {--dry-run}';

    /** @var string */
    protected $description = 'Mengimpor backup JSON localStorage ke MySQL sebagai user tertentu tanpa mengubah master truck';

    /**
     * Menyiapkan command impor beserta parser dan service sinkronisasi.
     */
    public function __construct(
        private LocalStorageBackupParser $parser,
        private PeriodSyncService $syncService,
    ) {
        parent::__construct();
    }

    /**
     * Menjalankan proses impor data dari file JSON localStorage.
     */
    public function handle(): int
    {
        // Impor selalu menulis atas nama user tertentu; tidak ada default diam-diam.
        $userOption = $this->option('user');
        if ($userOption === null || $userOption === '') {
            $this->error('User wajib ditentukan.');

            return self::FAILURE;
        }

        // Validasi file sumber sebelum parsing.
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        // Pastikan user target ada agar data tidak terikat ke user invalid.
        $userId = (int) $this->option('user');
        if (! User::query()->whereKey($userId)->exists()) {
            $this->error("User dengan id {$userId} tidak ditemukan.");

            return self::FAILURE;
        }

        // Parse backup dan laporkan ringkasan sebelum menulis data.
        $result = $this->parser->parse($file);
        $periods = $result['periods'];
        $skipped = count($result['skipped']);
        $duplicates = count($result['duplicates']);

        $this->info(count($periods)." periode, {$skipped} dilewati, {$duplicates} duplikat.");

        // Dry-run berhenti setelah validasi/parsing untuk inspeksi aman.
        if ($this->option('dry-run')) {
            $this->info('Mode kering: tidak ada data yang ditulis.');

            return self::SUCCESS;
        }

        $imported = 0;
        $existing = 0;

        // Tulis semua periode dalam satu transaksi agar import atomik.
        DB::transaction(function () use ($periods, $userId, &$imported, &$existing, &$skipped): void {
            foreach ($periods as $period) {
                // Lewati periode yang sudah ada untuk user+date yang sama.
                $exists = Period::query()
                    ->where('user_id', $userId)
                    ->whereDate('date_key', $period['dateKey'])
                    ->exists();

                if ($exists) {
                    $existing++;

                    continue;
                }

                // Entri backup tanpa kategori dilewati agar tidak membatalkan seluruh impor.
                if (empty($period['categories'])) {
                    $skipped++;

                    continue;
                }

                // Sinkronkan struktur periode melalui service existing agar logika tetap konsisten.
                try {
                    $syncResult = $this->syncService->sync([
                        'dateKey' => $period['dateKey'],
                        'title' => $period['title'],
                        'is_closed' => $period['isClosed'],
                        'categories' => $period['categories'],
                    ], $userId, true);
                } catch (\RuntimeException $exception) {
                    if (! in_array($exception->getMessage(), [
                        'Data kategori periode wajib diisi.',
                        'Data kategori periode tidak valid.',
                    ], true)) {
                        throw $exception;
                    }
                    $skipped++;

                    continue;
                }

                // Pertahankan timestamp asli backup pada periode yang baru diimpor.
                Period::query()->whereKey($syncResult['period_id'])->update([
                    'saved_at' => Carbon::parse($period['savedAt'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    'updated_at' => Carbon::parse($period['updatedAt'])->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                ]);

                $imported++;
            }
        });

        $this->info("Selesai: {$imported} periode dimasukkan, ".($skipped + $existing).' dilewati.');

        return self::SUCCESS;
    }
}
