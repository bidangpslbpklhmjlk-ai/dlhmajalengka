<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AdminNotifikasi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    private function admin(): Admin
    {
        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        return $admin;
    }

    public function index(): View
    {
        $admin = $this->admin();
        $notifikasi = AdminNotifikasi::untukAdmin($admin)->get();

        return view('Admin.notifikasi', compact('admin', 'notifikasi'));
    }

    public function tandaiDibaca(AdminNotifikasi $notifikasi): RedirectResponse
    {
        $admin = $this->admin();

        if (! $admin->isSuperAdmin() && $notifikasi->bidang !== $admin->role) {
            abort(403, 'Anda tidak memiliki akses ke notifikasi ini.');
        }

        $notifikasi->tandaiDibaca($admin);

        return redirect()->back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiSemua(): RedirectResponse
    {
        $admin = $this->admin();

        AdminNotifikasi::untukAdmin($admin)
            ->get()
            ->each(function (AdminNotifikasi $notifikasi) use ($admin): void {
                if (! $notifikasi->dibacaOleh($admin)) {
                    $notifikasi->tandaiDibaca($admin);
                }
            });

        return redirect()->back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
