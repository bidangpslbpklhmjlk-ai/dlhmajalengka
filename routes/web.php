<?php

use Illuminate\Support\Facades\Route;

// ==========================================
// IMPORT CONTROLLERS
// ==========================================
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BeritaController;
use App\Http\Controllers\InvoiceCheckController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\PagesController as AdminPagesController;
use App\Http\Controllers\Admin\BeritaController as AdminBeritaController;
use App\Http\Controllers\Admin\AkuntabilitasController;
use App\Http\Controllers\Admin\WasteTripController;
use App\Http\Controllers\Admin\RuteAngkutController;
use App\Http\Controllers\Admin\GatepassController;
use App\Http\Controllers\Admin\ArmadaController;
use App\Http\Controllers\Admin\TarifController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\IndustriController;
use App\Http\Controllers\Admin\KategoriObjectRetribusiController;
use App\Http\Controllers\Admin\ObjectRetribusiController;
use App\Http\Controllers\Admin\KunjunganController;
use App\Http\Controllers\Admin\LokasiAngkutController;
use App\Http\Controllers\Admin\JabatanController;
use App\Http\Controllers\Admin\PegawaiController;
use App\Http\Controllers\Admin\PenugasanHarianController;
use App\Http\Controllers\Admin\KerusakanArmadaController;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\PeranController;
use App\Http\Controllers\Admin\NeracaSampahController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginLogController;
use App\Http\Controllers\Admin\VersiAplikasiController;
use App\Http\Controllers\Admin\JadwalArmadaController;
use App\Http\Controllers\Admin\BankSampahController;
use App\Http\Controllers\Admin\BsuController;
use App\Http\Controllers\Admin\MasterIndustriController;
use App\Http\Controllers\Admin\LimbahB3Controller;
use App\Http\Controllers\Admin\Lb3MasterController;


// ==========================================
// RUTE PUBLIK
// ==========================================
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/page/{category}/{slug}', [AdminPagesController::class, 'show'])->name('pages.show');
Route::get('/berita/{id}', [BeritaController::class, 'show'])->name('berita.show');

// --- INVOICE VERIFIKASI PUBLIK ---
Route::get('/cek-invoice', [InvoiceCheckController::class, 'index'])->name('invoice.check');
Route::post('/cek-invoice', [InvoiceCheckController::class, 'verify'])->name('invoice.verify')->middleware('throttle:20,1');
Route::get('/invoice/{barcode}', [InvoiceCheckController::class, 'show'])->name('invoice.show')->middleware('throttle:30,1');


// ==========================================
// AUTHENTIKASI ADMIN
// ==========================================
Route::get('/admin/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit')->middleware('throttle:5,1');
Route::post('/admin/logout', [AuthController::class, 'logout'])->name('admin.logout');


