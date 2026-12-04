<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak permintaan API yang belum login dengan respons JSON 401.
 *
 * Menentukan identitas pemilik request dari sesi login Laravel (web guard),
 * bukan dari token yang dikirim klien. Respons selalu JSON agar endpoint API
 * tidak mengalihkan ke halaman login saat sesi habis.
 */
class EnsureSessionAuthenticated
{
    /**
     * Memastikan permintaan yang masuk memiliki sesi pengguna yang valid.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Kembalikan 401 JSON saat sesi tidak ada/kedaluwarsa agar klien API konsisten.
        if ($request->user() === null) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi login tidak valid. Silakan login kembali.',
            ], 401);
        }

        if ($request->user()->isDisabled()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json([
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
            ], 403);
        }

        return $next($request);
    }
}
