<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermohonanSLO_BakuEmisi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SLOMutuEmisiController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        // Draf milik pemohon tidak ditampilkan; verifikator hanya melihat yang sudah dikirim.
        $data = PermohonanSLO_BakuEmisi::where('status', '!=', 'Draf')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama_penanggung_jawab', 'like', "%{$search}%")
                      ->orWhere('nama_badan_usaha', 'like', "%{$search}%")
                      ->orWhere('nomor_nib', 'like', "%{$search}%")
                      ->orWhere('alamat_lokasi', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })->latest()->paginate(10)->withQueryString();

        return view('Admin.slo-baku-emisi', compact('data', 'search'));
    }

    // Tampilkan berkas langsung dari disk privat (hanya admin yang login)
    public function berkas($id, $jenis)
    {
        $item  = PermohonanSLO_BakuEmisi::findOrFail($id);
        $field = PermohonanSLO_BakuEmisi::BERKAS[$jenis]['field'] ?? null;
        $path  = $field ? $item->$field : null;

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'File tidak ditemukan.');

        return Storage::disk('local')->response($path);
    }

    public function destroy($id)
    {
        $item = PermohonanSLO_BakuEmisi::findOrFail($id);

        foreach (PermohonanSLO_BakuEmisi::BERKAS as $b) {
            if ($item->{$b['field']}) {
                Storage::disk('local')->delete($item->{$b['field']});
            }
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data permohonan berhasil dihapus!');
    }

    public function exportCsv()
    {
        $fileName = 'data_permohonan_persetujuan_teknis_emisi_' . date('Y-m-d_H-i') . '.csv';
        $rows = PermohonanSLO_BakuEmisi::where('status', '!=', 'Draf')->orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = [
            'No', 'Nama Penanggung Jawab', 'No. KTP', 'Email', 'No. HP', 'Alamat KTP',
            'Nama Badan Usaha', 'Nomor NIB',
            'Status Lahan', 'Alamat Lokasi',
            'Dokumen Lingkungan', 'Dokumen Teknis slo',
            'Tanggal Kirim', 'Status',
        ];

        $callback = function () use ($rows, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM agar terbaca UTF-8 di Excel
            fputcsv($file, $columns, ';');

            foreach ($rows as $i => $r) {
                fputcsv($file, [
                    $i + 1,
                    $r->nama_penanggung_jawab,
                    '="' . $r->nik . '"',
                    $r->email,
                    '="' . $r->no_hp . '"',
                    $r->alamat_ktp,
                    $r->nama_badan_usaha,
                    '="' . $r->nomor_nib . '"',
                    $r->status_lahan,
                    $r->alamat_lokasi,
                    $r->jenis_dokumen_lingkungan,
                    $r->jenis_dokumen_teknis,
                    $r->tanggal_kirim ? \Illuminate\Support\Carbon::parse($r->tanggal_kirim)->timezone('Asia/Jakarta')->format('d-m-Y H:i') : '-',
                    $r->status ?? 'Pending',
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
