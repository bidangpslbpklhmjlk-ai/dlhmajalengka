<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminBidang
{
    /**
     * Hanya super admin atau admin dengan role/bidang yang sama yang boleh lewat.
     */
    public function handle(Request $request, Closure $next, string $bidang): Response
    {
        /** @var Admin|null $admin */
        $admin = Auth::guard('admin')->user();

        if (! $admin) {
            return redirect()->route('admin.login');
        }

        if ($admin->isSuperAdmin() || $admin->role === $bidang) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki akses ke data bidang ' . $bidang . '.');
    }
}
