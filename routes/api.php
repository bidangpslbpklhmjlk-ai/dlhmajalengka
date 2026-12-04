<?php

use App\Http\Controllers\Api\AdminArmadaController;
use App\Http\Controllers\Api\AdminMonitoringController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\ArmadaController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CloseOverduePeriodsController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\KedatanganController;
use App\Http\Controllers\Api\PasswordResetRequestController;
use App\Http\Controllers\Api\PeriodeController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/**
 * Rute API SIPERIT.
 *
 * Kontrak JSON identik dengan endpoint PHP Native lama agar frontend vanilla
 * (assets/js) tetap berjalan. Semua endpoint memakai middleware web: sesi
 * Laravel berbasis cookie HttpOnly, CSRF, dan Auth::login(). Isolasi data
 * memakai identitas sesi; session.auth menolak request tanpa sesi aktif (401).
 */
Route::middleware('web')->group(function () {
    Route::get('/health', [HealthController::class, 'index']);
    Route::get('/cron/close-periods', CloseOverduePeriodsController::class);

    // Autentikasi dan status sesi (closed registration: akun dibuat admin)
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/session', [AuthController::class, 'session']);
    // Permintaan reset password (closed registration: diteruskan ke admin)
    Route::post('/password/forgot-request', [PasswordResetRequestController::class, 'store'])
        ->middleware('throttle:password-reset-request');

    Route::middleware(['session.auth', 'throttle:api'])->group(function () {
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::post('/profile', [ProfileController::class, 'update']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Master armada (read-only, dapat dilihat admin untuk monitoring)
        Route::get('/armada', [ArmadaController::class, 'index']);

        // Periode ritasi: admin boleh lihat untuk monitoring, hanya petugas boleh ubah
        Route::get('/periode', [PeriodeController::class, 'show']);
        Route::get('/riwayat', [PeriodeController::class, 'index']);
        Route::middleware('petugas')->group(function () {
            Route::post('/periode', [PeriodeController::class, 'store']);
            Route::post('/periode/close', [PeriodeController::class, 'close']);
            Route::post('/periode/delete', [PeriodeController::class, 'destroy']);

            // Pencatatan kedatangan armada (+1 rit)
            Route::post('/kedatangan', [KedatanganController::class, 'store']);
        });

        // Manajemen akun pengguna (khusus administrator)
        Route::middleware('admin')->prefix('admin')->group(function () {
            Route::get('/dashboard', [AdminUserController::class, 'dashboard']);
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::get('/users/{id}', [AdminUserController::class, 'show'])->whereNumber('id');
            Route::get('/users/{id}/activity', [AdminUserController::class, 'activity'])->whereNumber('id');
            Route::post('/users', [AdminUserController::class, 'store']);
            Route::post('/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id');
            Route::post('/users/{id}/toggle-disabled', [AdminUserController::class, 'toggleDisabled'])->whereNumber('id');
            Route::post('/users/{id}/delete', [AdminUserController::class, 'destroy'])->whereNumber('id');

            // Manajemen master armada & sopir (khusus administrator)
            Route::get('/armada', [AdminArmadaController::class, 'index']);
            Route::get('/armada/categories', [AdminArmadaController::class, 'categories']);
            Route::get('/armada/{id}', [AdminArmadaController::class, 'show'])->whereNumber('id');
            Route::post('/armada', [AdminArmadaController::class, 'store']);
            Route::post('/armada/{id}', [AdminArmadaController::class, 'update'])->whereNumber('id');
            Route::post('/armada/{id}/toggle-active', [AdminArmadaController::class, 'toggleActive'])->whereNumber('id');

            // Permintaan reset password dari user (closed registration)
            Route::get('/password-reset-requests', [PasswordResetRequestController::class, 'index']);
            Route::post('/password-reset-requests/{id}/process', [PasswordResetRequestController::class, 'process'])->whereNumber('id');
            Route::post('/password-reset-requests/{id}/reject', [PasswordResetRequestController::class, 'reject'])->whereNumber('id');

            // Audit log (read-only)
            Route::get('/audit-logs', [AuditLogController::class, 'index']);

            // Monitoring operasional lintas petugas (read-only)
            Route::get('/monitoring/periods', [AdminMonitoringController::class, 'periods']);
        });
    });
});
