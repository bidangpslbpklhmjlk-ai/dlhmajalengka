@extends('Client.layouts.app')

@section('title')Surat Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan Lingkungan Hidup - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/visi-misi.css') }}">
@endpush

@section('content')
    <!-- BANNER SUB-MENU (BACKGROUND GAMBAR HANYA DI BANNER) -->
   <section class="page-banner" >
        <div class="banner-content">
            <!-- Path / Breadcrumb (Diperbarui: Beranda / Profil / Sejarah) -->
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a hhref="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <span class="divider">/</span>
                <a href="{{ route('pelayanan.index') }}">Pelayanan</a>
                <span class="divider">/</span>
                <span class="active">Surat Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan Lingkungan Hidup</span>
            </nav>
            <h1 class="page-title">Surat Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan Lingkungan Hidup</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Surat Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan Lingkungan Hidup</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Surat Pernyataan Kesanggupan Pengelolaan dan Pemantauan Lingkungan Hidup, biasa disingkat SPPL, adalah dokumen lingkungan hidup di Indonesia. Isinya pernyataan dari pemilik usaha atau kegiatan bahwa mereka sanggup mengelola dan memantau dampak lingkungan yang timbul dari usahanya. SPPL ditujukan untuk usaha atau kegiatan berisiko rendah terhadap lingkungan, yang tidak wajib memiliki AMDAL (Analisis Mengenai Dampak Lingkungan) maupun UKL-UPL (Upaya Pengelolaan Lingkungan dan Upaya Pemantauan Lingkungan). Contohnya warung makan, toko, bengkel kecil, usaha rumahan, atau kantor kecil. Usaha dengan dampak. Pengurusannya mudah dan tidak dipungut biaya. Pelaku usaha cukup mendaftar di OSS, <a href="https://oss.go.id/id">Klik disini untuk mendaftar</a>.
                </p>
                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat Permohonan SPPL.</p></li>
                        <li><p>Photo Copy KTP Pemohon.</p></li>
                        <li><p>Form Pendaftaran SPPL.</p></li>
                        <li><p>Form Quesioner Pengisian SPPL.</p></li>
                        <li><p>Nomor Induk Berusaha (NIB).</p></li>
                        <li><p>SPPL dari OSS.</p></li>
                        <li><p>Surat Pernyataan Usaha Mikro Atau Usaha Kecil Terkait Tata Ruang dari OSS.</p></li>
                        <li><p>Denah Lokasi/ Siteplan Kegiatan/Usaha yang sudah ditandatangani oleh Dinas terkait.</p></li>
                        <li><p>Photo Copy Surat Bukti Kepemilikan Lahan / Sertifikat / Akta Tanah/ Pertek BPN.</p></li>
                        <li><p>Perjanjian Sewa Lahan Jika tanah adalah tanah sewa.</p></li>
                        <li><p>Foto Bangunan usaha dan/atau kegiatan.</p></li>
                        <li><p>Photo Copy IMB lama/ PBG / Permohonan PBG.</p></li>
                        <li><p>Photo Copy KRK/ Permohonan KRK.</p></li>
                        <li><p>Surat Pernyataan Para Tetangga.</p></li>
                        <li><p>Akta Pendirian bagi yang berbadan Hukum.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p> Mengajukan permohonan manual ke Dinas Lingkungan Hidup.</p></li>
                        <li><p>Pemohon mengisi formulir SPPL dan Form Quasioner Lingkungan dan menyerahkan kepada petugas.</p></li>
                        <li><p>Memverifikasi kegiatan.</p></li>
                        <li><p>Menandatangani SPPL oleh Kepala Dinas.</p></li>
                        <li><p>Meregistrasi SPPL.</p></li>
                        <li><p>Menyerahkan SPPL yang sudah di register.</p></li>
                        <li><p>Mengarsipkan SPPL.</p></li>
                    </ol>
            
        </div>
    </section>
@endsection
