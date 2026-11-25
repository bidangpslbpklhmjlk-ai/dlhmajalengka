<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TenagaKebersihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TenagaKebersihanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $data = TenagaKebersihan::when($search, function ($query, $search) {
            return $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%");
            });
        })->latest()->paginate(10)->withQueryString();

        return view('Admin.tenaga-kebersihan', compact('data', 'search'));
    }

    // Tampilkan PDF surat permohonan langsung dari storage
    public function dokumen($id)
    {
        $item = TenagaKebersihan::findOrFail($id);
        $path = $item->surat_permohonan;

        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File surat tidak ditemukan.');

        return Storage::disk('public')->response($path, basename($path), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }

    public function destroy($id)
    {
        $item = TenagaKebersihan::findOrFail($id);

        if ($item->surat_permohonan) {
            Storage::disk('public')->delete($item->surat_permohonan);
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data permohonan berhasil dihapus!');
    }

    public function exportCsv()
    {
        $fileName = 'data_permohonan_tenaga_kebersihan_' . date('Y-m-d_H-i') . '.csv';
        $rows = TenagaKebersihan::orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = ['No', 'Nama Pemohon', 'No. HP Pemohon','Email', 'Alamat',   'Surat Permohonan', 'Status'];

        $callback = function () use ($rows, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM supaya terbaca UTF-8 di Excel
            fputcsv($file, $columns, ';');

            foreach ($rows as $i => $r) {
                fputcsv($file, [
                    $i + 1,
                    $r->nama,
                    $r->no_hp,
                    $r->email,
                    $r->alamat,
                    $r->status ?? 'Pending',
                ], ';' );
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
