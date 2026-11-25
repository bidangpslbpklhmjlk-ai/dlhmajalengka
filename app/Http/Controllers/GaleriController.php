<?php

namespace App\Http\Controllers;

use App\Models\GaleriFoto;
use App\Models\GaleriVideo;
use Illuminate\Http\Request;

class GaleriController extends Controller
{
    // Halaman Galeri Foto
    public function foto(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [8, 12, 16, 24], true) ? (int) $request->per_page : 8;
        $q = trim((string) $request->q);

        $query = GaleriFoto::orderBy('tanggal', 'desc');

        if ($q !== '') {
            $query->where('judul', 'like', '%' . $q . '%');
        }

        $fotos = $query->paginate($perPage)->withQueryString();

        return view('Client.galeri-foto', compact('fotos', 'q', 'perPage'));
    }

    // Halaman Galeri Video
    public function video(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [3, 6, 9, 12], true) ? (int) $request->per_page : 6;
        $q = trim((string) $request->q);

        $query = GaleriVideo::orderBy('tanggal', 'desc');

        if ($q !== '') {
            $query->where('judul', 'like', '%' . $q . '%');
        }

        $videos = $query->paginate($perPage)->withQueryString();

        return view('Client.galeri-video', compact('videos', 'q', 'perPage'));
    }
}
