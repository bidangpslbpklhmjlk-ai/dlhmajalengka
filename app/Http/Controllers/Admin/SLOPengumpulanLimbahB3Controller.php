<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermohonanSloPengumpulanLimbahB3;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class SLOPengumpulanLimbahB3Controller extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        // Draf milik pemohon tidak ditampilkan; verifikator hanya melihat yang sudah dikirim.
        $data = PermohonanSloPengumpulanLimbahB3::where('status', '!=', 'Draf')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama_penanggung_jawab', 'like', "%{$search}%")
                      ->orWhere('nama_kegiatan', 'like', "%{$search}%")
                      ->orWhere('nomor_nib', 'like', "%{$search}%")
                      ->orWhere('alamat_lokasi', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })->latest()->paginate(10)->withQueryString();

        return view('Admin.slo-pengumpulan-limbahB3', compact('data', 'search'));
    }

    // Tampilkan berkas langsung dari disk privat (hanya admin yang login).
    // Kolom bertipe banyak berkas (mis. "manifest") dibuka dengan nomor urut: /berkas/manifest/0
    public function berkas($id, $jenis, $urut = null)
    {
        $item = PermohonanSloPengumpulanLimbahB3::findOrFail($id);
        $b    = PermohonanSloPengumpulanLimbahB3::BERKAS[$jenis] ?? null;
        abort_unless($b, 404, 'Jenis berkas tidak dikenal.');

        $nama = null;
        if (! empty($b['multiple'])) {
            $daftar = $item->{$b['field']} ?? [];
            abort_unless($urut !== null && isset($daftar[(int) $urut]), 404, 'File tidak ditemukan.');
            $path = $daftar[(int) $urut]['path'] ?? null;
            $nama = $daftar[(int) $urut]['nama'] ?? null;
        } else {
            $path = $item->{$b['field']};
        }

        abort_unless($path && Storage::disk('local')->exists($path), 404, 'File tidak ditemukan.');

        // Ditampilkan di browser (inline); nama asli dipakai sebagai nama saat disimpan.
        return Storage::disk('local')->response($path, $nama);
    }

    public function destroy($id)
    {
        $item = PermohonanSloPengumpulanLimbahB3::findOrFail($id);

        foreach (PermohonanSloPengumpulanLimbahB3::BERKAS as $b) {
            $nilai = $item->{$b['field']};
            if (! $nilai) {
                continue;
            }
            if (! empty($b['multiple'])) {
                foreach ($nilai as $berkas) {
                    Storage::disk('local')->delete($berkas['path'] ?? '');
                }
            } else {
                Storage::disk('local')->delete($nilai);
            }
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data permohonan berhasil dihapus!');
    }

    public function exportCsv()
    {
        $fileName = 'data_permohonan_slo_limbah_b3_' . date('Y-m-d_H-i') . '.csv';
        $rows = PermohonanSloPengumpulanLimbahB3::where('status', '!=', 'Draf')->orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = [
            'No', 'Nama Penanggung Jawab', 'Email', 'No. HP',
            'Nama Usaha/Fasilitas', 'Jenis Kegiatan', 'Alamat Lokasi', 'Nomor NIB',
            'Jumlah Manifest', 'Tanggal Kirim', 'Status',
        ];

        $callback = function () use ($rows, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM agar terbaca UTF-8 di Excel
            fputcsv($file, $columns, ';');

            foreach ($rows as $i => $r) {
                fputcsv($file, [
                    $i + 1,
                    $r->nama_penanggung_jawab,
                    $r->email,
                    '="' . $r->no_hp . '"',
                    $r->nama_kegiatan,
                    $r->jenis_kegiatan,
                    $r->alamat_lokasi,
                    '="' . $r->nomor_nib . '"',
                    count($r->file_manifest_lb3 ?? []),
                    $r->tanggal_kirim ? Carbon::parse($r->tanggal_kirim)->timezone('Asia/Jakarta')->format('d-m-Y H:i') : '-',
                    $r->status ?? 'Pending',
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}