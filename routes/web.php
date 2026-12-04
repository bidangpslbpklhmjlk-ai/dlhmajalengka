<?php

use App\Http\Controllers\Admin\AkunSayaController;
use App\Http\Controllers\Admin\ArtikelController as AdminArtikel;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BaganController;
use App\Http\Controllers\Admin\BeritaController as AdminBerita;
use App\Http\Controllers\Admin\DokumenController as AdminDokumenController;
use App\Http\Controllers\Admin\GaleriFotoController;
use App\Http\Controllers\Admin\GaleriVideoController;
use App\Http\Controllers\Admin\InovasiController as AdminInovasiController;
use App\Http\Controllers\Admin\KelolaAkunController;
use App\Http\Controllers\Admin\NotifikasiController;
use App\Http\Controllers\Admin\PushSubscriptionController;
use App\Http\Controllers\Admin\AdiwiyataController as AdminAdiwiyataController;
use App\Http\Controllers\PelayananController;
use App\Http\Controllers\PengangkutanController;
use App\Http\Controllers\Admin\PengangkutanController as AdminPengangkutanController;
use App\Http\Controllers\PenyuluhanController;
use App\Http\Controllers\Admin\PenyuluhanController as AdminPenyuluhanController;
use App\Http\Controllers\PendampinganTPS3RController;
use App\Http\Controllers\Admin\PendampinganTPS3RController as AdminPendampinganTPS3RController;
use App\Http\Controllers\PengelolaanBankSampahController;
use App\Http\Controllers\Admin\PengelolaanBankSampahController as AdminPengelolaanBankSampahController;
use App\Http\Controllers\TenagaKebersihanController;
use App\Http\Controllers\Admin\TenagaKebersihanController as AdminTenagaKebersihanController;
use App\Http\Controllers\SLOMutuEmisiController;
use App\Http\Controllers\Admin\SLOMutuEmisiController as AdminSLOMutuEmisiController;
use App\Http\Controllers\PenebanganController;
use App\Http\Controllers\Admin\PenebanganController as AdminPenebanganController;
use App\Http\Controllers\SLOMutuAir_Controller;
use App\Http\Controllers\Admin\SLOMutuAir_Controller as AdminSLOController;
use App\Http\Controllers\Admin\StatusPelayananController;
use App\Http\Controllers\AdiwiyataController;
use App\Http\Controllers\SLOPengumpulanLimbahB3Controller;
use App\Http\Controllers\Admin\SLOPengumpulanLimbahB3Controller as AdminSLOPengumpulanLimbahB3Controller;
use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\UklUplController;
use App\Http\Controllers\Admin\UklUplController as AdminUklUplController;
use App\Http\Controllers\Admin\KaAndalController as AdminKaAndalController;
use App\Http\Controllers\KaAndalController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DokumenController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\InovasiController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/Dashboard', [HomeController::class, 'index']);

// Pencarian global dari search bar di beranda
Route::get('/cari', [SearchController::class, 'index'])->name('client.search');

// Route Sub-Menu Profil (Client / Publik)
Route::get('/profil/sejarah', function () {
    return view('Client.sejarah');
})->name('profil.sejarah');

Route::get('/profil/visi-misi', function () {
    return view('Client.Visi-misi');
})->name('profil.visi-misi');

Route::get('/profil/tugas-pokok', function () {
    return view('Client.tugas-pokok');
})->name('profil.tugas-pokok');

Route::get('/profil/fasilitas', function () {
    return view('Client.fasilitas');
})->name('profil.fasilitas');

Route::get('/profil/maklumat-pelayanan', function () {
    return view('Client.maklumat-pelayanan');
})->name('profil.maklumat-pelayanan');

Route::get('/profil/artikel', function () {
    return view('Client.artikel');
})->name('profil.artikel');

// Halaman daftar Pelayanan (kartu)
Route::get('/Pelayanan', [PelayananController::class, 'index'])->name('pelayanan.index');

Route::get('/Pelayanan/Pembinaan-Sekolah-Adiwiyata', function () {
    return view('Client.adiwiyata');
})->name('pelayanan.adiwiyata');

Route::get('/Pelayanan/Penebangan-', function () {
    return view('Client.penyuluhan');
})->name('pelayanan.edukasi.penyuluhan');

