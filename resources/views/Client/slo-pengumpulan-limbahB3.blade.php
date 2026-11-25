@extends('Client.layouts.app')

@section('title')Penerbitan Surat Kelayakan Operasional Pengumpulan/Penggunaan Limbah B3 - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Penerbitan Surat Kelayakan Operasional Pengumpulan/Penggunaan Limbah B3</span>
            </nav>
            <h1 class="page-title">Penerbitan Surat Kelayakan Operasional Pengumpulan/Penggunaan Limbah B3</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Penerbitan Surat Kelayakan Operasional Pengumpulan/Penggunaan Limbah B3</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Penerbitan Surat Kelayakan Operasional (SLO) Pengumpulan/Penggunaan Limbah B3 adalah layanan Dinas Lingkungan Hidup untuk menyatakan bahwa fasilitas pengumpulan atau pemanfaatan limbah bahan berbahaya dan beracun (B3) milik suatu usaha telah diperiksa dan memenuhi persyaratan untuk beroperasi.

                    SLO diterbitkan setelah pemohon memiliki Persetujuan Teknis, fasilitas selesai dibangun, dan hasil verifikasi menunjukkan fasilitas sesuai dengan Persetujuan Teknis tersebut. Pengelola limbah B3 yang mengambil limbah dari pihak lain tidak diperkenankan beroperasi sebelum SLO diterbitkan. Siapkan NIB dan Persetujuan Lingkungan terlebih dahulu. Nomor Induk Berusaha (NIB) diurus melalui sistem OSS. Persetujuan Lingkungan (UKL-UPL atau AMDAL) menjadi syarat permohonan ini. Jika belum punya segera daftar di oss <a href="oss.id/id">klik disini untuk mendaftar</a>
                </p>

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                       <li><p>Surat permohonan rekomendasi penyimpanan limbah B3 dilengkapi dengan dokumen kajian teknis atau standar rincian teknis</p></li>
                       <li><p>Kontak person penyusun dokumen.</p></li>
                       <li><p>Nomor Induk Berusaha (NIB).</p></li>
                       <li><p>Persetujuan Lingkungan.</p></li>
                       <li><p>Persetujuan Teknis Pengelolaan Limbah B3.</p></li>
                       <li><p>Dokumen rancang bangun fasilitas.</p></li>
                       <li><p>SOP operasional pengelolaan limbah B3.</p></li>
                       <li><p>Bukti uji coba operasional fasilitas.</p></li>
                       <li><p>Hasil pengujian (jika relevan).</p></li>
                       <li><p>Dokumen manifest limbah B3.</p></li>
                       <li><p>Sertifikat kompetensi petugas (jika ada).</p></li>
                       <li><p>Uji administrasi dan Subtansi dokumen lingkungan hidup dan cek lapangan.</p></li>
                       <li><p>Data Hasil Cek Lapangan.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Pengajuan Permohonan.</p></li>
                        <li><p>Verifikasi Administrasi.</p></li>
                        <li><p>Verifikasi Teknis (Lapangan).</p></li>
                        <li><p>Evaluasi Hasil Verifikasi.</p></li>
                        <li><p>Penerbitan SLO.</p></li>
                    </ol>

            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.slo-limbah-b3.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
