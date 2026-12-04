<?php

namespace App\Http\Middleware;

use App\Services\SingleLoginManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleActiveSession
{
    public function __construct(private readonly SingleLoginManager $singleLogin) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $this->singleLogin->touch($user, $request->session()->getId())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Sesi ini sudah berakhir karena akun digunakan pada sesi lain. Silakan masuk kembali.',
            ]);
        }

        return $next($request);
    }
}
