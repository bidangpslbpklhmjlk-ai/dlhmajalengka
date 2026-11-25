@extends('Client.layouts.app')

@section('title')Pemeriksaan Kerangka Acuan AMDAL - Dinas Lingkungan Hidup@endsection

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
                <span class="divider">/</span>
                <a href="{{ route('pelayanan.index') }}">Pelayanan</a>
                <span class="divider">/</span>
                <span class="active">Pemeriksaan Kerangka Acuan AMDAL</span>
            </nav>
            <h1 class="page-title">Pemeriksaan Kerangka Acuan AMDAL</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Pemeriksaan Kerangka Acuan AMDAL</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                 Pemeriksaan Formulir Kerangka Acuan (KA) AMDAL adalah proses penilaian yang diajukan oleh penanggung jawab usaha atau kegiatan kepada instansi lingkungan hidup melalui layanan perizinan terpadu di <a href="https://dpmptsp.majalengkakab.go.id/">DPMPTSP</a> untuk mendapatkan kesepakatan atas ruang lingkup studi AMDAL. Layanan ini merupakan tahap awal yang wajib dipenuhi bagi rencana usaha atau kegiatan yang berdampak penting terhadap lingkungan hidup sebelum masuk ke tahap penyusunan dokumen ANDAL dan RKL-RPL.

                 Formulir Kerangka Acuan memuat hasil pelingkupan dampak penting hipotetik, batas wilayah studi, serta metode kajian lingkungan yang akan digunakan sebagai acuan penilaian kelayakan. Untuk memulai proses pengajuan persetujuan lingkungan terintegrasi ini, setiap pelaku usaha wajib memiliki akun OSS (<a href="https://oss.go.id/id">klik untuk registrasi OSS</a>) guna memperoleh Nomor Induk Berusaha (NIB) dan akses layanan perizinan berbasis risiko. klik disini untuk mendaftar</a>
                </p>

                <h2>Persyaratan Berdasarkan Form Kelengkapan Administrasi yang termuat dalam Sistem Amdalnet : </h2>
                    <ol class="custom-numbered-list">
                       <li><p>PKKPR/PKKPRL/Analisis Status Fungsi Kawasan Hutan atau IPPKH (Izin Pinjam Pakaian Kawasan Hutan).</p></li>
                       <li><p>Justifikasi/ Bukti Kesesuaian Lokasi rencana Usaha dan/atau kegiatan dengan PIPPIB.</p></li>
                       <li><p>Justifikasi/bukti kesesuaian lokasi rencana usaha dan/atau kegiatan dengan kawasan lindung.</p></li>
                       <li><p>Justifikasi/bukti persetujuan awal rencana usaha dan/atau kegiatan.</p></li>
                       <li><p>Bukti tanda register LPJP/ surat pembentukan Tim Penyusunan Amdal dari pihak pemrakarsa.</p></li>
                       <li><p>Bukti tanda sertifikasi kompetensi penyusunan KA (minimal 1 orang, KTPA dan 2 orang ATPA).</p></li>
                       <li><p>
                            <p> Peta Tapak Proyek (SHP)</p>    
                            <p>Peta Tapak Proyek (PDF)</p>    
                            <p>Peta Batas Sosial (SHP)</p>    
                            <p>Peta Batas Sosial (PDF)</p>    
                            <p>Peta Batas Ekologi (SHP)</p>    
                            <p>Peta Batas Ekologis (PDF)</p>    
                            <p>Peta Batas Wilayah Studi (SHP)</p>    
                            <p>Peta Batas Wilayah Studi (PDF)</p>    
                            <p>Webgis</p>    
                    </p></li>
                       <li><p>Bukti Pengumuman di Media Massa dan Konsultasi Publik yang telah dilakukan beserta penugasan wakil masyarakat yang akan dilibatkan dalam rapat komisi.</p></li>
                       <li><p> CV. Penyusun Amdal.</p></li>
                       <li><p>Sistematika Penyusunan Formulir Sesuai dengan PP 22/2021.</p></li>
                       <li><p>Lampiran lainnya.</p></li>
                       <li><p> Hasil penapisan OSS rencana Usaha dan/atau kegiatan di OSS.</p></li>
                       <li><p>Dokumen SPPL dari OSS.</p></li>
                       <li><p>Dokumen NIB dari OSS.</p></li>
                       <li><p>Surat pernyataan pemrakarsa bahwa Persetujuan Lingkungan yang diajukan masih dalam tahap perencanaan.</p></li>
                       <li><p>Surat permohonan pemeriksaan dokumen.</p></li>
                    </ol> 
         
                    <h2>Mekanisme dan prosedur proses Amdal berdasarkan Peraturan Pemerintah Nomor 28 Tahun 2025 : </h2>
                    <ol class="custom-numbered-list">
                        <li><p>Submit Permohonan di system Amdalnet.</p></li>
                        <li><p>Hasil Penapisan.</p></li>
                        <li><p>Unggah Surat Pernyataan Tempat (SPT) Masyarakat.</p></li>
                        <li><p>Pemeriksaan Administrasi Kerangka Acuan (KA).</p></li>
                        <li><p>Rapat Kerangka Acuan (KA) Andal.</p></li>
                    </ol>
                
                </div>

                 <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.ka-andal.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            </div>
        </section>
@endsection