Route::get('/Pelayanan/Penebangan-Pohon', function () {
    return view('Client.penebangan');
})->name('pelayanan.penebangan');

Route::get('/Pelayanan/Pengangkutan-Sampah', function () {
    return view('Client.pengangkutan-sampah');
})->name('pelayanan.pengangkutan');

Route::get('/Pelayanan/Surat-Pernyataan-Kesanggupan-Pengelolaan-dan-Pemantauan', function () {
    return view('Client.pernyataan_kesanggupan');
})->name('pelayanan.pernyataan-kesanggupan');

Route::get('/Pelayanan/Surat-Permohonan-dan-Persetujuan-Dokumen-Pengelolaan-Lingkungan-Hidup', function () {
    return view('Client.persetujuan-dplh');
})->name('pelayanan.permohonan-persetujuan-dplh');

Route::get('/Pelayanan/Permohonan-Persetujuan-Dokumen-Pengelolaan-dan-Pemantauan-Lingkungan-Hidup', function () {
    return view('Client.pemeriksaan-penilaian-amdal');
})->name('pelayanan.pemeriksaan-amdal');

Route::get('/Pelayanan/Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3', function () {
    return view('Client.penyimpanan-limbahB3');
})->name('pelayanan.penyimpanan-limbahB3');

Route::get('/Pelayanan/Pemeriksaan-Kerangka-Acuan-Amdal', function () {
    return view('Client.kerangka-andal');
})->name('pelayanan.kerangka-andal');

Route::get('/Pelayanan/Pengelolaan-Ban k-Sampah', function () {
    return view('Client.bank-sampah');
})->name('pelayanan.bank-sampah');

Route::get('/Pelayanan/Permohonan-Surat-Kelayakan-Operasional-Pemenuhan-Baku-Mutu-Emisi', function () {
    return view('Client.slo-baku-emisi');
})->name('pelayanan.slo-emisi');

Route::get('/Pelayanan/Pembayaran-Retribusi-Sampah', function () {
    return view('Client.retribusi-sampah');
})->name('pelayanan.retribusi');

Route::get('/Pelayanan/Permohonan Pemeriksaan Dokumen UKL-UPL.', function () {
    return view('Client.permohonan-ukl-upl');
})->name('pelayanan.ukl-upl');

Route::get('/Pelayanan/Penerbitan-Persetujuan-Teknis-Emisi', function () {
    return view('Client.emisi');
})->name('pelayanan.emisi');

Route::get('/Pelayanan/Penerbitan-Surat-Kelayakan-Operasional', function () {
    return view('Client.slo-mutu-air');
})->name('pelayanan.slo-mutu-air');

Route::get('/Pelayanan/Permintaan-Dukungan-Tenaga Kebersihan', function () {
    return view('Client.tenaga-kebersihan');
})->name('pelayanan.tenaga-kebersihan');

Route::get('/Pelayanan/Pendampingan-Pembangunan-Pengelolaan-TPS-3R', function () {
    return view('Client.pendampingan-pengelolaan');
})->name('pelayanan.pengelolaan-tps');

Route::get('/Pelayanan/Penerbitan-SLO-Pengumpulan-Pemanfaatan-Limbah-B3', function () {
    return view('Client.slo-pengumpulan-limbahB3');
})->name('pelayanan.slo-limbah-b3');

Route::get('/Pelayanan/Persetujuan-Teknis-Pembuangan/Pemanfaatan-Air-Limbah.', function () {
    return view('Client.pembuangan-air-limbah');
})->name('pelayanan.air-limbah');

Route::get('/Survey-Kepuasan-Masyarakat', function () {
    return view('Client.skm');
})->name('client.skm');

Route::get('/FAQ', [FaqController::class, 'index'])->name('client.faq');

Route::redirect('/Dokumen' , '/dokumen');

//Route::get('/Dokumen', function () {
//    return view('Client.dokumen');
//})->name('client.dokumen');

// Route untuk Sisi Klien (Publik) - Bagan Struktural
Route::get('/profil/bagan', [ClientController::class, 'showBagan'])->name('client.bagan');

