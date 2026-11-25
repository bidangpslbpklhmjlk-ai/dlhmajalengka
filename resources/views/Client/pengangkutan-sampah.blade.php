@extends('Client.layouts.app')

@section('title')Permohonan Pengangkutan Sampah - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Permohonan PengangkutanSampah</span>
            </nav>
            <h1 class="page-title">Permohonan PengangkutanSampah</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan PengangkutanSampah</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Pengangkutan Sampah DLH (Dinas Lingkungan Hidup) merupakan salah satu pelayanan yang resmi dalam pengelolaan dan pengangkutan sampah dari sumber/titik penampungan sementara (TPS) menuju Tempat Pemrosesan Akhir (TPA) yang dikelola oleh Dinas Lingkungan Hidup kabupaten/kota.
                </p> 

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Penerima layanan memiliki MOU dengan Dinas Lingkungan Hidup terkait dengan Pelayanan Pengangkutan Sampah.</p></li>
                        <li><p>Pelayanan pengangkutan sampah dilaksanakan sesuai aturan yang disepakati.Identitas pemohon atau instansi.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Pemohon mengajukan Surat Permohonan ke Dinas Lingkungan Hidup.</p></li>
                        <li><p>Memeriksa dan memahami isi surat dari Pemohon.</p></li>
                        <li><p>Mencatat dan meregistrasi surat pemohon di Bidang PSLB3PKLH.</p></li>
                        <li><p>Melakukan koordinasi dengan pemohon dan membuat saran Staf dan berkoordinasi dengan Petugas Retribusi.</p></li>
                        <li><p>Mengatur pengangkutan sampah oleh Armada Sampah menggunakan Dump Truck (Manual) atau Arm Roll Countainer yang di letakan di tempat yang tepat.</p></li>
                        <li><p>Sampah sudah terangkut oleh Armada Sampah DLH.</p></li>
                    </ol>
                    
            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.pengangkutan-sampah.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
