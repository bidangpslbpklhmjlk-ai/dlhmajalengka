<?php

namespace App\Console\Commands;

use App\Services\PeriodClosureService;
use Illuminate\Console\Command;

/**
 * Menutup otomatis periode ritasi harian yang tanggalnya sudah lewat.
 *
 * Penutupan otomatis pencatatan ritasi harian (pengganti penutupan manual saat
 * tanggal berganti). Semua periode dengan tanggal SEBELUM hari ini yang masih
 * terbuka ditutup dengan mekanisme yang sama dengan penutupan manual
 * (is_closed = 1 + perbarui saved_at/updated_at).
 *
 * Sifat idempoten: hanya periode ber-status is_closed = false yang diproses,
 * jadi dijalankan berulang pun tidak menutup ulang / merusak data. Periode
 * hari ini (masih aktif) dan periode tertutup tidak pernah disentuh.
 */
class AutoClosePeriodeCommand extends Command
{
    /** @var string */
    protected $signature = 'periode:auto-close';

    /** @var string */
    protected $description = 'Menutup otomatis pencatatan ritasi harian yang tanggalnya sudah lewat (berjalan pukul 00.00, zona Asia/Jakarta)';

    /**
     * Menjalankan proses penutupan otomatis periode.
     */
    public function handle(PeriodClosureService $closureService): int
    {
        // Gunakan tanggal Asia/Jakarta agar selaras dengan jadwal scheduler.
        $today = now('Asia/Jakarta')->toDateString();
        $closedCount = $closureService->closeOverdue();

        // Laporkan hasil agar operator/scheduler log mudah dipantau.
        if ($closedCount > 0) {
            $this->info("{$closedCount} periode harian berhasil ditutup otomatis (tanggal sebelum {$today}).");
        } else {
            $this->info('Tidak ada periode aktif yang perlu ditutup otomatis.');
        }

        return self::SUCCESS;
    }
}