// ==========================================
// AREA AUTH & ADMIN (Digabung ke prefix 'portal-dlh')
// ==========================================
Route::prefix('portal-dlh')->group(function () {
    // Login & Logout
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('admin.logout');

    // Area Khusus Admin (Wajib Login)
    Route::middleware(['auth:admin'])->group(function () {
        // Dashboard admin (angka diambil dari database lewat config/admin_menu.php)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::redirect('/admin/dashboard', '/portal-dlh/dashboard');

        // Notifikasi permohonan masuk (semua admin; isi disaring per bidang di controller)
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('admin.notifikasi.index');
        Route::post('/notifikasi/dibaca-semua', [NotifikasiController::class, 'tandaiSemua'])->name('admin.notifikasi.read-all');
        Route::post('/notifikasi/{notifikasi}/dibaca', [NotifikasiController::class, 'tandaiDibaca'])->name('admin.notifikasi.read');

        // Push notification perangkat admin (OneSignal Web Push)
        Route::get('/push/config', [PushSubscriptionController::class, 'config'])->name('admin.push.config');
        Route::post('/push/subscribe', [PushSubscriptionController::class, 'subscribe'])->name('admin.push.subscribe');
        Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('admin.push.unsubscribe');

        // Tandai status pelayanan: Selesai / Belum (Pending)
        Route::post('/status-pelayanan/{jenis}/{id}', [StatusPelayananController::class, 'update'])
            ->name('admin.status-pelayanan.update');

        // Akun sendiri: semua admin bisa mengganti username/password-nya
        Route::get('/akun-saya', [AkunSayaController::class, 'index'])->name('admin.akun-saya');
        Route::post('/akun-saya/username', [AkunSayaController::class, 'updateUsername'])->name('admin.akun-saya.username');
        Route::post('/akun-saya/password', [AkunSayaController::class, 'resetPassword'])->name('admin.akun-saya.password');

        // Kelola seluruh akun: khusus super admin
        Route::middleware('superadmin')->group(function () {
            Route::get('/kelola-akun', [KelolaAkunController::class, 'index'])->name('admin.kelola-akun.index');
            Route::get('/kelola-akun/tambah', [KelolaAkunController::class, 'create'])->name('admin.kelola-akun.create');
            Route::post('/kelola-akun', [KelolaAkunController::class, 'store'])->name('admin.kelola-akun.store');
            Route::get('/kelola-akun/{admin}/edit', [KelolaAkunController::class, 'edit'])->name('admin.kelola-akun.edit');
            Route::put('/kelola-akun/{admin}', [KelolaAkunController::class, 'update'])->name('admin.kelola-akun.update');
            Route::delete('/kelola-akun/{admin}', [KelolaAkunController::class, 'destroy'])->name('admin.kelola-akun.destroy');
            Route::post('/kelola-akun/{admin}/password', [KelolaAkunController::class, 'resetPassword'])->name('admin.kelola-akun.password');
        });

        // CRUD Bagan Struktural Admin (URL menjadi: portal-dlh/bagan)
        Route::get('/bagan', [BaganController::class, 'index'])->name('admin.bagan.index');
        Route::post('/bagan', [BaganController::class, 'store'])->name('admin.bagan.store');
        Route::put('/bagan/{id}', [BaganController::class, 'update'])->name('admin.bagan.update');
        Route::delete('/bagan/{id}', [BaganController::class, 'destroy'])->name('admin.bagan.destroy');
    });
});

// Sisi Klien (Publik) Berita
Route::get('/Informasi/Berita', [BeritaController::class, 'indexBerita'])->name('client.berita');
Route::get('/Informasi/Berita/{slug}', [BeritaController::class, 'showBerita'])->name('client.berita.detail');

// Sisi Admin Berita (Di dalam grup portal-dlh)
Route::prefix('portal-dlh')->middleware(['auth:admin'])->group(function () {
    // ... rute dashboard & bagan yang sudah ada ...

    Route::get('/informasi/Berita', [AdminBerita::class, 'index'])->name('admin.berita');
    Route::post('/Informsi/Berita', [AdminBerita::class, 'store'])->name('admin.store');
    Route::put('/Informasi/Berita/{id}', [AdminBerita::class, 'update'])->name('admin.update');
    Route::delete('/Informasi/Berita/{id}', [AdminBerita::class, 'destroy'])->name('admin.destroy');
});

