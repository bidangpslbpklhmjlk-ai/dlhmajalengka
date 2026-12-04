<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StatusPelayananController extends Controller
{
    /** Tandai satu permohonan pelayanan sebagai Selesai atau kembali ke Pending. */
    public function update(Request $request, string $jenis, string $id): RedirectResponse
    {
        $konfigurasi = config('status_pelayanan.' . $jenis);

        abort_unless(is_array($konfigurasi) && isset($konfigurasi['model']), 404, 'Jenis pelayanan tidak ditemukan.');

        /** @var Admin $admin */
        $admin = Auth::guard('admin')->user();

        if (! $admin->isSuperAdmin() && $admin->role !== ($konfigurasi['bidang'] ?? null)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah status pelayanan ini.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['Pending', 'Selesai'])],
        ]);

        /** @var Model $permohonan */
        $permohonan = $konfigurasi['model']::findOrFail($id);
        $permohonan->status = $validated['status'];
        $permohonan->status_diubah_oleh = $admin->username;
        $permohonan->status_diubah_pada = now();
        $permohonan->save();

        $keterangan = $validated['status'] === 'Selesai' ? 'selesai' : 'belum selesai';

        return redirect()->back()
            ->with('success', 'Status ' . ($konfigurasi['label'] ?? 'pelayanan') . ' ditandai ' . $keterangan . '.');
    }
}
