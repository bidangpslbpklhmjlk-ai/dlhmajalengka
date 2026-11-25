@extends('Client.layouts.app')

@section('title')Pendampingan Pembangunan dan Pengelolaan TPS 3R - Dinas Lingkungan Hidup@endsection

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
                <a href="{{ route('pelayanan.index') }}">Pelayanan</a>
                <span class="divider">/</span>
                <span class="active">Pendampingan Pembangunan dan Pengelolaan TPS 3R</span>
            </nav>
            <h1 class="page-title">Pendampingan Pembangunan dan Pengelolaan TPS 3R</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Pendampingan Pembangunan dan Pengelolaan TPS 3R</h2>
            </div>
        

            <div class="card-body-content">
                <h2>Persyaratan</h2>
                    <ol>
                        <li><p>Surat Permohonan</p></li>
                        <li><p>Foto KTP</p></li>
                    </ol>

                <h2>Ruang Lingkup</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Pendampingan perencanaan TPS 3R.</p></li>
                        <li><p>Pendampingan pembangunan fisik TPS 3R.</p></li>
                        <li><p>Pendampingan operasional dan pengelolaan TPS 3R.</p>
                    </ol>
                
                <h2>Definisi</h2>
                    <ol class="custom-numbered-list">
                        <li><p>TPS 3R: Tempat pengolahan sampah berbasis Reduce, Reuse, Recycle di tingkat masyarakat.</p></li>
                        <li><p>Pendampingan: Kegiatan fasilitasi, pembinaan, dan penguatan kapasitas pengelola TPS 3R.</p></li>
                        <li><p>Pengelola: Kelompok masyarakat/UPTD/BUMDes yang bertanggung jawab atas operasional TPS 3R.</p></li>
                    </ol>
               
                <h2>Prosedur Pelaksanaan</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Tahap Persiapan.</p></li>
                        <li><p>Pendampingan Perencanaan.</p></li>
                        <li><p>Pendampingan Pembangunan.</p></li>
                        <li><p>Penyimpanan dan Penjualan.</p></li>
                        <li><p>Pendampingan Operasional.</p></li>
                        <li><p>Monitoring dan Evaluasi.</p></li>
                    </ol>
                              
           </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.pendampingan-tps3r.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