// Sisi Klien (Publik) artikel
Route::get('Informasi/Artikel', [ArtikelController::class, 'index'])->name('client.artikel');
Route::get('/Informasi/Artikel/{slug}', [ArtikelController::class, 'show'])->name('client.artikel.detail');

// Sisi Admin Artikel (Di dalam grup portal-dlh)
Route::prefix('portal-dlh')->middleware(['auth:admin'])->group(function () {
    // ... rute dashboard & bagan yang sudah ada ...

    Route::get('/artikel', [AdminArtikel::class, 'index'])->name('admin.artikel.index');
    Route::post('/artikel', [AdminArtikel::class, 'store'])->name('admin.artikel.store');
    Route::put('/artikel/{id}', [AdminArtikel::class, 'update'])->name('admin.artikel.update');
    Route::delete('/artikel/{id}', [AdminArtikel::class, 'destroy'])->name('admin.artikel.destroy');
});

// ==========================================
// Galeri (Client / Publik)
// ==========================================
Route::prefix('galeri')->group(function () {
    Route::get('/foto', [GaleriController::class, 'foto'])->name('client.galeri.foto');
    Route::get('/video', [GaleriController::class, 'video'])->name('client.galeri.video');
});

// ==========================================
// Galeri (Admin, wajib login)
// ==========================================
Route::prefix('portal-dlh/galeri')->middleware(['auth:admin'])->group(function () {
    Route::get('/foto', [GaleriFotoController::class, 'index'])->name('admin.galeri.foto.index');
    Route::post('/foto', [GaleriFotoController::class, 'store'])->name('admin.galeri.foto.store');
    Route::put('/foto/{id}', [GaleriFotoController::class, 'update'])->name('admin.galeri.foto.update');
    Route::delete('/foto/{id}', [GaleriFotoController::class, 'destroy'])->name('admin.galeri.foto.destroy');

    Route::get('/video', [GaleriVideoController::class, 'index'])->name('admin.galeri.video.index');
    Route::post('/video', [GaleriVideoController::class, 'store'])->name('admin.galeri.video.store');
    Route::put('/video/{id}', [GaleriVideoController::class, 'update'])->name('admin.galeri.video.update');
    Route::delete('/video/{id}', [GaleriVideoController::class, 'destroy'])->name('admin.galeri.video.destroy');
});

// ==========================================
// Dokumen (Client / Publik)
// ==========================================
Route::prefix('dokumen')->group(function () {
    Route::get('/', [DokumenController::class, 'index'])->name('client.dokumen');
    Route::get('/{id}/lihat', [DokumenController::class, 'lihat'])->name('client.dokumen.lihat');
    Route::get('/{id}/unduh', [DokumenController::class, 'unduh'])->name('client.dokumen.unduh');
});

// ==========================================
// Dokumen (Admin, wajib login)
// ==========================================
Route::prefix('portal-dlh/dokumen')->middleware(['auth:admin'])->group(function () {
    Route::get('/', [AdminDokumenController::class, 'index'])->name('admin.dokumen.index');
    Route::post('/', [AdminDokumenController::class, 'store'])->name('admin.dokumen.store');
    Route::put('/{id}', [AdminDokumenController::class, 'update'])->name('admin.dokumen.update');
    Route::delete('/{id}', [AdminDokumenController::class, 'destroy'])->name('admin.dokumen.destroy');
});

Route::get('/informasi/inovasi', [InovasiController::class, 'index'])->name('client.inovasi');
Route::get('/informasi/inovasi/{slug}', [InovasiController::class, 'show'])->name('client.inovasi.detail');

// ==========================================
// Inovasi (Admin, wajib login)
// ==========================================
Route::prefix('portal-dlh/informasi/inovasi')->middleware(['auth:admin'])->group(function () {
    Route::get('/', [AdminInovasiController::class, 'index'])->name('admin.inovasi.index');
    Route::post('/', [AdminInovasiController::class, 'store'])->name('admin.inovasi.store');
    Route::put('/{id}', [AdminInovasiController::class, 'update'])->name('admin.inovasi.update');
    Route::delete('/{id}', [AdminInovasiController::class, 'destroy'])->name('admin.inovasi.destroy');
});

