@extends('Client.layouts.app')

@section('title')Surat Permohonan dan Persetujuan Dokumen Pengelolaan Lingkungan Hidup - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Surat Permohonan dan Persetujuan Dokumen Pengelolaan Lingkungan Hidup</span>
            </nav>
            <h1 class="page-title">Surat Permohonan dan Persetujuan Dokumen Pengelolaan Lingkungan Hidup</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Surat Permohonan dan Persetujuan Dokumen Pengelolaan Lingkungan Hidup</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Permohonan dan Persetujuan Dokumen Pengelolaan Lingkungan Hidup adalah layanan untuk mengajukan dokumen lingkungan hidup dan mendapatkan persetujuan resmi dari pemerintah sebelum usaha atau kegiatan berjalan.
                    
                    Tujuannya memastikan bahwa dampak lingkungan dari sebuah usaha sudah dikaji dan direncanakan penanganannya sebelum usaha dijalankan. Dengan begitu, pencemaran dan kerusakan lingkungan bisa dicegah sejak awal. Pelaku usaha cukup mendaftar di OSS, <a href="https://oss.go.id/id">Klik disini untuk mendaftar</a>.
                </p>

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat Permohonan Pemeriksaan DPLH.</p></li>
                        <li><p>Bukti Formal Konfirmasi/Persetujuan/ Rekomendasi KKPR (Kesesuaian Kegiatan Pemfaatan Ruang).</p></li>
                        <li><p>Surat Pernyataan Bahwa kegiatan yang diajaukan masih dalam tahap perencanaan.</p></li>
                        <li><p>Siteplan.</p></li>
                        <li><p> Persetujuan Teknis :
                                <p>~ Pertek Pemenuhan Baku Mutu Air Limbah.</p>
                                <p>~ Pemenuhan Baku mutu Emisi.</p>
                                <p>~ Pemenuhan Pengelolaan LB3 .</p>
                        </p></li>
                        <li><p>Peta yang sesuai dengan kaidah kartografi dan/atau ilustrasi lokasi dengan skala yang memadai yang menggambarkan lokasi pengelolaan lingkungan hidup dan lokasi pemantauan lingkungan hidup.</p></li>
                        <li><p>
                            Data dan informasi lain yang dianggap perlu, seperti:
                            <p>~ Photo Copy KTP Pelaku usaha.</p>
                            <p>~ Nomor Induk Berusaha.</p>
                            <p>~ Photo Copy Akte/Sertifikat tanah.</p>
                            <p>~ Bukti Perjanjian sewa menyewa tanah/surat tidak keberatan dari pemilik tanah.</p>
                            <p>~ Bukti Sosialisasi kepada warga sekitar lokasi usaha dan/atau kegiatan.</p>
                            <p>~ Surat kuasa apabila yang menghadiri rapat adalah wakil pelaku usaha.</p>
                            <p>~ Surat arahan perubahan persetujuan Lingkungan dan Perizinan yang sudah dimiliki.</p>
                            <p>~ Sanksi Administratif.</p>
                            <p>~ Persetujuan Gedung (PBG0/Izin Mendirikan Bangunan (IMB)).</p>
                            <p>~ Persetujuan Andalalin.</p>
                            <p>~ Izin Operasional Kegiatan.</p>
                            <p>~ Pertimbangan Teknis Pertanahan.</p>
                            <p>~ Keterangan Rencana Kota (KRK).</p>
                            <p>~ Akta Notaris.</p>
                            <p>~ Penapisan Sistem Informasi Dokumen Lingkungan dari Amdalnet.</p>
                            <p>~ Rekomendasi Teknis Kebencanaan dari BPBD (Khusus Untuk kegiatan Perumahan).</p>
                            <p>~ Rekomendasi Peil Banjir dair Instansi yang berwenang.</p>
                        </p></li>
                        <li><p>
                        Draft dokumen DPLH dengan pedoman pengisian formulir :
                            <p>a. Identitas Penanggungjawab.</p>
                            <p>b. Deskripsi rencana usaha dan/atau kegiatan :
                                <p>~ Nama rencana usaha.</p>
                                <p>~ Lokasi rencana usaha.</p>
                                <p>~ Skala besaran rencana Usaha:
                                    <p>+ Kesesuaian lokasi.</p>
                                    <p>+ Penjelasan mengenai persetujuan teknis terkait rencana usaha.</p>
                                    <p>+ Uraian mengenai komponen rencana usaha yang dapat menimbulkan dampak.</p>
                                </p>
                            </p>
                            <p>c. Dampak lingkungan hidup yang ditimbulkandan upaya pengelolaan lingkungan hidup, bagian ini berisi bentuk table/matrik :
                                <p>Dampak lingkungan yang ditimbulkan.</p>
                                <p>Standar pengelolaan lingkungan hidup.</p>
                                <p>Standar pemantauan lingkungan hidup.</p>
                                <p>Institusi pengelolaan dan pemantauan lingkungan.</p>
                            </p>
                            <p>Surat Pernyataan.</p>
                            <p>Daftar Pustaka.</p>
                        </p></li>
                        <li><p>Lampiran.</p></li>
                    </ol>
                    
                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p> Pemohon mengajukan surat Permohonan Pemeriksaan UKL-UPL.</p></li>
                        <li><p>Pemeriksaan kelengkapan Administrasi Draft Dokumen UKL-UPL, apabila sudah lengkap maka akan dijadwalkan untuk dilaksanakan Kegiatan Ekpose dokumen. Apabila belum atau tidak lengkap maka draft dokumen akan dikembalikan ke pemohon untuk diperbaiki dan diajukan ulang.</p></li>
                        <li><p> Membuat surat undangan ekspose dokumen UKL-UPL.</p></li>
                        <li><p>Pendistribusian surat undangan.</p></li>
                        <li><p>Melaksanakan ekspose dokumen UKL-UPL sesuai jadwal.</p></li>
                        <li><p>Draft dokumen UKL-UPL dikembalikan ke pemrakarsa sesudah ekpose untuk kemudian diperbaiki sesuai dengan saran dan masukan ketika ekspose dokumen dilaksanakan.</p></li>
                        <li><p>Menerima dan memeriksadokumen perbaikan.</p></li>
                        <li><p>Membuat draft Surat Keputusan Kepala Dinas Lingkungan Hidup Pernyataan Persetujuan Kesanggupan Pengelolaan Lingkungan Hidup kegiatan kegiatan usaha dan/atau kegiatan.</p></li>
                        <li><p>Menyerahkan Surat Keputusan Kepala Dinas Lingkungan Hidup tentang Pernyataan Persetujuan Kesanggupan Pengelolaan Lingkungan Hidup kegiatan usaha dan/atau kegiatan.</p></li>
                        <li><p> Menerima dokumen Final UKL-UPL.</p></li>
                    </ol>
            
        </div>
    </section>
@endsection
