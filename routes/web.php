<?php

use Illuminate\Support\Facades\Route;

/**
 * Rute web untuk halaman Blade SIPERIT.
 * Authentication is session-based; localStorage only holds display metadata.
 */
Route::get('/', function () {
    $user = request()->user();
    if ($user && $user->isAdmin()) {
        return redirect()->route('app.admin.users');
    }

    $legacyUserPages = [
        'analytics' => 'app.user.dashboard',
        'form' => 'app.user.form',
        'history' => 'app.user.riwayat',
        'monthly' => 'app.user.akumulasi',
    ];
    $tab = request()->query('tab');
    if (is_string($tab) && isset($legacyUserPages[$tab])) {
        $target = route($legacyUserPages[$tab]);
        $query = request()->except('tab');

        return redirect()->to($query === [] ? $target : $target.'?'.http_build_query($query));
    }

    return redirect()->route('app.user.dashboard');
})->name('app.index'); // Dashboard utama (admin diarahkan ke manajemen pengguna).
Route::view('/login', 'pages.login')->name('app.login'); // Halaman login.
Route::view('/user/dashboard', 'pages.user-dashboard', ['activeUserPage' => 'analytics'])->name('app.user.dashboard'); // Dashboard User (analisis dan grafik).
Route::view('/user/form', 'pages.user-form', ['activeUserPage' => 'form'])->name('app.user.form'); // Form input periode User.
Route::view('/user/riwayat', 'pages.user-riwayat', ['activeUserPage' => 'history'])->name('app.user.riwayat'); // Riwayat periode User.
Route::view('/user/akumulasi', 'pages.user-akumulasi', ['activeUserPage' => 'monthly'])->name('app.user.akumulasi'); // Akumulasi bulanan User.
Route::view('/admin/users', 'pages.admin-users')->middleware(['session.auth', 'admin'])->name('app.admin.users'); // Manajemen akun (admin).
Route::view('/admin/armada', 'pages.admin-armada')->middleware(['session.auth', 'admin'])->name('app.admin.armada'); // Manajemen armada (admin).
Route::view('/admin/monitoring', 'pages.admin-monitoring')->middleware(['session.auth', 'admin'])->name('app.admin.monitoring'); // Monitoring operasional read-only (admin).
