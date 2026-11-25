<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermohonanPenebangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PenebanganController extends Controller
{
    public function index(Request $request)
    { 
        $search = $request->input('search');

        $data = PermohonanPenebangan::when($search, function ($query, $search) {
            return $query->where(function ($q) use ($search) {
                $q->where('nama_pemohon', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('jenis_pohon', 'like', "%{$search}%")
                  ->orWhere('lokasi_pohon', 'like', "%{$search}%");
            });
        })->latest()->paginate(10)->withQueryString();

        return view('Admin.penebangan', compact('data', 'search'));
    }

    // Tampilkan berkas (surat PDF / foto / denah) langsung dari storage
    public function berkas($id, $jenis)
    {
        $item = PermohonanPenebangan::findOrFail($id);

        $path = match ($jenis) {
            'surat' => $item->file_surat_permohonan,
            'foto'  => $item->foto_kondisi_pohon,
            'ktp'   => $item->foto_ktp,
            'denah' => $item->denah_lokasi_pohon,
            default => null,
        };

        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File tidak ditemukan.');

        // response() otomatis menebak Content-Type (pdf / jpeg / png) dan menampilkannya inline
        return Storage::disk('public')->response($path);
    }

    public function destroy($id)
    {
        $item = PermohonanPenebangan::findOrFail($id);

        foreach (['file_surat_permohonan', 'foto_kondisi_pohon', 'denah_lokasi_pohon'] as $field) {
            if ($item->$field) {
                Storage::disk('public')->delete($item->$field);
            }
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data permohonan berhasil dihapus!');
    }

     public function exportCsv()
     {
        $fileName = 'data_permohonan_penebangan_' . date('Y-m-d_H-i') . '.csv';
        $rows = PermohonanPenebangan::orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = [
            'No', 'Nama Pemohon', 'No. HP Pemohon', 'Email', 
            'Lokasi Pohon', 'Jumlah Pohon', 'Jenis Pohon', 'Alasan Penebangan', 'Foto KTP',
            'Foto Kondisi Pohon', 'Denah Lokasi Pohon', 'Tanggal Usulan', 
            'Jam Usulan (WIB)', 'Tanggal Pengajuan', 'Status'
        ];

        $callback = function () use ($rows, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM agar terbaca UTF-8 dengan benar di Microsoft Excel
            fputcsv($file, $columns, ';');

            foreach ($rows as $i => $r) {
                // Mengonversi path foto menjadi URL publik agar bisa diakses/dilihat
                $fotoKtp     = $r->foto_ktp ? route('admin.penebangan.berkas', [$r->_id, 'ktp']) : '-';
                $fotoKondisi = $r->foto_kondisi_pohon ? route('admin.penebangan.berkas', [$r->_id, 'foto']) : '-';
                $denahLokasi = $r->denah_lokasi_pohon ? route('admin.penebangan.berkas', [$r->_id, 'denah']) : '-';

                fputcsv($file, [
                    $i + 1,
                    $r->nama_pemohon,
                    '="' . $r->no_hp . '"', // Agar nomor HP dengan angka 0 di depan tidak terpotong di Excel
                    $r->email,
                    $r->lokasi_pohon,         // Sesuaikan dengan nama kolom di database Anda
                    $r->jumlah_pohon,         // Sesuaikan dengan nama kolom di database Anda
                    $r->jenis_pohon,          // Sesuaikan dengan nama kolom di database Anda
                    $r->alasan_penebangan,    // Sesuaikan dengan nama kolom di database Anda
                    $fotoKtp,             // Link/URL Foto Kondisi Pohon
                    $fotoKondisi,             // Link/URL Foto Kondisi Pohon
                    $denahLokasi,             // Link/URL Denah Lokasi Pohon
                    $r->tanggal_usulan,
                    $r->jam_usulan,
                    $r->created_at ? $r->created_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') : '-',
                    $r->status ?? 'Pending',
                ] , ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
