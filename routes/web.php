<?php

use Illuminate\Support\Facades\Route;

// Halaman publik (client)
Route::view('/publik', 'client.publik')->name('publik.index');

// Halaman admin
Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/armada');
    Route::view('/armada', 'admin.armada')->name('armada.index');
    Route::view('/lokasi', 'admin.lokasi')->name('lokasi.index');
    Route::view('/rute', 'admin.rute')->name('rute.index');
    Route::view('/rute-tambahan', 'admin.rute-tambahan')->name('rute-tambahan.index');
});

// Alias lama agar URL sebelumnya tetap jalan
Route::redirect('/', '/admin/armada');
Route::redirect('/armada', '/admin/armada');
Route::redirect('/lokasi', '/admin/lokasi');
Route::redirect('/rute', '/admin/rute');
Route::redirect('/rute-tambahan', '/admin/rute-tambahan');
Route::redirect('/kendaraan', '/admin/kendaraan');