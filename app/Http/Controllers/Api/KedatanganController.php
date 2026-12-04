<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Http\Requests\KedatanganRequest;
use App\Services\KedatanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menangani permintaan API untuk pencatatan kedatangan armada.
 */
class KedatanganController extends Controller
{
    use ApiResponder;

    /**
     * Menyiapkan controller beserta service kedatangan yang dibutuhkan.
     */
    public function __construct(private KedatanganService $service) {}

    /**
     * Menyimpan data kedatatan armada.
     */
    public function store(KedatanganRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();

            // Guard defensif untuk payload kosong yang lolos ke controller.
            if (empty($data)) {
                return $this->fail('Format payload JSON tidak valid.', 400);
            }

            // Delegasikan logika pencatatan ke service agar controller tetap tipis.
            return $this->ok($this->service->record($data, (int) $request->user()->id));
        } catch (Throwable $e) {
            Log::error('Gagal menyimpan transaksi kedatangan', ['exception' => $e]);

            return $this->fail('Gagal menyimpan transaksi kedatangan. Silakan coba lagi.');
        }
    }
}
