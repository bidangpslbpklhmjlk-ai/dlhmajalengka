@extends('Client.layouts.app')

@section('title')Pengelolaan Sampah dan Bank Sampah - Dinas Lingkungan Hidup@endsection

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
                <a href="#">Pelayanan</a>
                <span class="divider">/</span>
                <span class="active">Pengelolaan Sampah dan Bank Sampah</span>
            </nav>
            <h1 class="page-title">Pengelolaan Sampah dan Bank Sampah</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Pengelolaan Sampah dan Bank Sampah</h2>
            </div>
            
            <div class="card-body-content">
                <p>Pengelolaan sampah adalah rangkaian kegiatan mulai dari pengurangan dan penanganan sampah berbasis prinsip 3R (Reduce, Reuse, Recycle) serta ekonomi sirkular, sedangkan bank sampah adalah fasilitas pengelolaan sampah terpilah bernilai ekonomis yang dikelola masyarakat, badan usaha, atau pemerintah dengan sistem mirip tabungan.</p>
                <h2>Persyaratan</h2>
                    <ol>
                        <li><p>Surat Permohonan</p></li>
                        <li><p>Foto KTP</p></li>
                    </ol>

                <h2>Ruang Lingkup</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Pemilahan sampah dari sumber.</p></li>
                        <li><p>Pengumpulan dan penimbangan.</p></li>
                        <li><p>Pengolahan sampah (organik dan anorganik).</p></li>
                        <li><p>Penyimpanan dan penjualan hasil.</p></li>
                        <li><p>Pencatatan dan pelaporan.</p></li>
                    </ol>
                
                <h2>Definisi</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Bank Sampah: Sistem pengelolaan sampah dengan mekanisme tabungan berbasis masyarakat.</p></li>
                        <li><p>TPS 3R: Tempat pengolahan sampah dengan prinsip Reduce, Reuse, Recycle.</p></li>
                        <li><p>Nasabah: Masyarakat yang menyetorkan sampah ke Bank Sampah.</p></li>
                        <li><p> Pengelola: Petugas/KSM yang mengoperasikan kegiatan.</p></li>
                    </ol>
               
                <h2>Prosedur Pelaksanaan</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Pemilahan Sampah dari Sumber.</p></li>
                        <li><p>Pengumpulan dan Penimbangan (Bank Sampah).</p></li>
                        <li><p>Pengolahan Sampah di TPS 3R.</p></li>
                        <li><p>Penyimpanan dan Penjualan.</p></li>
                        <li><p>Pencatatan dan Pelaporan.</p></li>
                        <li><p>Kesehatan dan Keselamatan Kerja (K3).</p></li>
                    </ol>
                              
            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.pengelolaan-bank-sampah.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
