@extends('Client.layouts.app')

@section('title')Permohonan Edukasi dan Penyuluhan Lingkungan Hidup - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Permohonan Edukasi dan Penyuluhan Lingkungan Hidup</span>
            </nav>
            <h1 class="page-title">Permohonan Edukasi dan Penyuluhan Lingkungan Hidup</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan Edukasi dan Penyuluhan Lingkungan Hidup</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Dalam lingkup lingkungan hidup, edukasi lingkungan adalah proses pembelajaran berkelanjutan untuk membangun kesadaran, wawasan, serta nilai-nilai kepedulian masyarakat terhadap kelestarian ekosistem secara menyeluruh, sedangkan penyuluhan lingkungan adalah kegiatan pemberian bimbingan dan informasi praktis kepada kelompok masyarakat tertentu (seperti warga desa, pengelola sampah, atau sekolah) guna mendorong tindakan nyata dan solusi teknis atas masalah lingkungan di wilayahnya. Singkatnya, edukasi lingkungan membentuk fondasi kesadaran dan pola pikir ramah lingkungan jangka panjang, sementara penyuluhan lingkungan berfokus pada penerapan aksi nyata—seperti pemilahan sampah, pembuatan kompos, atau penghijauan—secara langsung di lapangan.
                </p>
                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat permohonan penyuluhan.</p></li>
                        <li><p>Identitas pemohon atau instansi.</p></li>
                        <li><p>Tujuan dan tema penyuluhan.</p></li>
                        <li><p>Lokasi kegiatan.</p></li>
                        <li><p>Jumlah peserta.</p></li>
                        <li><p>Usulan waktu pelaksanaan </p></li>
                        <li><p>Narahubung yang dapat dihubungi.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Masyarakat, sekolah, instansi, atau organisasi mengajukan permohonan penyuluhan secara tertulis.</p></li>
                        <li><p>Petugas menerima dan mencatat permohonan serta memeriksa kelengkapan persyaratan.</p></li>
                        <li><p>Petugas memverifikasi kelengkapan administrasi dan kesesuaian materi, sasaran, lokasi, serta jadwal kegiatan.</p></li>
                        <li><p>Petugas Menentukan jadwal, lokasi, narasumber, dan metode penyuluhan.</p></li>
                        <li><p>Penyuluh menyiapkan materi, media penyuluhan, dan sarana pendukung.</p></li>
                        <li><p>Melaksanakan penyuluhan melalui ceramah, diskusi, demonstrasi, simulasi, atau praktik lapangan.</p></li>
                        <li><p>Mengumpulkan umpan balik peserta dan mengevaluasi efektivitas penyuluhan.</p></li>
                        <li><p>Menyusun laporan pelaksanaan dan mendokumentasikan hasil kegiatan.</p></li>
                    </ol>
                    
            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.penyuluhan.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
