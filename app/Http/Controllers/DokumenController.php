<?php

namespace App\Http\Controllers;

use App\Models\Dokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DokumenController extends Controller
{
    // Halaman daftar dokumen (publik): pencarian, filter kategori, jumlah data per halaman
    public function index(Request $request)
    {
        $perPage  = in_array((int) $request->per_page, [10, 20, 50], true) ? (int) $request->per_page : 10;
        $q        = trim((string) $request->q);
        $kategori = in_array($request->kategori, Dokumen::KATEGORI, true) ? $request->kategori : '';

        $query = Dokumen::orderBy('tahun', 'desc')->orderBy('created_at', 'desc');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', '%' . $q . '%')
                  ->orWhere('nomor', 'like', '%' . $q . '%');
            });
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        $dokumens = $query->paginate($perPage)->withQueryString();

        return view('Client.dokumen', [
            'dokumens'     => $dokumens,
            'q'            => $q,
            'kategori'     => $kategori,
            'perPage'      => $perPage,
            'kategoriList' => Dokumen::KATEGORI,
        ]);
    }

    // Buka PDF langsung di browser (jenis file lain otomatis diunduh)
    public function lihat($id)
    {
        $dokumen = Dokumen::findOrFail($id);

        if (!$dokumen->isPdf()) {
            return redirect()->route('client.dokumen.unduh', $dokumen->_id);
        }

        $disk = Storage::disk('local');
        abort_unless($dokumen->file && $disk->exists($dokumen->file), 404);

        return response()->file($disk->path($dokumen->file), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $this->namaUnduhan($dokumen) . '"',
        ]);
    }

    // Unduh dokumen dan tambah hitungan unduhan
    public function unduh($id)
    {
        $dokumen = Dokumen::findOrFail($id);

        $disk = Storage::disk('local');
        abort_unless($dokumen->file && $disk->exists($dokumen->file), 404);

        $dokumen->increment('unduhan');

        return $disk->download($dokumen->file, $this->namaUnduhan($dokumen));
    }

    // Nama file saat diunduh, dibuat dari judul: "Laporan Kinerja 2025" -> laporan-kinerja-2025.pdf
    private function namaUnduhan(Dokumen $dokumen): string
    {
        return (Str::slug($dokumen->judul) ?: 'dokumen') . '.' . $dokumen->ekstensi;
    }
}