// RUTE CLIENT (PUBLIK)
Route::get('/adiwiyata/pendaftaran', [AdiwiyataController::class, 'formAdiwiyata'])->name('client.adiwiyata.form');
Route::post('/adiwiyata/pendaftaran', [AdiwiyataController::class, 'storeAdiwiyata'])->name('client.adiwiyata.store');

// RUTE ADMIN (PORTAL-DLH)
Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PPKLH])->group(function () {
    Route::get('/adiwiyata', [AdminAdiwiyataController::class, 'index'])->name('admin.adiwiyata.index');
    Route::get('/adiwiyata/export-csv', [AdminAdiwiyataController::class, 'exportCsv'])->name('admin.adiwiyata.export');
    Route::delete('/adiwiyata/{id}', [AdminAdiwiyataController::class, 'destroy'])->name('admin.adiwiyata.destroy');
    Route::get('/adiwiyata/{id}/dokumen/{jenis}', [AdminAdiwiyataController::class, 'dokumen'])->whereIn('jenis', ['surat', 'sk'])->name('admin.adiwiyata.dokumen');
});

Route::get('/Pelayanan/Penyuluhan-Lingkungan-Hidup', [PenyuluhanController::class, 'form'])->name('client.penyuluhan.form');
Route::post('/Pelayanan/Penyuluhan-Lingkungan-Hidup', [PenyuluhanController::class, 'store'])->middleware('throttle:10,1')->name('client.penyuluhan.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PPKLH])->group(function () {
    Route::get('/penyuluhan', [AdminPenyuluhanController::class, 'index'])->name('admin.penyuluhan.index');
    Route::get('/penyuluhan/export-csv', [AdminPenyuluhanController::class, 'exportCsv'])->name('admin.penyuluhan.export');
    Route::get('/penyuluhan/{id}/dokumen', [AdminPenyuluhanController::class, 'dokumen'])->name('admin.penyuluhan.dokumen');
    Route::delete('/penyuluhan/{id}', [AdminPenyuluhanController::class, 'destroy'])->name('admin.penyuluhan.destroy');
});

Route::get('/Pelayanan/Permohonan-Penebangan-Pohon', [PenebanganController::class, 'form'])->name('client.penebangan.form');
Route::post('/Pelayanan/Permohonan-Penebangan-Pohon', [PenebanganController::class, 'store'])->middleware('throttle:10,1')->name('client.penebangan.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PPKLH])->group(function () {
    Route::get('/penebangan', [AdminPenebanganController::class, 'index'])->name('admin.penebangan.index');
    Route::get('/penebangan/export-csv', [AdminPenebanganController::class, 'exportCsv'])->name('admin.penebangan.export');
    Route::get('/penebangan/{id}/berkas/{jenis}', [AdminPenebanganController::class, 'berkas'])->whereIn('jenis', ['surat', 'ktp', 'foto', 'denah'])->name('admin.penebangan.berkas');
    Route::delete('/penebangan/{id}', [AdminPenebanganController::class, 'destroy'])->name('admin.penebangan.destroy');
});

Route::get('/Pelayanan/Permohonan-Pengangkutan-Sampah', [PengangkutanController::class, 'formPengangkutan'])->name('client.pengangkutan-sampah.form');
Route::post('/Pelayanan/Permohonan-Pengangkutan-Sampah', [PengangkutanController::class, 'storePengangkutan'])->middleware('throttle:10,1')->name('client.pengangkutan.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/pengangkutan', [AdminPengangkutanController::class, 'index'])->name('admin.pengangkutan.index');
    Route::get('/pengangkutan/export-csv', [AdminPengangkutanController::class, 'exportCsv'])->name('admin.pengangkutan.export');
    Route::get('/pengangkutan/{id}/dokumen', [AdminPengangkutanController::class, 'dokumen'])->name('admin.pengangkutan.dokumen');
    Route::delete('/pengangkutan/{id}', [AdminPengangkutanController::class, 'destroy'])->name('admin.pengangkutan.destroy');
});

