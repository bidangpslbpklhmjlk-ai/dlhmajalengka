<?php

/**
 * Jadwal command Artisan untuk tugas otomatis aplikasi SIPERIT.
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Command bawaan Laravel untuk menampilkan kutipan inspiratif.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Menampilkan kutipan inspiratif');

// =========================================================================
// Penutupan otomatis pencatatan ritasi harian — pukul 00.00 zona Asia/Jakarta.
// Menutup semua periode harian yang tanggalnya sudah lewat (lihat
// AutoClosePeriodeCommand). Fitur penutupan manual tetap tersedia.
//
// Scheduler ini butuh cron di server (jalankan tiap menit):
//   * * * * * cd /path-aplikasi-siperit && php artisan schedule:run >> /dev/null 2>&1
// =========================================================================
Schedule::command('periode:auto-close')
    ->dailyAt('00:00')
    ->timezone('Asia/Jakarta');

// =========================================================================
// Bersihkan sesi kedaluwarsa dari tabel `sessions` (driver database).
// Cron yang sama menjalankan schedule:run tiap menit.
// =========================================================================
Schedule::command('session:garbage-collect')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta');
