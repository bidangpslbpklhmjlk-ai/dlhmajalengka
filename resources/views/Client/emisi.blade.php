@extends('Client.layouts.app')

@section('title')Permohonan Persetujuan Teknis Pembuangan Emisi - Dinas Lingkungan Hidup@endsection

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
            <h1 class="page-title">Permohonan Persetujuan Teknis Pembuangan Emisi</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan Persetujuan Teknis Pembuangan Emisi</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Persetujuan Teknis Pembuangan Emisi (Pertek Emisi) adalah persetujuan resmi yang diterbitkan oleh Pemerintah (Menteri LHK, Gubernur, atau Bupati/Wali Kota) kepada penanggung jawab usaha atau kegiatan. Dokumen ini menjadi bukti sah bahwa desain teknologi, kapasitas alat pengendali polusi, dan tata cara pengelolaan emisi gas buang yang Anda rencanakan telah memenuhi Standar Baku Mutu Emisi yang ditetapkan oleh regulasi lingkungan hidup.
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
                        <li><p>Surat pemohon Persetujuan Teknis Emisi.</p></li>
                        <li><p>Pemeriksaan Dokumen, melakukan pemeriksaan kelengkapan dan kebenaran dokumen permohonan persetujuan teknis dengan hasil pemeriksaan dokumen dalam bentuk Berita Acara yang menyatakan permohonan persetujuan teknis lengkap dan benar atau tidak lengkap dan tidak benar. Adapun dokumen permohonan persetujuan teknis terdapat dua jenis yang sudah dilengkapi sistem manajemen lingkungan yaitu :
                                <p>a. Kajian Teknis : Perusahaan yang sumber Emisinya lebih kompleks dan lokasi lingkungan yang diperlukan analisis lebih detail, maka diperlukan analisis teknis khusus untuk menjelaskan bagaimana suatu kegiatan memenuhi persyaratan lingkungan. </p>    
                                <p>b. Standar Teknis pemenuhan Baku Mutu Emisi : Perusahaan dengan sumber emisi yang umum, baku mutu emisinya sudah jelas diatur, dan pengendaliannya relatif standar.</p>
                        </p></li>
                        <li><p>Penilaian Substansi : Melakukan penilaian substansi melibatkan tenaga ahli yang membidangi pengendalian pencemaran udara. Penilaian Substansi dilakukan terhadap :
                                <p>a. Kesesuaian isi Kajian Teknis dengan :
                                    <p>~ Besaran Usaha dan/atau Kegiatan dengan beban Emisi.</p>
                                    <p>~ Sistem alat pengendali Emisi.</p>
                                    <p>~ Sumber Emisi. </p>
                                    <p>~ Rencana pemantauan lingkungan yang dapat digunakan mengevaluasi efektivitas rencana pemantauan lingkungan.</p>
                                </p>
                                <p>b. Kesesuaian isi standar teknis pemenuhan Baku Mutu Emisi dengan :
                                    <p>~ Besaran Usaha dan/atau Kegiatan dengan beban Emisi.</p>
                                    <p>~ Rujukan Baku Mutu Emisi yang ditetapkan oleh menteri.</p>
                                    <p>~ Desain sarana dan prasarana sistem pengendalian Emisi.</p>
                                    <p>~ Rencana pemantauan lingkungan yang dapat digunakan mengevaluasi efektivitas rencana pemantauan lingkungan.</p>
                                </p>
                        </p></li>
                        <li><p>Hasil penilaian Penilaian Substansi disusun dalam Berita Acara, apabila kesesuaian terpenuhi, pejabat penilai menerbitkan Persetujuan Teknis, dan apabila kesesuaian tidak terpenuhi, pejabat penilai menolak menerbitkan persetujuan teknis disertai dengan alasan penolakan.
                        </p></li>
                    </ol>

            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.emisi.form') }}">BUAT PERMOHONAN</a></button>
                </div>
            
        </div>
    </section>
@endsection
