<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /** Hanya super admin yang boleh mengelola akun admin lain. */
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            return redirect()->route('admin.login');
        }

        if (! $admin->isSuperAdmin()) {
            abort(403, 'Hanya super admin yang dapat mengelola akun admin.');
        }

        return $next($request);
    }
}
