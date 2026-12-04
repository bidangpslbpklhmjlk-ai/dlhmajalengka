<?php

use App\Http\Controllers\Admin\DataArmadaController;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\KendaraanController;
use App\Http\Controllers\Api\PublikController;
use App\Http\Controllers\Api\SupirController;
use App\Http\Controllers\Api\WilayahController;
use Illuminate\Support\Facades\Route;

Route::prefix('data')->controller(DataController::class)->group(function () {
    Route::get('/', 'index');
    Route::put('/', 'update');
});

Route::get('/publik', [PublikController::class, 'index']);
Route::get('/wilayah', [WilayahController::class, 'index']);

Route::apiResource('armada', DataArmadaController::class);
Route::apiResource('supir', SupirController::class);
Route::apiResource('kendaraan', KendaraanController::class);