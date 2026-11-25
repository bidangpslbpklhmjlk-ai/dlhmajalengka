@extends('Client.layouts.app')

@section('title')Fasilitas - Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/fasilitas.css') }}">
@endpush

@section('content')
    <!-- BANNER SUB-MENU -->
    <section class="page-banner" >
        <div class="banner-content">
            <nav class="breadcrumb">
                <span class="breadcrumb-line"></span>
                <a href="{{ url('/Dashboard') }}">Beranda</a>
                <span class="divider">/</span>
                <a href="#">Profil</a>
                <span class="divider">/</span>
                <span class="active">Fasilitas</span>
            </nav>
            <h1 class="page-title">Fasilitas</h1>
        </div>
    </section>

    <!-- KONTEN UTAMA (KARTU GRID FASILITAS) -->
    <section class="page-content-section">
        <div class="content-card">
            <div class="card-header-title">
                <h2>Fasilitas Dinas Lingkungan Hidup <br> Kabupaten Majalengka</h2>
            </div>
            
            <div class="card-body-content">
                <div class="facility-grid">
                    
                    <!-- Item 1: Mushola -->
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/ruang-ibadah.jpg') }}" alt="Mushola">
                            <span class="facility-badge" style="background-color: #198754;">Fasilitas Kantor</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Ruang Ibadah/Mushola</h3>
                                <p>Mushola kantor yang bersih, nyaman, dan sejuk untuk mendukung kegiatan ibadah pegawai serta masyarakat umum yang berkunjung.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Item 2: Toilet -->
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/toilet-khusus.jpg') }}" alt="Toilet">
                            <span class="facility-badge" style="background-color: #0d6efd;">Layanan Disabilitas</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Toilet Khusus Disabilitas</h3>
                                <p>Toilet yang bersih dan terawat aman digunakan untuk penyandang disabilitas</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/toilet-pria.jpg') }}" alt="Toilet">
                            <span class="facility-badge" style="background-color: #198754;">Fasilitas Kantor</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Toilet Laki-laki</h3>
                                <p>Toilet yang bersih dan terawat serta nyaman untuk digunakan bagi para pegawai dan masyarakat umum yang berkunjung</p>
                            </div>
                        </div>
                    </div>

                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/toilet-wanita.jpg') }}" alt="Toilet">
                            <span class="facility-badge" style="background-color: #198754;">Fasilitas Kantor</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Toilet Perempuan</h3>
                                <p>Fasilitas toilet bersih terawat yang tersedia di gedung kantor Dinas Lingkungan Hidup.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/area-merokok.jpg') }}" alt="Toilet">
                            <span class="facility-badge" style="background-color: #198754;">Fasilitas Kantor</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Area Merokok</h3>
                                <p>Area khusus merokok bagi pegawai dan masyarakat umum yang datang berkunjung.</p>
                            </div>
                        </div>
                    </div>
                   
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/helm-n-jaket.jpg') }}" alt="Toilet">
                            <span class="facility-badge" style="background-color: #198754;">Fasilitas Kantor</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Tempat Penitipan Helm dan Jaket</h3>
                                <p>Tempat untuk menyimpan Helm supaya aman dan tidak kehujanan</p>
                            </div>
                        </div>
                   
                    </div>

                    <!-- Item 3: Ruang Pengaduan 
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/fasilitas-pengaduan.jpg') }}" alt="Ruang Pengaduan">
                            <span class="facility-badge" style="background-color: #ffc107; color: #000;">Fasilitas Pengaduan</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Ruang Pengaduan</h3>
                                <p>Ruangan khusus pelayanan masyarakat yang datang langsung untuk menyampaikan aspirasi, laporan, atau pengaduan lingkungan hidup.</p>
                            </div>
                        </div>
                    </div>-->

                    <!-- Item 4: Lahan Parkir untuk Disabilitas -->
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/parkir-difable.jpg') }}" alt="Lahan Parkir Disabilitas">
                            <span class="facility-badge" style="background-color: #0d6efd;">Layanan Disabilitas</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Lahan Parkir untuk Disabilitas</h3>
                                <p>Area parkir khusus dengan aksesibilitas terdekat menuju jalur utama kantor untuk memudahkan penyandang disabilitas.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/parkir-motor.jpg') }}" alt="Lahan Parkir Disabilitas">
                            <span class="facility-badge" style="background-color: #0d6efd;">Area Parkir</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Lahan Parkir Motor</h3>
                                <p>Area parkir sepeda motor yang cukup luas serta dilengkapi pengawasa CCTV.</p>
                            </div>
                        </div>
                   
                    </div>
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/parkir-mobil.jpg') }}" alt="Lahan Parkir Disabilitas">
                            <span class="facility-badge" style="background-color: #0d6efd;">Area Parkir</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Lahan Parkir Mobil</h3>
                                <p>Area parkir Khusus Mobil beratap teduh, untuk menunjang kenyamanan pegawai dan masyarakat yang berkunjung.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/jalan-landai.jpg') }}" alt="Lahan Parkir Disabilitas">
                            <span class="facility-badge" style="background-color: #0d6efd;">Layanan Disabilitas</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Jalan landai</h3>
                                <p>UJalur landai asimetris dengan kemiringan yang ideal untuk akses kursi roda</p>
                            </div>
                        </div>
                    </div>

                    <!-- Item 5: No. Antrian -->
                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/no-antrian.jpg') }}" alt="No. Antrian">
                            <span class="facility-badge" style="background-color: #0dcaf0; color: #000;">Layanan Publik</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>No. Antrian</h3>
                                <p>Nomor antrian yang berbentuk fisik untuk memastikan ketertiban alur pelayanan perizinan serta administrasi.</p>
                            </div>
                        </div>
                    </div>

                    <div class="facility-item-card">
                        <div class="facility-img-box">
                            <img src="{{ asset('assets/img/area-bermain.jpg') }}" alt="No. Antrian">
                            <span class="facility-badge" style="background-color: #0dcaf0; color: #000;">Layanan Publik</span>
                        </div>
                        <div class="facility-info">
                            <div>
                                <h3>Area Bermain</h3>
                                <p>Tempat bermain anak-anak yang aman, bersih, dan dilengkapi beragam mainan menarik.</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>
@endsection