Route::get('/Pelayanan/Permohonan-Dukungan-Tenaga-Kebersihan', [TenagaKebersihanController::class, 'formTenagaKebersihan'])->name('client.tenaga-kebersihan.form');
Route::post('/Pelayanan/Permohonan-PDukungan-Tenaga-Kebersihan', [TenagaKebersihanController::class, 'storeTenagaKebersihan'])->middleware('throttle:10,1')->name('client.tenaga-kebersihan.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/tenaga-kebersihan', [AdminTenagaKebersihanController::class, 'index'])->name('admin.tenaga-kebersihan.index');
    Route::get('/tenaga-kebersihan/export-csv', [AdminTenagaKebersihanController::class, 'exportCsv'])->name('admin.tenaga-kebersihan.export');
    Route::get('/tenaga-kebersihan/{id}/dokumen', [AdminTenagaKebersihanController::class, 'dokumen'])->name('admin.tenaga-kebersihan.dokumen');
    Route::delete('/tenaga-kebersihan/{id}', [AdminTenagaKebersihanController::class, 'destroy'])->name('admin.tenaga-kebersihan.destroy');
});


// ==========================================
// Permohonan Persetujuan Teknis Emisi
// ==========================================
Route::get('/Pelayanan/Permohonan-Persetujuan-Teknis-Emisi', [\App\Http\Controllers\EmisiController::class, 'form'])->name('client.emisi.form');
Route::post('/Pelayanan/Permohonan-Persetujuan-Teknis-Emisi', [\App\Http\Controllers\EmisiController::class, 'store'])->middleware('throttle:10,1')->name('client.emisi.store');
Route::get('/Pelayanan/Permohonan-Persetujuan-Teknis-Emisi/draf/{token}', [\App\Http\Controllers\EmisiController::class, 'draft'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('client.emisi.draft');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/emisi', [\App\Http\Controllers\Admin\EmisiController::class, 'index'])->name('admin.emisi.index');
    Route::get('/emisi/export-csv', [\App\Http\Controllers\Admin\EmisiController::class, 'exportCsv'])->name('admin.emisi.export');
    Route::get('/emisi/{id}/berkas/{jenis}', [\App\Http\Controllers\Admin\EmisiController::class, 'berkas'])->whereIn('jenis', ['surat', 'identitas', 'legalitas', 'nib', 'lahan', 'integrasi', 'teknis'])->name('admin.emisi.berkas');
    Route::delete('/emisi/{id}', [\App\Http\Controllers\Admin\EmisiController::class, 'destroy'])->name('admin.emisi.destroy');
});

// ==========================================
// Permohonan SLO Mutu air
// ==========================================
Route::get('/Pelayanan/Permohonan-Penerbitan-SLO-Pemenuhan-Baku-Mutu-Air-Form', [SLOMutuAir_Controller::class, 'form'])->name('client.slo-mutu-air.form');
Route::post('/Pelayanan/Permohonan-Penerbitan-SLO-Pemenuhan-Baku-Mutu-Air', [SLOMutuAir_Controller::class, 'store'])->middleware('throttle:10,1')->name('client.slo-mutu-air.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/slo-mutu-air', [AdminSLOController::class, 'index'])->name('admin.slo-mutu-air.index');
    Route::get('/slo-mutu-air/export-csv', [AdminSLOController::class, 'exportCsv'])->name('admin.slo-mutu-air.export');
    Route::get('/slo-mutu-air/{id}/berkas/{jenis}', [AdminSLOController::class, 'berkas'])->whereIn('jenis', ['nib', 'lingkungan', 'teknis', 'uji', 'sop', 'sertlab'])->name('admin.slo-mutu-air.berkas');
    Route::delete('/slo-mutu-air/{id}', [AdminSLOController::class, 'destroy'])->name('admin.slo-mutu-air.destroy');
});

Route::get('/Pelayanan/Formulir-Permohonan-Surat-Kelayakan-Operasional-Pemenuhan-Baku-Mutu-Emisi-Form', [SLOMutuEmisiController::class, 'form'])->name('client.slo-baku-emisi.form');
Route::post('/Pelayanan/Permohonan-Surat-Kelayakan-Operasional-Pemenuhan-Baku-Mutu-Emisi-Store', [SLOMutuEmisiController::class, 'store'])->middleware('throttle:10,1')->name('client.slo-baku-emisi.store');
Route::get('/Pelayanan/Permohonan-Surat-Kelayakan-Operasional/draf/{token}', [SLOMutuEmisiController::class, 'draft'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('client.slo-baku-emisi.draft');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PPKLH])->group(function () {
    Route::get('/slo-baku-emisi', [AdminSLOMutuEmisiController::class, 'index'])->name('admin.slo-baku-emisi.index');
    Route::get('/slo-baku-emisi/export-csv', [AdminSLOMutuEmisiController::class, 'exportCsv'])->name('admin.slo-baku-emisi.export');
    Route::get('/slo-baku-emisi/{id}/berkas/{jenis}', [AdminSLOMutuEmisiController::class, 'berkas'])->whereIn('jenis', ['surat', 'identitas', 'legalitas', 'nib', 'lahan', 'integrasi', 'teknis'])->name('admin.slo-baku-emisi.berkas');
    Route::delete('/slo-baku-emisi/{id}', [AdminSLOMutuEmisiController::class, 'destroy'])->name('admin.slo-baku-emisi.destroy');
});

