<?php

namespace App\Http\Concerns;

use Illuminate\Http\JsonResponse;

/**
 * Menyediakan format respons JSON yang konsisten untuk API.
 *
 * Respons sukses mengembalikan payload apa adanya; respons gagal mengembalikan
 * `{success: false, message: ..}` with the provided HTTP status.
 */
trait ApiResponder
{
    /**
     * Mengirim respons JSON ketika permintaan berhasil diproses.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function ok(array $payload, int $status = 200): JsonResponse
    {
        return response()->json($payload, $status);
    }

    /**
     * Mengirim respons error JSON dengan format yang konsisten.
     */
    protected function fail(string $message, int $status = 500): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
