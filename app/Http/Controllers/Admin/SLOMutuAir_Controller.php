<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenerbitanSLO_MutuAir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SLOMutuAir_Controller extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $data = PenerbitanSLO_MutuAir::when($search, function ($query, $search) {
            return $query->where(function ($q) use ($search) {
                $q->where('nama_pemohon', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('no_hp', 'like', "%{$search}%");
            });
        })->latest()->paginate(10)->withQueryString();

        return view('Admin.slo-mutu-air', compact('data', 'search'));
    }

    // Tampilkan berkas langsung dari disk privat (hanya admin yang login)
    public function berkas($id, $jenis)
    {
        $item  = PenerbitanSLO_MutuAir::findOrFail($id);
        $field = PenerbitanSLO_MutuAir::BERKAS[$jenis]['field'] ?? null;
        $path  = $field ? $item->$field : null;

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->response($path);
    }

    public function destroy($id)
    {
        $item = PenerbitanSLO_MutuAir::findOrFail($id);

        foreach (PenerbitanSLO_MutuAir::BERKAS as $b) {
            if ($item->{$b['field']}) {
                Storage::disk('local')->delete($item->{$b['field']});
            }
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data permohonan berhasil dihapus!');
    }

    public function exportCsv()
    {
        $fileName = 'data_permohonan_slo_ipal_' . date('Y-m-d_H-i') . '.csv';
        $rows = PenerbitanSLO_MutuAir::orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($rows) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM agar terbaca UTF-8 di Excel
            fputcsv($file, ['No', 'Nama Pemohon', 'Nama Usaha/Instansi', 'Email', 'No. HP', 'Alamat', 'Tanggal Pengajuan', 'Status'], ';');

            foreach ($rows as $i => $r) {
                fputcsv($file, [
                    $i + 1,
                    $r->nama_pemohon,
                    $r->nama_usaha_instasi,
                    $r->email,
                    '="' . $r->no_hp . '"',
                    $r->alamat,
                    $r->created_at ? $r->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') : '-',
                    $r->status ?? 'Pending',
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
