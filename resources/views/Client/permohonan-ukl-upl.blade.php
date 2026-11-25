@extends('Client.layouts.app')

@section('title')Permohonan Pemeriksaan Dokumen UKL-UPL. - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Permohonan Pemeriksaan Dokumen UKL-UPL.</span>
            </nav>
            <h1 class="page-title">Permohonan Pemeriksaan Dokumen UKL-UPL.</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan Pemeriksaan Dokumen UKL-UPL.</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                  Permohonan Pemeriksaan Dokumen UKL-UPL adalah permohonan yang diajukan oleh penanggung jawab usaha atau kegiatan kepada instansi lingkungan hidup untuk mendapatkan pemeriksaan dan penilaian terhadap dokumen Upaya Pengelolaan Lingkungan Hidup dan Upaya Pemantauan Lingkungan Hidup (UKL-UPL).

                  Dokumen UKL-UPL berisi rencana pengelolaan dan pemantauan lingkungan hidup yang harus dilakukan oleh pelaku usaha atau kegiatan untuk mencegah, mengurangi, serta mengendalikan dampak lingkungan yang mungkin ditimbulkan. Setiap pelaku usaha diwajibkan memiliki akun OSS untuk memperoleh Nomor Induk Berusaha (NIB).<a href="oss.go.id/id/">klik disini untuk mendaftar.</a>
                </p>

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat Permohonan Pemeriksaan UKL-UPL.</p></li>
                        <li><p>ukti Formal Konfirmasi/Persetujuan/Rekomendasi KKPR (Kesesuaian Kegiatan Pemfaatan Ruang).</p></li>
                        <li><p>Surat Pernyataan Bahwa kegiatan yang diajaukan masih dalam tahap perencanaan.</p></li>
                        <li><p>Siteplan.</p></li>
                        <li><p>Persetujuan Teknis :
                             <p>a. Pertek Pemenuhan Baku Mutu Air Limbah.</p>
                             <p>b. Pemenuhan Baku mutu Emisi.</p>
                             <p>c. Pemenuhan Pengelolaan LB3.</p>
                        </p></li>
                        <li><p>Peta yang sesuai dengan kaidah kartografi dan/atau ilustrasi lokasi dengan skala yang memadai yang menggambarkan lokasi pengelolaan lingkungan hidup dan lokasi pemantauan lingkungan hidup.</p></li>
                        <li><p>Data dan informasi lain yang dianggap perlu, seperti:
                            <p>a. Photo Copy KTP Pelaku usaha.</p>
                            <p>b. Nomor Induk Berusaha.</p>
                            <p>c. Photo Copy Akte/Sertifikat tanah.</p>
                            <p>d. Bukti PErjanjian sewa menyewa tanah/surat tidak keberatan dari pemilik tanah.</p>
                            <p>e. Bukti Sosialisasi kepada warga sekitar lokasi usaha dan/atau kegiatan.</p>
                            <p>f. Surat kuasa apabila yang menghadiri rapat adalah wakil pelaku usaha.</p>
                            <p>g. Persetujuan Gedung (PBG/Izin Mendirikan Bangunan (IMB)).</p>
                            <p>h. Persetujuan Andalalin.</p>
                            <p>i. Izin Operasional Kegiatan.</p>
                            <p>j. Pertimbangan Teknis Pertanahan.</p>
                            <p>k. Keterangan Rencana Kota (KRK).</p>
                            <p>l. Akta Notaris.</p>
                            <p>m. Penapisan Sistem Informasi Dokumen Lingkungan dari Amdalnet.</p>
                            <p>n. Rekomendasi Teknis Kebencanaan dari BPBD (Khusus Untuk kegiatan Perumahan).</p>
                            <p>o. Rekomendasi Peil Banjir dair Instansi yang berwenang.</p>
                        </p></li>
                        <li><p>Draft dokumen UKL-UPL dengan pedoman pengisian formulir :
                            <p>a. Identitas Penanggungjawab.</p>
                            <p>b. Deskripsi rencana usaha dan/atau kegiatan :
                                <ol class="custom-numbered-list">
                                    <li><p>Nama rencana usaha</p></li>
                                    <li><p>Lokasi rencana usaha</p></li>
                                    <li><p>Skala besaran rencana Usaha: 
                                        <p>~ Kesesuaian lokasi</p>
                                        <p>~ Penjelasan mengenai persetujuan teknis terkait rencana usaha</p>
                                        <p>~ Uraian mengenai komponen rencana usaha yang dapat menimbulkan dampak</p>
                                    </p></li>
                                </ol>
                            </p>
                            <p>c.  Dampak lingkungan hidup yang ditimbulkandan upaya pengelolaan lingkungan hidup , bagian ini berisi bentuk table/matrik :
                                <ol class="custom-numbered-list">
                                    <li><p>Dampak lingkungan yang ditimbulkan</p></li>
                                    <li><p>Standar pengelolaan lingkungan hidup</p></li>
                                    <li><p>Standar pemantauan lingkungan hidup</p></li>
                                    <li><p>Institusi pengelolaan dan pemantauan lingkungan</p></li>
                                </ol>
                            </p>
                            <p>d. Surat Pernyataan</p>
                            <p>e. Daftar Pustaka</p>
                            <p>f. Lampiran. ini untuk persyaratannya</p>
                        </p></li>
                    </ol> 
                
                    <h2>Sistem Mekanisme dan Prosedur</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Pemohon mengajukan surat Permohonan Pemeriksaan UKL-UPL.</p></li>
                        <li><p>Pemeriksaan kelengkapan Administrasi Draft Dokumen UKL-UPL, apabila sudah lengkap maka akan dijadwalkan untuk dilaksanakan Kegiatan Ekpose dokumen. Apabila belum atau tidak lengkap maka draft dokumen akan dikembalikan ke pemohon untuk diperbaiki dan diajukan ulang.</p></li>
                        <li><p>Membuat surat undangan ekspose dokumen UKL-UPL.</p></li>
                        <li><p>Pendistribusian surat undangan.</p></li>
                        <li><p>Melaksanakan ekspose dokumen UKL-UPL sesuai jadwal.</p></li>
                        <li><p>Draft dokumen UKL-UPL dikembalikan ke pemrakarsa sesudah ekpose untuk kemudian diperbaiki sesuai dengan saran dan masukan ketika ekspose dokumen dilaksanakan.</p></li>
                        <li><p>Menerima dan memeriksa dokumen perbaikan.</p></li>
                        <li><p>Membuat draft Surat Keputusan Kepala Dinas Lingkungan Hidup Pernyataan Persetujuan Kesanggupan Pengelolaan Lingkungan Hidup kegiatan kegiatan usaha dan/atau kegiatan.</p></li>
                        <li><p>Menerbitkan SK PPKPLH yang telah disahkan oleh Kepala Dinas Lingkungan Hidup Kabupaten Majalengka.</p></li>
                        <li><p>Menyerahkan Surat Keputusan Kepala Dinas Lingkungan Hidup tentang Pernyataan Persetujuan Kesanggupan Pengelolaan Lingkungan Hidup kegiatan usaha dan/atau kegiatan.</p></li>
                        <li><p>Menerima dokumen Final UKL-UPL.</p></li>
                    </ol>
                
                </div>

                 <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.permohonan-ukl-upl.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            </div>
        </section>
@endsection
