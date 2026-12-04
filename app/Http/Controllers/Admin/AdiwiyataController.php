<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PendaftaranAdiwiyata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdiwiyataController extends Controller
{
    // Menampilkan daftar pengajuan di Sisi Admin
    public function index(Request $request)
    {
        $search = $request->input('search');
        $data = PendaftaranAdiwiyata::when($search, function($query, $search) {
            return $query->where('nama_sekolah', 'like', "%{$search}%")
                         ->orWhere('npsn', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('kecamatan', 'like', "%{$search}%");
        })->latest()->paginate(10);
 
        return view('Admin.adiwiyata', compact('data', 'search'));
    }

    // Tampilkan PDF langsung dari storage (tanpa bergantung pada symlink public/storage)
    public function dokumen($id, $jenis)
    {
        $item = PendaftaranAdiwiyata::findOrFail($id);
        $path = $jenis === 'surat' ? $item->file_surat_usulan : $item->file_sk_tim;

        abort_unless($path && Storage::disk('public')->exists($path), 404, 'File dokumen tidak ditemukan.');

        return Storage::disk('public')->response($path, basename($path), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }

    // Hapus pengajuan beserta file PDF-nya
    public function destroy($id)
    {
        $item = PendaftaranAdiwiyata::findOrFail($id);

        foreach (['file_surat_usulan', 'file_sk_tim'] as $field) {
            if ($item->$field) {
                Storage::disk('public')->delete($item->$field);
            }
        }
        $item->delete();

        return redirect()->back()->with('success', 'Data pengajuan berhasil dihapus!');
    }

    // Export Data ke File CSV / Excel
    public function exportCsv()
    {
        $fileName = 'data_pengajuan_adiwiyata_' . date('Y-m-d_H-i') . '.csv';
        $pengajuans = PendaftaranAdiwiyata::all();

        $headers = array(
            "Content-type"        => "text/csv; charset=utf-8",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('No', 'Nama Sekolah', 'NPSN', 'Jenjang', 'Kecamatan', 'Email PIC', 'WhatsApp PIC', 'Tanggal Pengajuan', 'Status');

        $callback = function() use($pengajuans, $columns) {
            $file = fopen('php://output', 'w');
            // Tambahkan BOM untuk dukungan UTF-8 di Microsoft Excel
            fputs($file, "\xEF\xBB\xBF");
            fputcsv($file, $columns, ';');

            foreach ($pengajuans as $index => $row) {
                fputcsv($file, array(
                    $index + 1,
                    $row->nama_sekolah,
                    $row->npsn,
                    $row->jenjang,
                    $row->kecamatan,
                    $row->email ?? '-',
                    $row->kontak_pic,
                    $row->created_at ? $row->created_at->format('d-m-Y H:i') : '-',
                    $row->status ?? 'Pending'
                ) , ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}