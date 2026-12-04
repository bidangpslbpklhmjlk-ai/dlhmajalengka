<?php

namespace App\Services;

use App\Models\Period;

/**
 * Menutup periode terbuka yang sudah lewat tanggal dengan aman walau dijalankan berulang.
 *
 * Satu-satunya implementasi penutupan periode lampau. Dipakai oleh command
 * terjadwal (periode:auto-close); jalur baca periode/riwayat sengaja tidak
 * menulis data agar pemantauan admin tetap read-only.
 *
 * Sifat idempoten: hanya periode yang masih terbuka dan tanggalnya sebelum
 * hari ini yang diubah. Periode hari ini dan periode yang sudah tertutup
 * tidak pernah disentuh. `saved_at` sebagai waktu simpan asli tidak ditimpa.
 */
class PeriodClosureService
{
    /**
     * Menutup periode terbuka yang tanggalnya sudah sebelum hari ini.
     *
     * @param  int|null  $userId  Scope user opsional; null berarti menutup untuk semua user.
     * @return int Jumlah baris periode yang diperbarui.
     */
    public function closeOverdue(?int $userId = null): int
    {
        // Selaras dengan timezone scheduler & command auto-close.
        $now = now('Asia/Jakarta');
        $today = $now->toDateString();

        // Pilih hanya periode terbuka yang tanggalnya sudah lewat.
        $query = Period::query()
            ->where('is_closed', false)
            ->where('date_key', '<', $today);

        // Batasi ke user tertentu bila penutupan dijalankan untuk satu petugas.
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        // Tandai tertutup dan perbarui timestamp secara atomik di query update.
        // `saved_at` adalah waktu simpan asli, jadi tidak ikut ditimpa.
        return $query->update([
            'is_closed' => true,
            'updated_at' => $now,
        ]);
    }
}
