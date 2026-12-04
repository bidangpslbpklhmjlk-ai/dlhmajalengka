<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Endpoint pengecekan kesehatan untuk memastikan koneksi database tersedia.
 *
 * Sengaja generik: tidak membocorkan nama database maupun jumlah data.
 */
class HealthController extends Controller
{
    use ApiResponder;

    /**
     * Memeriksa apakah koneksi database bisa diakses.
     */
    public function index(): JsonResponse
    {
        try {
            // Tetap memverifikasi koneksi, tanpa mengungkap nama/isi database.
            DB::connection()->getPdo();

            return $this->ok([
                'success' => true,
                'message' => 'Koneksi database berhasil.',
            ]);
        } catch (Throwable $e) {
            // Log detail internal, tapi kembalikan pesan generik ke klien.
            Log::error('Pemeriksaan koneksi database gagal', ['exception' => $e]);

            return $this->fail('Koneksi database tidak tersedia.', 503);
        }
    }
}
