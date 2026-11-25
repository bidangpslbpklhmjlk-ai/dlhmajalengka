<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminMenu;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Semua angka dihitung langsung dari database berdasarkan config/admin_menu.php.
        $grup = AdminMenu::withCounts();

        $totalPermohonan = $grup['pelayanan']['total'] ?? 0;

        return view('Admin.dashboard', compact('grup', 'totalPermohonan'));
    }
}
