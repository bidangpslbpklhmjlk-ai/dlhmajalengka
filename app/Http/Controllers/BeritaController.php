<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;

class BeritaController extends Controller
{
    // Halaman daftar berita (kartu), dengan pencarian dan jumlah data per halaman
    public function indexBerita(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [6, 9, 12, 24], true) ? (int) $request->per_page : 9;
        $q = trim((string) $request->q);

        $query = Berita::orderBy('tanggal', 'desc');

        if ($q !== '') {
            $query->where('judul', 'like', '%' . $q . '%');
        }

        $beritas = $query->paginate($perPage)->withQueryString();

        return view('Client.berita', compact('beritas', 'q', 'perPage'));
    }

    // Halaman isi berita
    public function showBerita(Request $request, $slug)
    {
        $berita = Berita::where('slug', $slug)->firstOrFail();

        // Tambah jumlah dilihat, maksimal sekali per sesi browser (refresh tidak menambah)
        $key = 'berita_viewed_' . $berita->_id;
        if (!$request->session()->has($key)) {
            $berita->increment('views');
            $request->session()->put($key, true);
        }

        $terbaru = Berita::where('slug', '!=', $slug)->orderBy('tanggal', 'desc')->limit(5)->get();
        $populer = Berita::orderBy('views', 'desc')->limit(5)->get();

        return view('Client.berita-detail', compact('berita', 'terbaru', 'populer'));
    }
}
