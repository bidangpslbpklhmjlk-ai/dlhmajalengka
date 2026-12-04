<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        return view('admin.pending-users', [
            'pendingUsers' => User::query()
                ->whereNull('approved_at')
                ->where('is_admin', false)
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        abort_if($user->is_admin || $user->approved_at, 404);

        $user->forceFill(['approved_at' => now()])->save();

        return redirect()->route('admin.users.index')
            ->with('status', "Akun {$user->name} telah disetujui.");
    }

    public function reject(User $user): RedirectResponse
    {
        abort_if($user->is_admin || $user->approved_at, 404);
        abort_if(Auth::id() === $user->id, 403);

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('status', "Permohonan akun {$name} telah ditolak dan dihapus.");
    }
}