Route::get('/Pelayanan/Pendampingan-Pembangunan-Pengelolaan-TPS-3R-Form', [PendampinganTPS3RController::class, 'form'])->name('client.pendampingan-tps3r.form');
Route::post('/Pelayanan/Pendampingan-Pembangunan-Pengelolaan-TPS-3R-Store', [PendampinganTPS3RController::class, 'store'])->middleware('throttle:10,1')->name('client.pendampingan-tps3r.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/pendampingan-tps3r', [AdminPendampinganTPS3RController::class, 'index'])->name('admin.pendampingan-tps3r.index');
    Route::get('/pendampingan-tps3r/export-csv', [AdminPendampinganTPS3RController::class, 'exportCsv'])->name('admin.pendampingan-tps3r.export');
    Route::get('/pendampingan-tps3r/{id}/berkas/{jenis}', [AdminPendampinganTPS3RController::class, 'berkas'])->whereIn('jenis', ['surat', 'foto_ktp'])->name('admin.pendampingan-tps3r.berkas');
    Route::delete('/pendampingan-tps3r/{id}', [AdminPendampinganTPS3RController::class, 'destroy'])->name('admin.pendampingan-tps3r.destroy');
});

Route::get('/Pelayanan/Pengelolaan-Sampah-Pada-Bank-Sampah-dan-TPS3R-Form', [PengelolaanBankSampahController::class, 'form'])->name('client.pengelolaan-bank-sampah.form');
Route::post('/Pelayanan/Pengelolaan-Sampah-Pada-Bank-Sampah-dan-TPS3R-Store', [PengelolaanBankSampahController::class, 'store'])->middleware('throttle:10,1')->name('client.pengelolaan-bank-sampah.store');

Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/pengelolaan-bank-sampah', [AdminPengelolaanBankSampahController::class, 'index'])->name('admin.pengelolaan-bank-sampah.index');
    Route::get('/pengelolaan-bank-sampah/export-csv', [AdminPengelolaanBankSampahController::class, 'exportCsv'])->name('admin.pengelolaan-bank-sampah.export');
    Route::get('/pengelolaan-bank-sampah/{id}/berkas/{jenis}', [AdminPengelolaanBankSampahController::class, 'berkas'])->whereIn('jenis', ['surat', 'foto_ktp'])->name('admin.pengelolaan-bank-sampah.berkas');
    Route::delete('/pengelolaan-bank-sampah/{id}', [AdminPengelolaanBankSampahController::class, 'destroy'])->name('admin.pengelolaan-bank-sampah.destroy');
});

Route::get('/Pelayanan/Permohonan-Pemeriksaan-UKL-UPL-Form', [UklUplController::class, 'form'])->name('client.permohonan-ukl-upl.form');
Route::post('/Pelayanan/Permohonan-Pemeriksaan-UKL-UPL-Store', [UklUplController::class, 'store'])->middleware('throttle:10,1')->name('client.permohonan-ukl-upl.store');
Route::get('/Pelayanan/Permohonan-Pemeriksaan-UKL-UPL/draf/{token}', [UklUplController::class, 'draft'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('client.permohonan-ukl-upl.draft');

// ==========================================
// Permohonan Pemeriksaan UKL-UPL (admin, wajib login)
// ==========================================
Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PPLH])->group(function () {
    Route::get('/permohonan-ukl-upl', [AdminUklUplController::class, 'index'])->name('admin.permohonan-ukl-upl.index');
    Route::get('/permohonan-ukl-upl/export-csv', [AdminUklUplController::class, 'exportCsv'])->name('admin.permohonan-ukl-upl.export');
    Route::get('/permohonan-ukl-upl/{id}/berkas/{jenis}/{urut?}', [AdminUklUplController::class, 'berkas'])
        ->whereIn('jenis', ['surat', 'kkpr', 'perencanaan', 'siteplan', 'pertek_air', 'pertek_emisi', 'pertek_lb3', 'peta', 'pendukung', 'draft'])
        ->whereNumber('urut')
        ->name('admin.permohonan-ukl-upl.berkas');
    Route::delete('/permohonan-ukl-upl/{id}', [AdminUklUplController::class, 'destroy'])->name('admin.permohonan-ukl-upl.destroy');
});

