@extends('Client.layouts.app')

@section('title')Sejarah - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/sejarah.css') }}">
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
                <a href="#">Profil</a>
                <span class="divider">/</span>
                <span class="active">Sejarah</span>
            </nav>
            <h1 class="page-title">Sejarah</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU DI DALAM SECTION PUTIH) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Sejarah Dinas Lingkungan Hidup Kabupaten Majalengka</h2>
            </div>
            
            <div class="card-body-content">
                <p>
                    Pengelolaan lingkungan hidup di Kabupaten Majalengka pada awalnya dilaksanakan oleh Kantor Lingkungan Hidup (KLH) Kabupaten Majalengka. Pada masa itu, kelembagaan ini berfungsi untuk menjalankan tugas-tugas koordinatif dan administratif yang berkaitan dengan urusan lingkungan hidup, dengan cakupan kewenangan yang masih terbatas.
                </p>
                <p>
                    Seiring dengan meningkatnya perhatian pemerintah terhadap isu lingkungan, serta kompleksitas permasalahan yang muncul baik. berupa pencemaran maupun kerusakan lingkungan, maka diperlukan lembaga dengan struktur yang lebih kuat dan kewenangan yang lebih luas. Berdasarkan kebutuhan tersebut, Kantor Lingkungan Hidup Kabupaten Majalengka ditingkatkan statusnya menjadi Badan Pengelolaan Lingkungan Hidup (BPLH) Kabupaten Majalengka.
                </p>
                <p>
                    Dengan berubahnya kelembagaan menjadi BPLH, peran yang dijalankan tidak lagi sebatas koordinasi, tetapi juga meliputi pelaksanaan teknis pengelolaan lingkungan hidup, mulai dari penyusunan kebijakan daerah, pengendalian pencemaran, pelestarian fungsi lingkungan, pengawasan, hingga pemberdayaan masyarakat dalam menjaga kelestarian lingkungan. Perubahan ini menandai semakin kuatnya komitmen Pemerintah Kabupaten Majalengka terhadap upaya pelestarian lingkungan hidup.
                </p>
                <img src="{{ asset('assets/img/kantor-dlh.jpg') }}" alt="Kantor Dinas Linkgungan Hidup" >
                <p>
                    Selanjutnya, sejalan dengan diberlakukannya Peraturan Pemerintah Nomor 18 Tahun 2016 tentang Perangkat Daerah, terjadi penataan kelembagaan di seluruh daerah, termasuk di Kabupaten Majalengka. Berdasarkan regulasi tersebut, BPLH kemudian bertransformasi menjadi Dinas Lingkungan Hidup (DLH) Kabupaten Majalengka. Perubahan ini dimaksudkan untuk menegaskan bahwa urusan lingkungan hidup merupakan urusan wajib yang harus ditangani oleh perangkat daerah berbentuk dinas. Dinas Lingkungan Hidup dibentuk tahun 2017, sekarang dipimpin oleh Kepala Dinas yaitu H. Wawan Sarwanto, S.T.,M.H., dan dibantu oleh Sekretaris Dinas Hj. Euis Kurniasari, S.St., M.Keb, dan 3 orang Kepala Bidang.
                </p>
                <p>
                    Kantor Dinas Lingkungan Hidup Kabupaten Majalengka beralamat di Jalan Gerakan Koperasi Nomor 38, Kelurahan Majalengka Wetan, Kecamatan Majalengka, Kabupaten Majalengka. Lokasi ini berada di pusat pemerintahan daerah sehingga memudahkan koordinasi lintas instansi serta memberikan akses yang strategis bagi masyarakat maupun pemangku kepentingan yang membutuhkan pelayanan di bidang lingkungan hidup.
                </p>
                <p>
                    Hingga saat ini, Dinas Lingkungan Hidup Kabupaten Majalengka terus berkomitmen menjadi garda terdepan dalam menjaga kelestarian lingkungan, dengan mewujudkan lingkungan hidup Kabupaten Majalengka yang <span class="text-green">Langkung Sae.</span>
                </p>
            </div>
        </div>
    </section>
@endsection
