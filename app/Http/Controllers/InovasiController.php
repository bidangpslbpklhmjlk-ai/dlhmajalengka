<?php

namespace App\Http\Controllers;

use App\Models\Inovasi;
use Illuminate\Http\Request;

class InovasiController extends Controller
{
    // Halaman daftar inovasi (kartu), dengan pencarian dan jumlah data per halaman
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [6, 9, 12, 24], true) ? (int) $request->per_page : 9;
        $q = trim((string) $request->q);

        $query = Inovasi::orderBy('tanggal', 'desc');

        if ($q !== '') {
            $query->where('judul', 'like', '%' . $q . '%');
        }

        $inovasis = $query->paginate($perPage)->withQueryString();

        return view('Client.inovasi', compact('inovasis', 'q', 'perPage'));
    }

    // Halaman isi inovasi
    public function show(Request $request, $slug)
    {
        $inovasi = Inovasi::where('slug', $slug)->firstOrFail();

        // Tambah jumlah dilihat, maksimal sekali per sesi browser (refresh tidak menambah)
        $key = 'inovasi_viewed_' . $inovasi->_id;
        if (!$request->session()->has($key)) {
            $inovasi->increment('views');
            $request->session()->put($key, true);
        }

        return view('Client.inovasi-detail', compact('inovasi'));
    }
}
