@extends('Client.layouts.app')

@section('title')Survey Kepuasan Masyarakat (SKM) - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Survey Kepuasan Masyarakat (SKM)</span>
            </nav>
            <h1 class="page-title">Survey Kepuasan Masyarakat (SKM)</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Survey Kepuasan Masyarakat (SKM) Dinas Lingkungan Hidup <br> Kabupaten Majalengka</h2>
            </div>
            
            <<div class="image-preview-wrapper">
                <img src="{{ asset('assets/img/skm.jpg') }}" alt="QR Survey Kepuasan Masyarakat" class="preview-img">
            </div>
           <div class="button">
                    <button  class="button-daftar" ><a href="https://simonevyanlik.majalengkakab.go.id/penilaian/eyJpdiI6ImRpc3VHdWZiQjhoSW4ydlI0aUs3NVE9PSIsInZhbHVlIjoiZ3JsMExxR2FyRzRKeEJydWdDWFBvZz09IiwibWFjIjoiZDY4M2QyMGUyNzYwMjg3MjliMDFmYTE1ZWY4ZDJmMTY3YTY1NTM0ODM1ZDU0MjBiZGJlYWNlMDFjZTM5OGMzNCIsInRhZyI6IiJ9">TEKAN UNTUK MENGISI SKM</a></button>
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