// ==========================================
// DASHBOARD ADMIN (WAJIB LOGIN)
// Setiap grup memakai middleware menu:<key>. Key ada di config/menus.php
// ==========================================
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {

    // --- BERANDA & DASHBOARD ---
    Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- MANAJEMEN PENGGUNA (hanya superadmin) ---
    Route::middleware('menu:pengguna')->group(function () {
        Route::post('pengguna/{pengguna}/reset-perangkat', [UserController::class, 'resetPerangkat'])
            ->name('pengguna.reset-perangkat');
        Route::get('riwayat-login', [LoginLogController::class, 'index'])
            ->name('riwayat-login.index');

        Route::resource('pengguna', UserController::class)
            ->except(['show'])
            ->parameters(['pengguna' => 'pengguna']);
        Route::resource('peran', PeranController::class)
            ->except(['show'])
            ->parameters(['peran' => 'peran']);
        Route::resource('versi-aplikasi', VersiAplikasiController::class)
            ->except(['show'])
            ->parameters(['versi-aplikasi' => 'versiAplikasi']);
    });

    // --- MANAJEMEN HALAMAN STATIS ---
    Route::middleware('menu:halaman')->group(function () {
        Route::post('/pages/upload-image', [AdminPagesController::class, 'uploadImage'])->name('pages.upload-image');
        Route::resource('pages', AdminPagesController::class);
    });

    // --- MANAJEMEN BERITA ---
    Route::middleware('menu:berita')->group(function () {
        Route::get('/berita', [AdminBeritaController::class, 'index'])->name('berita.index');
        Route::get('/berita/create', [AdminBeritaController::class, 'create'])->name('berita.create');
        Route::post('/berita', [AdminBeritaController::class, 'store'])->name('berita.store');
        Route::get('/berita/{id}/edit', [AdminBeritaController::class, 'edit'])->name('berita.edit');
        Route::put('/berita/{id}', [AdminBeritaController::class, 'update'])->name('berita.update');
        Route::delete('/berita/{id}', [AdminBeritaController::class, 'destroy'])->name('berita.destroy');
    });

    // --- MANAJEMEN DOKUMEN AKUNTABILITAS ---
    Route::middleware('menu:akuntabilitas')->group(function () {
        Route::get('akuntabilitas/download/{id}', [AkuntabilitasController::class, 'download'])->name('akuntabilitas.download');
        Route::resource('akuntabilitas', AkuntabilitasController::class);
    });

    // --- RUTE PENGANGKUTAN ---
    Route::middleware('menu:rute-angkut')->group(function () {
        Route::resource('rute-angkut', RuteAngkutController::class)
            ->parameters(['rute-angkut' => 'ruteAngkut']);
    });

    // --- GATEPASS ---
    Route::middleware('menu:gatepass')->group(function () {
        Route::get('/gatepass', [GatepassController::class, 'index'])->name('gatepass.index');
        Route::get('/gatepass/create', [GatepassController::class, 'create'])->name('gatepass.create');
        Route::post('/gatepass', [GatepassController::class, 'store'])->name('gatepass.store');
        Route::get('/gatepass/{gatepass}/edit', [GatepassController::class, 'edit'])->name('gatepass.edit');
        Route::put('/gatepass/{gatepass}', [GatepassController::class, 'update'])->name('gatepass.update');
        Route::delete('/gatepass/{gatepass}', [GatepassController::class, 'destroy'])->name('gatepass.destroy');
        Route::get('/gatepass/template', [GatepassController::class, 'template'])->name('gatepass.template');
        Route::post('/gatepass/import', [GatepassController::class, 'import'])->name('gatepass.import');
        Route::get('/gatepass/export', [GatepassController::class, 'export'])->name('gatepass.export');
        Route::get('/gatepass/export/excel', [GatepassController::class, 'exportExcel'])->name('gatepass.export.excel');
        Route::get('/gatepass/export/pdf', [GatepassController::class, 'exportPdf'])->name('gatepass.export.pdf');
    });

    // --- ARMADA ---
    Route::middleware('menu:armada')->group(function () {
        Route::resource('armada', ArmadaController::class)
            ->except(['create', 'edit']);
    });

    // --- JADWAL ARMADA (tampilan per nomor polisi) ---
    Route::middleware('menu:jadwal-armada')->group(function () {
        Route::get('jadwal-armada', [JadwalArmadaController::class, 'index'])->name('jadwal-armada.index');
    });

    // --- PENUGASAN HARIAN (kalender, override per tanggal) ---
    Route::middleware('menu:penugasan')->group(function () {
        Route::get('penugasan-harian', [PenugasanHarianController::class, 'index'])->name('penugasan-harian.index');
    });

    // --- CHECK-IN LOKASI ---
    Route::middleware('menu:checkin')->group(function () {
        Route::get('checkin', [CheckinController::class, 'index'])->name('checkin.index');
        Route::post('checkin', [CheckinController::class, 'store'])->name('checkin.store');
        Route::put('checkin/{checkin}', [CheckinController::class, 'update'])->name('checkin.update');
        Route::delete('checkin/{checkin}', [CheckinController::class, 'destroy'])->name('checkin.destroy');
        Route::post('checkin/pengecualian', [CheckinController::class, 'pengecualian'])->name('checkin.pengecualian');
        Route::delete('checkin/pengecualian/{pengecualian}', [CheckinController::class, 'hapusPengecualian'])->name('checkin.pengecualian.hapus');
    });

    // --- ARMADA RUSAK & PENGALIHAN ---
    Route::middleware('menu:kerusakan')->group(function () {
        Route::resource('kerusakan', KerusakanArmadaController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['kerusakan' => 'kerusakan']);
        Route::post('kerusakan/{kerusakan}/alihkan', [KerusakanArmadaController::class, 'alihkan'])->name('kerusakan.alihkan');
        Route::patch('kerusakan/{kerusakan}/selesai', [KerusakanArmadaController::class, 'selesai'])->name('kerusakan.selesai');
    });

    // --- TARIF (hanya tampilan, data dikelola di Kategori Object Retribusi) ---
    Route::middleware('menu:tarif')->group(function () {
        Route::get('tarif', [TarifController::class, 'index'])->name('tarif.index');
    });

    // --- INVOICE / RETRIBUSI ---
    Route::middleware('menu:invoice')->group(function () {
        Route::get('/invoice', [InvoiceController::class, 'index'])->name('invoice.index');
        Route::get('/invoice/{invoice}/print', [InvoiceController::class, 'print'])->name('invoice.print');
        Route::patch('/invoice/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('invoice.status');
    });

    // Invoice pungutan bisa dibuka dari menu Retribusi maupun Pungutan
    Route::middleware('menu:invoice,pungutan')->group(function () {
        Route::get('/invoice-pungutan/{invoiceObjectRetribusi}/print', [InvoiceController::class, 'printPungutan'])->name('invoice.pungutan.print');
        Route::patch('/invoice-pungutan/{invoiceObjectRetribusi}/status', [InvoiceController::class, 'updateStatusPungutan'])->name('invoice.pungutan.status');
    });

    // --- KATEGORI & OBJECT RETRIBUSI ---
    Route::middleware('menu:kategori-object-retribusi')->group(function () {
        Route::resource('kategori-object-retribusi', KategoriObjectRetribusiController::class);
    });
    Route::middleware('menu:object-retribusi')->group(function () {
        Route::resource('object-retribusi', ObjectRetribusiController::class);
    });

    // --- PUNGUTAN (KUNJUNGAN) ---
    Route::middleware('menu:pungutan')->group(function () {
        Route::get('pungutan', [KunjunganController::class, 'index'])->name('pungutan.index');
        Route::get('pungutan/create', [KunjunganController::class, 'create'])->name('pungutan.create');
        Route::post('pungutan', [KunjunganController::class, 'store'])->name('pungutan.store');
        Route::get('pungutan/{kunjungan}', [KunjunganController::class, 'show'])->name('pungutan.show');
        Route::delete('pungutan/{kunjungan}', [KunjunganController::class, 'destroy'])->name('pungutan.destroy');
    });

    // Laporan pungutan juga dilink dari halaman Retribusi (Invoice)
    Route::middleware('menu:pungutan,invoice')->group(function () {
        Route::get('pungutan-report', [KunjunganController::class, 'report'])->name('pungutan.report');
        Route::get('pungutan-report/export/excel', [KunjunganController::class, 'exportReportExcel'])->name('pungutan.report.export.excel');
        Route::get('pungutan-report/export/pdf', [KunjunganController::class, 'exportReportPdf'])->name('pungutan.report.export.pdf');
    });

    // --- LOKASI ANGKUT ---
    Route::middleware('menu:lokasi')->group(function () {
        Route::get('/lokasi/template', [LokasiAngkutController::class, 'template'])->name('lokasi.template');
        Route::post('/lokasi/import', [LokasiAngkutController::class, 'import'])->name('lokasi.import');
        Route::resource('lokasi', LokasiAngkutController::class);
    });

    // --- KEPEGAWAIAN ---
    Route::middleware('menu:jabatan')->group(function () {
        Route::resource('jabatan', JabatanController::class)->except(['show']);
    });
    Route::middleware('menu:pegawai')->group(function () {
        Route::get('/pegawai/template', [PegawaiController::class, 'template'])->name('pegawai.template');
        Route::post('/pegawai/import', [PegawaiController::class, 'import'])->name('pegawai.import');
        Route::resource('pegawai', PegawaiController::class)->except(['show', 'create', 'store']);
    });

    // --- BANK SAMPAH ---
    Route::middleware('menu:bank-sampah')->prefix('bank-sampah')->name('bank-sampah.')->group(function () {
        // Rekap timbangan
        Route::get('/', [BankSampahController::class, 'index'])->name('index');
        Route::get('/template', [BankSampahController::class, 'template'])->name('template');
        Route::post('/import', [BankSampahController::class, 'import'])->name('import');

        // Daftar induk BSU
        Route::get('/bsu', [BsuController::class, 'index'])->name('bsu.index');
        Route::get('/bsu/template', [BsuController::class, 'template'])->name('bsu.template');
        Route::post('/bsu/import', [BsuController::class, 'import'])->name('bsu.import');
        Route::get('/bsu/create', [BsuController::class, 'create'])->name('bsu.create');
        Route::post('/bsu', [BsuController::class, 'store'])->name('bsu.store');
        Route::get('/bsu/{bsu}/edit', [BsuController::class, 'edit'])->name('bsu.edit');
        Route::put('/bsu/{bsu}', [BsuController::class, 'update'])->name('bsu.update');
        Route::delete('/bsu/{bsu}', [BsuController::class, 'destroy'])->name('bsu.destroy');
    });

    // --- MASTER INDUSTRI ---
    Route::middleware('menu:industri')->group(function () {
        Route::get('industri/template', [IndustriController::class, 'template'])->name('industri.template');
        Route::post('industri/import', [IndustriController::class, 'import'])->name('industri.import');
        Route::get('industri/export/excel', [IndustriController::class, 'exportExcel'])->name('industri.export.excel');
        Route::get('industri/export/pdf', [IndustriController::class, 'exportPdf'])->name('industri.export.pdf');
        Route::resource('industri', IndustriController::class)
            ->except(['create', 'edit', 'show'])
            ->parameters(['industri' => 'industri']);

        // Kelola master sektor / jenis / dokumen
        Route::get('master-industri', [MasterIndustriController::class, 'index'])->name('master-industri.index');
        Route::post('master-industri/{tipe}', [MasterIndustriController::class, 'store'])
            ->whereIn('tipe', ['sektor', 'jenis', 'dokumen'])->name('master-industri.store');
        Route::put('master-industri/{tipe}/{id}', [MasterIndustriController::class, 'update'])
            ->whereIn('tipe', ['sektor', 'jenis', 'dokumen'])->whereNumber('id')->name('master-industri.update');
        Route::delete('master-industri/{tipe}/{id}', [MasterIndustriController::class, 'destroy'])
            ->whereIn('tipe', ['sektor', 'jenis', 'dokumen'])->whereNumber('id')->name('master-industri.destroy');
        Route::post('master-industri/{tipe}/{id}/gabung', [MasterIndustriController::class, 'gabung'])
            ->whereIn('tipe', ['sektor', 'jenis', 'dokumen'])->whereNumber('id')->name('master-industri.gabung');
    });

    // --- NERACA SAMPAH (Non B3 dan B3) ---
    // Hanya SATU grup. B3 didaftarkan lebih dulu, dan {laporan} dibatasi angka
    // agar kata seperti "b3" tidak pernah dianggap sebagai ID laporan.
    Route::middleware('menu:neraca-sampah')
        ->prefix('neraca-sampah')
        ->name('neraca-sampah.')
        ->where(['laporan' => '[0-9]+', 'industri' => '[0-9]+'])
        ->group(function () {

            // ===== LIMBAH B3 =====
            Route::prefix('b3')->name('b3.')->group(function () {
                // Master jenis limbah & pengelola ({tipe} = jenis | pengelola)
                Route::get('master', [Lb3MasterController::class, 'index'])->name('master.index');
                Route::post('master/{tipe}', [Lb3MasterController::class, 'store'])
                    ->whereIn('tipe', ['jenis', 'pengelola'])->name('master.store');
                Route::put('master/{tipe}/{id}', [Lb3MasterController::class, 'update'])
                    ->whereIn('tipe', ['jenis', 'pengelola'])->whereNumber('id')->name('master.update');
                Route::delete('master/{tipe}/{id}', [Lb3MasterController::class, 'destroy'])
                    ->whereIn('tipe', ['jenis', 'pengelola'])->whereNumber('id')->name('master.destroy');

                Route::get('template', [LimbahB3Controller::class, 'template'])->name('template');
                Route::get('industri/{industri}', [LimbahB3Controller::class, 'industri'])->name('industri');
                Route::get('/', [LimbahB3Controller::class, 'index'])->name('index');
                Route::post('/', [LimbahB3Controller::class, 'store'])->name('store');

                // Satu laporan
                Route::get('{laporan}', [LimbahB3Controller::class, 'show'])->name('show');
                Route::delete('{laporan}', [LimbahB3Controller::class, 'destroy'])->name('destroy');
                Route::patch('{laporan}/status', [LimbahB3Controller::class, 'status'])->name('status');
                Route::put('{laporan}/catatan', [LimbahB3Controller::class, 'catatan'])->name('catatan');
                Route::put('{laporan}/saldo', [LimbahB3Controller::class, 'saldo'])->name('saldo');
                Route::get('{laporan}/cetak', [LimbahB3Controller::class, 'cetak'])->name('cetak');
                Route::post('{laporan}/import', [LimbahB3Controller::class, 'import'])->name('import');

                Route::post('{laporan}/transaksi', [LimbahB3Controller::class, 'transaksiStore'])->name('transaksi.store');
                Route::put('{laporan}/transaksi/{transaksi}', [LimbahB3Controller::class, 'transaksiUpdate'])->name('transaksi.update');
                Route::delete('{laporan}/transaksi/{transaksi}', [LimbahB3Controller::class, 'transaksiDestroy'])->name('transaksi.destroy');

                Route::post('{laporan}/lampiran', [LimbahB3Controller::class, 'lampiranStore'])->name('lampiran.store');
                Route::get('{laporan}/lampiran/{lampiran}', [LimbahB3Controller::class, 'lampiranDownload'])->name('lampiran.download');
                Route::delete('{laporan}/lampiran/{lampiran}', [LimbahB3Controller::class, 'lampiranDestroy'])->name('lampiran.destroy');
            });

            // ===== NON B3 (sampah) =====
            Route::get('/', [NeracaSampahController::class, 'index'])->name('index');
            Route::post('/', [NeracaSampahController::class, 'store'])->name('store');
            Route::get('industri/{industri}', [NeracaSampahController::class, 'industri'])->name('industri');
            Route::get('{laporan}', [NeracaSampahController::class, 'show'])->name('show');
            Route::put('{laporan}', [NeracaSampahController::class, 'update'])->name('update');
            Route::delete('{laporan}', [NeracaSampahController::class, 'destroy'])->name('destroy');
            Route::get('{laporan}/template', [NeracaSampahController::class, 'template'])->name('template');

            // Input harian: satu bulan, satu area per layar
            Route::get('{laporan}/harian/{bulan}/{area}', [NeracaSampahController::class, 'harian'])->name('harian');
            Route::put('{laporan}/harian/{bulan}/{area}', [NeracaSampahController::class, 'simpanHarian'])->name('harian.simpan');

            // Cetak: jenis = neraca | bulanan | area
            Route::get('{laporan}/cetak/{jenis}', [NeracaSampahController::class, 'cetak'])->name('cetak');
            Route::post('{laporan}/import', [NeracaSampahController::class, 'import'])->name('import');
        });

});