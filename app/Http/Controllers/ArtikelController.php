<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\Request;

class ArtikelController extends Controller
{
    // Halaman daftar artikel (kartu), dengan pencarian dan jumlah data per halaman
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [6, 9, 12, 24], true) ? (int) $request->per_page : 9;
        $q = trim((string) $request->q);

        $query = Artikel::orderBy('tanggal', 'desc');

        if ($q !== '') {
            $query->where('judul', 'like', '%' . $q . '%');
        }

        $artikels = $query->paginate($perPage)->withQueryString();

        return view('Client.artikel', compact('artikels', 'q', 'perPage'));
    }

    // Halaman isi artikel
    public function show(Request $request, $slug)
    {
        $artikel = Artikel::where('slug', $slug)->firstOrFail();

        // Tambah jumlah dilihat, maksimal sekali per sesi browser (refresh tidak menambah)
        $key = 'artikel_viewed_' . $artikel->_id;
        if (!$request->session()->has($key)) {
            $artikel->increment('views');
            $request->session()->put($key, true);
        }

        $terbaru = Artikel::where('slug', '!=', $slug)->orderBy('tanggal', 'desc')->limit(5)->get();
        $populer = Artikel::orderBy('views', 'desc')->limit(5)->get();

        return view('Client.artikel-detail', compact('artikel', 'terbaru', 'populer'));
    }
}
