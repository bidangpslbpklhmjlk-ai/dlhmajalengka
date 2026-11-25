@extends('Client.layouts.app')

@section('title')Sejarah - Dinas Lingkungan Hidup@endsection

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
                <span class="active">Permohonan Pembinaan Sekola Adiwiyata</span>
            </nav>
            <h1 class="page-title">Permohonan Pembinaan Sekola Adiwiyata</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Permohonan Pembinaan Sekola Adiwiyata</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Pembinaan sekolah Adiwiyata merupakan program pendampingan, bimbingan, dan evaluasi sistematis oleh instansi terkait untuk membantu sekolah merencanakan serta menerapkan budaya peduli lingkungan hidup secara berkelanjutan. Tujuan utama dari pembinaan ini adalah mempersiapkan sekolah agar mampu memenuhi standar penilaian Adiwiyata, mengoptimalkan kurikulum serta sarana prasarana yang ramah lingkungan, dan membentuk karakter serta perilaku seluruh warga sekolah agar lebih peduli terhadap pelestarian alam dan kebersihan lingkungan. Dan pendaftarannya tidak dipungut biaya.
                </p>
                <h2>Persyaratan</h2>
                    <ol class="custom-numbered-list">
                        <li><p>Surat usulan/kesediaan sekolah mengikuti program Adiwiyata</p></li>
                        <li><p>Registrasi melalui Sistem Informasi Adiwiyata (SIDIA) disertai dengan surat Keputusan (SK) tim Sekolah Adiwiyata.<a href="https://sidia.kemenlh.go.id/login"> Klik untuk registrasi</a></p></li>
                    </ol>

                <h2>Sistem Mekanisme dan Prosedur</h2>
                   <ol class="custom-numbered-list">
                        <li><p>Sekolah dan/atau madrasah (SD dan SMP sederajat) mengusulkan kepada Dinas Lingkungan Hidup Kabupaten Majalengka untuk mengikuti program Sekolah Adiwiyata.</p></li>
                        <li><p>Sekolah dan/atau madrasah melakukan registrasi melalui Sistem Informasi Adiwiyata (SIDIA) disertai dengan surat keputusan tim Sekolah Adiwiyata.</p></li>
                        <li><p>Perencanaan :
                                <p>a. Kepala sekolah dan/atau madrasah menyusun dan menetapkan rencana Program Adiwiyata.</p>
                                <p>b. Rencana Program Adiwiyata disusun untuk periode 4 (empat) tahun dan periode 1 (satu) tahun;ala sekolah dan/atau madrasah menyusun dan menetapkan rencana Program Adiwiyata.</p>
                                <p>c. Rencana Program Adiwiyata dimuat dalam rencana kerja jangka menengah sekolah dan/atau madrasah serta rencana kerja tahunan sekolah dan/atau madrasah.</p>
                        </p></li>
                        <li><p>Pelaksanaan :
                                <p>a. Pembinaan dan pendampingan oleh DLH.</p>
                                <p>b. Kegiatan aksi (5 Aspek Lingkungan Hidup).</p>
                                <p>c. Pengembangan prasarana dan sarana.</p>
                                <p>d. Pengembangan jejaring kemitraan.</p>
                        </p></li>
                        <li><p>Pemberian Penghargaan :
                                <p>a. Pembentukan tim penilai.</p>
                                <p>b. Pelaksanaan penilaian.</p>
                                <p>c. Pemberian Penghargaan Adiwiyata kabupaten bagi sekolah dasar dan/atau madrasah ibtidaiyah dan sekolah menengah pertama dan/atau madrasah tsanawiyah yang diberikan oleh bupati.</p>
                        </p></li>
                        <li><p>Pemantauan dan Evaluasi dilakukan terhadap :
                                <p>a. Perubahan perilaku ramah lingkungan Warga Sekolah Adiwiyata.</p>
                                <p>b. Perubahan kualitas lingkungan hidup di sekolah dan/atau madrasah.</p>
                                <p>c. Pemantauan dan evaluasi dilakukan paling sedikit 1 (satu) kali dalam 1 (satu) tahun atau sewaktu-waktu apabila diperlukan.</p>
                        </p></li>
                    </ol>
                    
            </div>
                <div class="button">
                    <button  class="button-daftar" ><a href="{{ route('client.adiwiyata.form') }}">DAFTAR</a></button>
                </div>
            
        </div>
    </section>
@endsection
