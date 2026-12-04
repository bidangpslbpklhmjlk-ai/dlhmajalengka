<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Berita;
use App\Models\GaleriFoto;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // Jumlah kartu layanan di beranda (sisanya lewat kartu "Layanan Lainnya")
    private const JUMLAH_LAYANAN_BERANDA = 3;

    // Jumlah foto galeri di beranda
    private const JUMLAH_FOTO_BERANDA = 4;

    public function index()
    {
        // Daftar URL atau path asset gambar background yang akan berotasi
        $backgrounds = [
            asset('assets/img/bg-dashboard.jpg'),
            asset('assets/img/kantor-dashboard-4.jpeg'),
            asset('assets/img/AlunMJL.jpg'),
           // asset('assets/img/staf.jpg')
        ];

        // 3 berita terbaru untuk section "Berita Terbaru" di beranda
        $beritaTerbaru = Berita::orderBy('tanggal', 'desc')->limit(3)->get();

        // 3 artikel terbaru untuk section "Artikel Terbaru" di beranda
        $artikelTerbaru = Artikel::orderBy('tanggal', 'desc')->limit(3)->get();

        // Beberapa layanan pertama (urutan mengikuti PelayananController::daftar())
        $semuaLayanan    = PelayananController::daftar();
        $layananBeranda  = array_slice($semuaLayanan, 0, self::JUMLAH_LAYANAN_BERANDA);
        $sisaLayanan     = count($semuaLayanan) - count($layananBeranda);

        // Foto galeri terbaru
        $galeriFoto = GaleriFoto::orderBy('tanggal', 'desc')->limit(self::JUMLAH_FOTO_BERANDA)->get();

        return view('/Client/Dashboard', compact(
            'backgrounds', 'beritaTerbaru', 'artikelTerbaru', 'layananBeranda', 'sisaLayanan', 'galeriFoto'
        ));
    }
}
