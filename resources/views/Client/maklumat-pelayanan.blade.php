@extends('Client.layouts.app')

@section('title')Maklumat Pelayanan - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bagan.css') }}">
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
                <span class="active">Maklumat Pelayanan</span>
            </nav>
            <h1 class="page-title">Maklumat Pelayanan</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Maklumat Pelayanan Dinas Lingkungan Hidup <br> Kabupaten Majalengka</h2>
            </div>
            
            <<div class="image-preview-wrapper">
                <img src="{{ asset('assets/img/maklumat-pelayanan.jpeg') }}" alt="Bagan Struktural DLH" class="preview-img">
            </div>
        
        <!-- Tombol Lihat Gambar 
            <div class="image-action-wrapper">
                 <a href="{{ asset('assets/img/cigasong.jpg') }}" target="_blank" class="btn-view-img">
                <i class="fa-solid fa-eye"></i> Lihat Gambar
                </a>
            </div>-->
         </div>
        </div>
    </section>
@endsection
