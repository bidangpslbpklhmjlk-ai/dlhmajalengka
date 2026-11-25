@extends('Client.layouts.app')

@section('title')Permohonan Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku Mutu Air Limbah. - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Permohonan EPersetujuan Teknis Pembuangan Emisi</span>
            </nav>
            <h1 class="page-title">Permohonan Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku Mutu Air Limbah.</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku Mutu Air Limbah.</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Surat Kelayakan Operasional (SLO) Pemenuhan Baku Mutu Air Limbah adalah dokumen legalitas resmi yang diterbitkan oleh instansi yang berwenang (seperti Dinas Lingkungan Hidup) untuk menyatakan bahwa suatu kegiatan atau usaha telah memenuhi standar teknis pengelolaan air limbah dan layak untuk mengoperasikan instalasi pengolahan air limbah (IPAL) tersebut.

                    Dokumen ini merupakan bagian dari perizinan berusaha berbasis risiko di bidang lingkungan hidup yang wajib dimiliki oleh pelaku usaha yang kegiatan operasionalnya menghasilkan air limbah, guna memastikan buangan air limbah ke media lingkungan telah memenuhi baku mutu yang ditetapkan demi mencegah pencemaran lingkungan.
                </p>

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat permohonan penerbitan Surat Kelayakan Operasional IPAL.</p></li>
                        <li><p>Kontak person penyusun dokumen.</p></li>
                        <li><p>Legalitas Badan Usaha.</p></li>
                        <li><p>Perizinan berusaha (NIB).</p></li>
                        <li><p>Persetujuan lingkungan.(Belum memiliki Persetujuan Lingkungan? Silakan registrasi/proses melalui Amdalnet. <a href="https://amdalnet.kemenlh.go.id/#/">Klik untuk registrasi)</a></p></li>
                        <li><p>Hasil uji kualitas air limbah minimal dua kali uji lab sebelum penerbitan SLO IPAL (lab terakreditasi).</p></li>
                        <li><p> SOP pengelolaan air limbah.</p></li>
                        <li><p> Sertifikat registrasi laboratorium lingkungan.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Pengajuan Permohonan.</p></li>
                        <li><p>Verifikasi Administrasi.
                        </p></li>
                        <li><p>Verifikasi Lapangan (Teknis).</p></li>
                        <li><p>Tindak Lanjut Hasil Verifikasi.</p></li>
                        <li><p>Perbaikan (jika perlu).</p></li>
                        <li><p> Penerbitan SLO.</p></li>
                    </ol>

            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.slo-mutu-air.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
