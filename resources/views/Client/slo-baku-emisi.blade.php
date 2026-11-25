@extends('Client.layouts.app')

@section('title')Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi</span>
            </nav>
            <h1 class="page-title">Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Penerbitan Surat Kelayakan Operasional (SLO) Pemenuhan Baku mutu Emisi (Pertek Emisi) adalah persetujuan resmi yang diterbitkan oleh Pemerintah (Menteri LHK, Gubernur, atau Bupati/Wali Kota) kepada penanggung jawab usaha atau kegiatan. Dokumen ini menjadi bukti sah bahwa desain teknologi, kapasitas alat pengendali polusi, dan tata cara pengelolaan emisi gas buang yang Anda rencanakan telah memenuhi Standar Baku Mutu Emisi yang ditetapkan oleh regulasi lingkungan hidup.
                </p>

                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat Permohonan.</p></li>
                        <li><p>Identitas pemohon (KTP atau identitas badan usaha).</p></li>
                        <li><p>Legalitas Badan Usaha.</p></li>
                        <li><p>Nomor Induk Berusaha (NIB).</p></li>
                        <li><p>Bukti Penguasaan Lahan.</p></li>
                        <li><p>Dokumen Integrasi.(Belum memiliki Persetujuan Lingkungan? Silakan registrasi/proses melalui Amdalnet. <a href="https://amdalnet.kemenlh.go.id/#/">Klik untuk registrasi)</a></p></li>
                        <li><p>Dokumen Permohonan Persetujuan Teknis Emisi (Standar Teknis/Kajian Teknis). buatkan form yang sesuai dengan persyaratan tesebut.</p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p> Penanggung jawab Usaha dan/atau Kegiatan menyampaikan laporan telah diselesaikannya pembangunan alat pengendali Emisi, laporan tersebut dilengkapi dengan dokumen :
                                <br> ~ Perizinan Berusaha.
                                <br> ~ Persetujuan Lingkungan.
                                <br> ~ Persetujuan Teknis.
                                <br> ~ Hasil Pemantauan Emisi.
                                <br> ~  Dokumen kontrol jaminan/jaminan kualitas mengenai tatacara uji Emisi.
                                <br> ~ Sertifikat registrasi laboratorium lingkungan.
                        </p></li>
                        <li><p>Melakukan Verifikasi untuk :
                                <br> ~ Memastikan kesesuaian antara standar teknis pemenuhan Baku Mutu Emisi dengan pembangunan sarana dan prasarana pengendalian Pencemaran Udara
                                <br> ~ Memastikan berfungsinya sarana dan prasarana pengendalian Pencemaran Udara serta terpenuhinya Baku Mutu Emisi yang ditetapkan dalam Persetujuan Teknis.
                        </p></li>
                        <li><p>Kesesuaian standar teknis yang dimaksud adalah :
                                <br> ~ Desain sistem instalasi pengelolaan Emisi
                                <br> ~ Kapasitas instalasi pengelolaan Emisi
                                <br> ~ Dimensi dan ketinggian cerobong berdasarkan Persetujuan Teknis atau standar teknis
                                <br> ~ Sarana dan prasarana sampling
                                <br> ~ Lokasi titik penataan dengan nama dan titik koordinat
                                <br> ~ Lokasi pemantauan kualitas udara ambien dengan nama dan titikkoordinat
                        </p></li>
                        <li><p>Hasil verifikasi Persetujuan Teknis di susun dalam Berita Acara yang berisi pernyataan sesuai standar teknis atau tidak sesuai standar teknis.
                                <br> ~ Menerbitkan SLO
                        </p></li>
                    </ol>

            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.slo-baku-emisi.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
