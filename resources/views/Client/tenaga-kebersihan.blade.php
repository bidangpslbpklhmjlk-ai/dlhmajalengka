@extends('Client.layouts.app')

@section('title')Permohonan Permintaan Dukungan Tenaga Kebersihan- Dinas Lingkungan Hidup@endsection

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
                <span class="active">Permohonan Permintaan Dukungan Tenaga Kebersihan</span>
            </nav>
            <h1 class="page-title">Permohonan Permintaan Dukungan Tenaga Kebersihan</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan Permintaan Dukungan Tenaga Kebersihan</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                   Dukungan tenaga kerja adalah proses penyediaan, penambahan atau penugasan sumber daya manusia (SDM) untuk menyokong operasional teknik lapangan khusunya pada .
                </p> 

                <h2>Persyaratan</h2>
                    <p>Surat permohonan dari penerima jasa kebersihan kepada Dinas Lingkungan Hidup.</p>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Pihak pemohon mengajukan surat permohonan bantuan petugas kebersihan kepada Kepala Dinas Lingkunngan Hidup yang disertai rincian lokasi, luas area dan tujuan kegiatan.</p></li>
                        <li><p>Kepala Dinas Lingkungan Hidup mendisposisikan kepada Kepala Bidang Pengelolaan Sampah, Limbah B3 dan Peningkatan Kapasitas Lingkungan Hidup.</p></li>
                        <li><p> Kepala Bidang Pengelolaan Sampah, Limbah B3 dan Peningkatan Kapasitas Lingkungan Hidup memberikan surat tugas kepada petugas kebersihan yang ditugaskan.</p></li>
                    </ol>
            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.tenaga-kebersihan.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
