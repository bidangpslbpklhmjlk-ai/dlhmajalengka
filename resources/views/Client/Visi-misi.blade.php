@extends('Client.layouts.app')

@section('title')Visi & Misi - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Visi dan Misi</span>
            </nav>
            <h1 class="page-title">Visi dan Misi</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Visi dan Misi Dinas Lingkungan Hidup <br> Kabupaten Majalengka</h2>
            </div>
            
            <div class="card-body-content">
                <h2>VISI</h2>
                 <ol class="custom-numbered-list">
                    <li><p>lorem ipsum</p></li>
                </ol>
                <h2>MISI</h2>
                 <ol class="custom-numbered-list">
                    <li><p>lorem ipsum</p></li>
                </ol>
            </div>
        </div>
    </section>
@endsection
