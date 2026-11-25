@extends('Client.layouts.app')

@section('title')Tugas Pokok - Dinas Lingkungan Hidup@endsection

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
                <a href="#">Profil</a>
                <span class="divider">/</span>
                <span class="active">Tugas Pokok dan Fungsi </span>
            </nav>
            <h1 class="page-title">Tugas Pokok dan Fungsi</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Tugas Poko dan Fungsi  Dinas Lingkungan Hidup<br> Kabupaten Majalengka</h2>
            </div>
            
            <div class="card-body-content">
                <h2> Tugas Pokok </h2>
                <p>
                   Sejalan dengan visi dan misi Bupati dan Wakil Bupati Majalengka Tahun 2025–2029, Dinas Lingkungan Hidup mengambil peran strategis dalam pencapaian visi ke-5, yaitu "Meningkatkan Kualitas, Produktivitas, dan Kelestarian Lingkungan Hidup," yang menjadi landasan utama perencanaan serta pelaksanaan program untuk menjaga keseimbangan antara pembangunan daerah dan kelestarian lingkungan. Sebagai unsur pelaksana urusan pemerintahan daerah di bidang lingkungan hidup yang dipimpin oleh Kepala Dinas dan bertanggung jawab kepada Bupati melalui Sekretaris Daerah, Dinas Lingkungan Hidup mempunyai tugas pokok membantu Bupati melaksanakan urusan pemerintahan bidang lingkungan hidup yang menjadi kewenangan Daerah beserta Tugas Pembantuan yang diberikan.
                </p>
                <h2> Fungsi </h2>
                <p>
                    Dalam melaksanakan tugas sebagaimana disebutkan di atas, Dinas Lingkungan Hidup Kabupaten Majalengka meyelenggaraan fungsi:
                </p>
                 <ol class="custom-numbered-list">
                    <li><p> Perumusan kebijakan di bidang lingkungan hidup.</p></li>
                    <li><p>Pelaksanaan kebijakan di bidang lingkungan hidup.</p></li>
                    <li><p>Pelaksanaan evaluasi dan pelaporan di bidang lingkungan hidup.</p></li>
                    <li><p>Pelaksanaan administrasi dinas di bidang lingkungan hidup.</p></li>
                    <li><p>Pelaksanaan fungsi lainnya yang diberikan oleh bupati sesuai dengan tugas dan fungsinya.</p></li>
                </ol>
                
            </div>

        </div>
    </section>
@endsection
