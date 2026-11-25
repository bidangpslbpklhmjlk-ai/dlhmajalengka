<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengelolaanBankSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengelolaanBankSampahController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $data = PengelolaanBankSampah::when($search, function ($query, $search) {
            return $query->where(function ($q) use ($search) {
                $q->where('nama_pemohon', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        })->latest()->paginate(10)->withQueryString();

        return view('Admin.pengelolaan-bank-sampah', compact('data', 'search'));
    }

    // Tampilkan berkas (surat PDF / foto KTP) langsung dari storage
    public function berkas($id, $jenis)
    {
        $item = PengelolaanBankSampah::findOrFail($id);

        $path = match ($jenis) {
            'surat' => $item->file_surat_permohonan,
            'ktp'   => $item->foto_ktp,
            default => null,
        };

        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File tidak ditemukan.');

        return Storage::disk('public')->response($path);
    }

    public function destroy($id)
    {
        $item = PengelolaanBankSampah::findOrFail($id);

        foreach (['file_surat_permohonan', 'foto_ktp'] as $field) {
            if ($item->$field) {
                Storage::disk('public')->delete($item->$field);
            }
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data permohonan berhasil dihapus!');
    }

    public function exportCsv()
    {
        $fileName = 'data_permohonan_pendampingan_tps3r_' . date('Y-m-d_H-i') . '.csv';
        $rows = PengelolaanBankSampah::orderBy('created_at', 'desc')->get();

        $headers = [
            'Content-type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=$fileName",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $columns = ['No', 'Nama Pemohon', 'No. HP', 'Email', 'Alamat', 'Link Surat Permohonan', 'Link Foto KTP', 'Status'];

        $callback = function () use ($rows, $columns) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF"); // BOM agar UTF-8 terbaca benar di Excel
            fputcsv($file, $columns, ';');

            foreach ($rows as $i => $r) {
                $fileSurat = $r->file_surat_permohonan ? route('admin.pendampingan-tps3r.berkas', [$r->id, 'surat']) : '-';
                $fotokKtp   = $r->foto_ktp ? route('admin.pendampingan-tps3r.berkas', [$r->id, 'ktp']) : '-';

                fputcsv($file, [
                    $i + 1,
                    $r->nama_pemohon,
                    '="' . $r->no_hp . '"', // supaya angka 0 di depan tidak hilang di Excel
                    $r->email,
                    $r->alamat,
                    $fileSurat,
                    $fotoKtp,
                    $r->status ?? 'Pending',
                ], ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
