@extends('Client.layouts.app')

@section('title')Permohonan Penebangan Pohon@endsection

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
                   Permohonan penebangan pohon adalah proses pengajuan izin tertulis atau laporan yang disampaikan oleh warga, instansi, atau organisasi kepada pemerintah daerah (biasanya melalui Dinas Lingkungan Hidup) untuk mendapatkan persetujuan melakukan pemotongan atau pemangkasan pohon yang berada di area publik, fasilitas sosial, atau ruang terbuka hijau.
                </p>
                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>FC KTP.</p></li>
                        <li><p> Surat Permohonan Pemangkasan/Penebangan Pohon.</p></li>
                        <li><p>Jenis dan Jumlah pohon.</p></li>
                        <li><p>Alasan penebangan dan pemangkasan.</p></li>
                        <li><p>Melampirkan foto kondisi pohon.</p></li>
                        <li><p>Denah/Lokasi pohon.</p></li>
                        <li><p>Mencantumkan nomor HP. </p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Pemeriksaan kelengkapan berkas.</p></li>
                        <li><p>Surat Permohonan di registrasi.</p></li>
                        <li><p>Menyurvei ke lapangan.</p></li>
                        <li><p>Penerbitan Rekomendasi.<p></li>
                    </ol>
                    
            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.penebangan.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
