<?php

/**
 * Menyiapkan dan mengonfigurasi aplikasi Laravel.
 * Mendaftarkan routing, alias middleware, dan cara API menampilkan error.
 */

use App\Http\Middleware\EnsureSessionAuthenticated;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsPetugas;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai header proxy Vercel/load balancer agar HTTPS, IP, dan URL
        // terdeteksi benar di balik reverse proxy.
        $middleware->trustProxies(at: '*');

        // Mencocokkan hash password di sesi dengan DB: perubahan password
        // otomatis mengakhiri sesi perangkat lain.
        $middleware->authenticateSessions();

        // Saat hash password sesi basi, AuthenticateSession melempar
        // AuthenticationException. Callback default Laravel memanggil
        // route('login') yang tidak ada di aplikasi ini (=> 500). Untuk
        // API/JSON kembalikan null agar perender menghasilkan JSON 401;
        // untuk halaman web arahkan ke route login yang tersedia.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') || $request->expectsJson()
            ? null
            : route('app.login'));

        $middleware->alias([
            'session.auth' => EnsureSessionAuthenticated::class,
            'admin' => EnsureUserIsAdmin::class,
            'petugas' => EnsureUserIsPetugas::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
