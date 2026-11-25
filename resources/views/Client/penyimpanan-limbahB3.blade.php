@extends('Client.layouts.app')

@section('title')Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3. - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3.</span>
            </nav>
            <h1 class="page-title">Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3.</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3.</h2>
            </div>
            
            <div class="card-body-content">
                    <p>
                        Penerbitan Rekomendasi Teknis Penyimpanan Limbah B3 adalah layanan penilaian atas rincian teknis tempat penyimpanan limbah bahan berbahaya dan beracun (B3) milik penanggung jawab usaha dan/atau kegiatan. Apabila rancangan tempat penyimpanan dinyatakan memenuhi ketentuan teknis, Dinas Lingkungan Hidup menerbitkan surat rekomendasi rincian teknis.
                    </p>

                    <p>
                        Rincian teknis tersebut kemudian diintegrasikan ke dalam Persetujuan Lingkungan usaha Anda. Oleh karena itu, sebelum mengajukan permohonan, pastikan Anda telah memiliki Nomor Induk Berusaha (NIB) dan mengetahui jenis dokumen lingkungan kegiatan Anda.
                        <a href="oss.go.id/id">Klik di sini untuk mendaftar atau masuk ke OSS.</a>
                    </p>

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat permohonan rekomendasi penyimpanan limbah B3 dilengkapi dengan dokumen kajian teknis atau standar rincian teknis.</p></li>
                        <li><p>Kontak person penyusun dokumen.</p></li>
                        <li><p>Uji administrasi dan Subtansi dokumen lingkungan hidup dan cek lapangan.</p></li>
                        <li><p>Data Hasil Cek Lapangan.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                       <li><p> Mengajukan surat permohonan rekomendasi rincian teknis dilengkapi dengan dokumen kajian teknis atau standar teknis. Mengajukan surat permohonan rekomendasi rincian teknis dilengkapi dengan dokumen kajian teknis atau standar teknis.</p></li>
                       <li><p>Memeriksa berkas permohonan.</p></li>
                       <li><p>Menerima berkas permohonan selanjutnya memverifikasi berkas permohonan.</p></li>
                       <li><p>Memerintahkan tim teknis untuk melakukan pemeriksaan substansi.</p></li>
                       <li><p>Tim teknis melaksanakan penilaian substansi dan menuangkan hasil pemeriksaan ke dalam BA penilaian substansi.</p></li>
                       <li><p>Merumuskan rancangan Rincian Teknis dan menyampaikan ke kepala Dinas Lingkungan Hidup.</p></li>
                       <li><p>Memeriksa rumusan Rician Teknis.</p></li>
                       <li><p> Penerbitan Rekomendasi Rincian teknis oleh kepala Dinas Lingkungan Hidup.</p></li>
                    </ol>

            </div>
               <!-- <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.emisi.form') }}">BUAT PERMOHONAN</a></button>
                </div> -->
            
        </div>
    </section>
@endsection