Route::get('/Pelayanan/Permohonan-Pemeriksaan-KA-Andal-Form', [KaAndalController::class, 'form'])->name('client.ka-andal.form');
Route::post('/Pelayanan/Permohonan-Pemeriksaan-KA-Andal-Store', [KaAndalController::class, 'store'])->middleware('throttle:10,1')->name('client.ka-andal.store');
Route::get('/Pelayanan/Permohonan-Pemeriksaan-KA-Andal/draf/{token}', [KaAndalController::class, 'draft'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('client.ka-andal.draft');

// ==========================================
// Permohonan Pemeriksaan KA Andal (admin, wajib login)
// ==========================================
Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PPLH])->group(function () {
    Route::get('/ka-andal', [AdminKaAndalController::class, 'index'])->name('admin.ka-andal.index');
    Route::get('/ka-andal/export-csv', [AdminKaAndalController::class, 'exportCsv'])->name('admin.ka-andal.export');
    Route::get('/ka-andal/{id}/berkas/{jenis}/{urut?}', [AdminKaAndalController::class, 'berkas'])
        ->whereIn('jenis', ['pkkpr', 'pippib', 'lindung', 'awal', 'lpjp', 'sertifikasi', 'peta', 'pengumuman', 'cv', 'formulir', 'lampiran', 'penapisan', 'sppl', 'nib', 'pernyataan', 'permohonan'])
        ->whereNumber('urut')
        ->name('admin.ka-andal.berkas');
    Route::delete('/ka-andal/{id}', [AdminKaAndalController::class, 'destroy'])->name('admin.ka-andal.destroy');
});

Route::get('/Pelayanan/Permohonan-SLO-Limbah-B3', [SLOPengumpulanLimbahB3Controller::class, 'form'])->name('client.slo-limbah-b3.form');
Route::post('/Pelayanan/Permohonan-SLO-Limbah-B3', [SLOPengumpulanLimbahB3Controller::class, 'store'])->middleware('throttle:10,1')->name('client.slo-limbah-b3.store');
Route::get('/Pelayanan/Permohonan-SLO-Limbah-B3/draf/{token}', [SLOPengumpulanLimbahB3Controller::class, 'draft'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('client.slo-limbah-b3.draft');

// ==========================================
// Permohonan SLO Limbah B3 (admin, wajib login)
// ==========================================
Route::prefix('portal-dlh')->middleware(['auth:admin', 'bidang:' . \App\Models\Admin::BIDANG_PSLB3PKLH])->group(function () {
    Route::get('/slo-limbah-b3', [AdminSLOPengumpulanLimbahB3Controller::class, 'index'])->name('admin.slo-limbah-b3.index');
    Route::get('/slo-limbah-b3/export-csv', [AdminSLOPengumpulanLimbahB3Controller::class, 'exportCsv'])->name('admin.slo-limbah-b3.export');
    Route::get('/slo-limbah-b3/{id}/berkas/{jenis}/{urut?}', [AdminSLOPengumpulanLimbahB3Controller::class, 'berkas'])
        ->whereIn('jenis', ['surat', 'kajian', 'nib', 'lingkungan', 'pertek', 'rancang', 'sop', 'ujicoba', 'pengujian', 'manifest', 'sertifikat'])
        ->whereNumber('urut')
        ->name('admin.slo-limbah-b3.berkas');
    Route::delete('/slo-limbah-b3/{id}', [AdminSLOPengumpulanLimbahB3Controller::class, 'destroy'])->name('admin.slo-limbah-b3.destroy');
});


