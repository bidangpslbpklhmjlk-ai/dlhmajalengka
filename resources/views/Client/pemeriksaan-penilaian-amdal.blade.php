@extends('Client.layouts.app')

@section('title')Pemeriksaan Penilaian Analisis Mengenai Dampak Lingkungan (AMDAL) melalui system Amdalnet. - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Pemeriksaan Penilaian Analisis Mengenai Dampak Lingkungan (AMDAL) melalui system Amdalnet.</span>
            </nav>
            <h1 class="page-title">Pemeriksaan Penilaian Analisis Mengenai Dampak Lingkungan (AMDAL) melalui system Amdalnet.</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Pemeriksaan Penilaian Analisis Mengenai Dampak Lingkungan (AMDAL) melalui system Amdalnet.</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Pemeriksaan dan Penilaian AMDAL melalui Amdalnet adalah layanan online pemerintah untuk memeriksa dan menilai dokumen AMDAL, yaitu kajian dampak lingkungan dari usaha atau kegiatan berskala besar seperti pabrik, pertambangan, atau pembangunan bendungan. Pemilik usaha mendaftarkan kegiatannya di OSS ( <a href="https://oss.go.id/id">Klik disini untuk mendaftar</a>.), lalu menyusun dan mengunggah dokumen AMDAL melalui Amdalnet untuk diperiksa dan dinilai oleh instansi lingkungan hidup beserta tim penilai. Jika dinyatakan layak, hasilnya menjadi dasar persetujuan lingkungan dan izin usaha. Layanan ini bertujuan memastikan dampak usaha terhadap udara, air, tanah, dan kenyamanan warga sudah dikaji dan ditangani sebelum usaha berjalan, dengan proses yang lebih cepat, transparan, dan dapat dipantau secara online, sementara masyarakat sekitar tetap berhak mengetahui rencana usaha dan memberikan masukan.
                </p>

                <h2>Persyaratan Berdasarkan Form Kelengkapan Administrasi yang termuat dalam Sistem Amdalnet :</h2>
                    <ol class="custom-numbered-list">
                        <li><p>PKKPR/PKKPRL/Analisis Status Fungsi Kawasan Hutan atau IPPKH (Izin Pinjam Pakaian Kawasan Hutan).</p></li>
                        <li><p>Justifikasi/ Bukti Kesesuaian Lokasi rencana Usaha dan/atau kegiatan dengan PIPPIB.</p></li>
                        <li><p>Justifikasi/bukti kesesuaian lokasi rencana usaha dan/atau kegiatan dengan kawasan lindung.</p></li>
                        <li><p>Justifikasi/bukti persetujuan awal rencana usaha dan/atau kegiatan.</p></li>
                        <li><p>Bukti tanda register LPJP/ surat pembentukan Tim Penyusunan Amdal dari pihak pemrakarsa.</p></li>
                        <li><p> Bukti tanda sertifikasi kompetensi penyusunan KA (minimal 1 orang, KTPA dan 2 orang ATPA).</p></li>
                        <li>
                            <p>a. Peta Tapak Proyek (SHP) </p>
                            <p>b. Peta Tapak Proyek (PDF)</p>
                            <p>c. Peta Batas Sosial (SHP)</p>
                            <p>d. Peta Batas Sosial (PDF)</p>
                            <p>e. Peta Batas Ekologi (SHP)</p>
                            <p>f. Peta Batas Ekologis (PDF)</p><
                            <p>g. Peta Batas Wilayah Studi (SHP)</p>
                            <p>h. Peta Batas Wilayah Studi (PDF)</p>
                            <p>i. Webgis</p>
                        </li>
                        <li><p>Bukti Pengumuman di Media Massa dan Konsultasi Publik yang telah dilakukan beserta penugasan wakil masyarakat yang akan dilibatkan dalam rapat komisi.</p></li>
                        <li><p>CV. Penyusun Amdal.</p></li>
                        <li><p>Persetujuan Teknis (Pertek Baku Mutu Air Limbah, Pertek Emisi, Andalalin, Rincian Teknis LB3).</p></li>
                        <li><p>Sistematika Penyusunan Formulir Sesuai dengan PP 22/2021.</p></li>
                        <li><p>Lampiran lainnya.</p></li>
                        <li><p>Hasil penapisan OSS rencana Usaha dan/atau kegiatan di OSS.</p></li>
                        <li><p> Dokumen SPPL dari OSS.</p></li>
                        <li><p>Dokumen NIB dari OSS.</p></li>
                        <li><p>Surat pernyataan pemrakarsa bahwa Persetujuan Lingkungan yang diajukan masih dalam tahap perencanaan.</p></li>
                        <li><p>Surat permohonan pemeriksaan dokumen.</p></li>
                    </ol>
                    
                <h2>Mekanisme dan prosedur proses Amdal berdasarkan System Amdalnet :</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Penapisan otomatis.</p></li>
                        <li><p>Pembentukan Tim Penyusun.</p></li>
                        <li><p>Pengumuman dimulai.</p></li>
                        <li><p>Penerimaan Surat Pernyataan Tempat (SPT) masyarakat/ Bukti Penyampaian Saran/Pendapat yang wajib diterbitkan saat proses konsultasi public.</p></li>
                        <li><p>Pengumuman selesai.</p></li>
                        <li><p>Penyusunan Form Kerangka Acuan (KA).</p></li>
                        <li><p>Form KA terkirim ke pemrakarsa.</p></li>
                        <li><p>KA dikembalikan untuk diperbaiki.</p></li>
                        <li><p>Form KA Terkirim ke Pemrakarsa.</p></li>
                        <li><p>Form KA Terkirim ke Sekertariat.</p></li>
                        <li><p> KA dikembalikan untuk dikembalikan.</p></li>
                        <li><p>Unggah Berita Acara Form KA selesei.</p></li>
                        <li><p>Penyusunan Andal.</p></li>
                        <li><p>Penyusunan RKL-RPL.</p></li>
                        <li><p>Andal dan RKL-RPL terkirim ke Pemrakarsa.</p></li>
                        <li><p>Andal dan RKL-RPL terkirim ke Sekretariat.</p></li>
                        <li><p>Andal dan RKL-RPL dinyatakan lengkap dan benar.</p></li>
                        <li><p>Unggah Berita Acara Andal dan RKL-RPL Selesai.</p></li>
                        <li><p>Andal dan RKL-RPL dinyatakan Layak (Drafting SK).</p></li>
                        <li><p>Draft SK diunggah.</p></li>
                        <li><p>Penerbitan SKKL.</p></li>
                        <li><p>SKKL Terbit.</p></li>
                    </ol>
            
        </div>
    </section>
@endsection
