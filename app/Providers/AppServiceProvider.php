<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan binding service ke container aplikasi.
     */
    public function register(): void
    {
        //
    }

    /**
     * Menyiapkan service aplikasi, pembatasan akses, dan pengaturan keamanan bawaan.
     */
    public function boot(): void
    {
        // Brute-force & penyalahgunaan endpoint: pembatasan berdasarkan IP dan
        // identitas (email) tanpa menyimpan password atau data sensitif.
        RateLimiter::for('login', function (Request $request): array {
            $emailKey = md5(strtolower((string) $request->input('email', '')));

            return [
                Limit::perMinute(5)->by('login:ip:'.$request->ip()),
                Limit::perMinute(5)->by('login:email:'.$emailKey),
            ];
        });

        // Batasi permintaan lupa password (closed registration: request ke admin).
        RateLimiter::for('password-reset-request', function (Request $request): array {
            $emailKey = md5(strtolower((string) $request->input('email', '')));

            return [
                Limit::perMinutes(10, 3)->by('pwd-req:ip:'.$request->ip()),
                Limit::perMinutes(10, 3)->by('pwd-req:email:'.$emailKey),
            ];
        });

        // Batasi API umum per user terautentikasi, atau per IP bila belum login.
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(120)->by('api:'.($request->user()?->id ?: $request->ip())));

        // Paksa HTTPS hanya di produksi agar tautan yang dihasilkan aplikasi
        // tidak membawa kredensial/token lewat koneksi plaintext.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
