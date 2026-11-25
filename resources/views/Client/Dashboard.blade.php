@extends('Client.layouts.app')

@section('title')Dinas Lingkungan Hidup@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/galeri.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pelayanan.css') }}">
@endpush

@section('pre-header')
    <!-- Background Slider Wrapper -->
    <div id="hero-background" class="bg-slider" 
     data-images="{{ json_encode($backgrounds ?? []) }}" 
     style="background-image: url('{{ $backgrounds[0] ?? asset('assets/img/default-bg.jpg') }}');">
    </div>

    <!-- Dark Overlay -->
    <div class="overlay"></div>
@endsection

@section('content')
    <!-- KONTEN UTAMA (HERO SECTION) -->
    <main class="hero">
        <!-- Judul & Tagline -->
        <h1>SELAMAT DATANG DI PORTAL RESMI<br>DINAS LINGKUNGAN HIDUP</h1>
        <p>Menuju Majalengka Langkung SAE</p>

        <!-- Search Bar -->
        <div class="search-container">
            <form action="{{ route('client.search') }}" method="GET" class="search-form" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari berita, layanan, dokumen, dan lainnya..." aria-label="Cari di website Dinas Lingkungan Hidup" autocomplete="off">
                <button type="submit" aria-label="Jalankan pencarian">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>
    </main>


      <!-- ============================================== -->
    <!-- BAGIAN 1: BERITA TERBARU -->
    <!-- ============================================== -->
    <section class="section-container bg-light">
        <div class="content-wrapper">
            <div class="hn-head">
                <h2 class="section-title"><span class="text-blue">Berita</span> Terbaru</h2>
                <a href="{{ route('client.berita') }}" class="btn-outline">Lihat Semua Berita</a>
            </div>

            @if(isset($beritaTerbaru) && $beritaTerbaru->count())
                <div class="hn-grid">
                    @foreach($beritaTerbaru as $b)
                        <a href="{{ route('client.berita.detail', $b->slug) }}" class="hn-card">
                            <div class="hn-img">
                                <img src="{{ $b->foto_url }}" alt="{{ $b->judul }}" loading="lazy">
                            </div>
                            <div class="hn-body">
                                <span class="hn-meta"><i class="fa-regular fa-calendar"></i> {{ $b->tanggal?->locale('id')->translatedFormat('d F Y') }}</span>
                                <h3>{{ $b->judul }}</h3>
                                <span class="hn-more">Baca selengkapnya <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="hn-empty">Belum ada berita yang dipublikasikan.</p>
            @endif
        </div>
    </section>

    <!-- ============================================== -->
    <!-- BAGIAN 2: ARTIKEL TERBARU -->
    <!-- ============================================== -->
    <section class="section-container">
        <div class="content-wrapper">
            <div class="hn-head">
                <h2 class="section-title"><span class="text-blue">Artikel</span> Terbaru</h2>
                <a href="{{ route('client.artikel') }}" class="btn-outline">Lihat Semua Artikel</a>
            </div>

            @if(isset($artikelTerbaru) && $artikelTerbaru->count())
                <div class="hn-grid">
                    @foreach($artikelTerbaru as $a)
                        <a href="{{ route('client.artikel.detail', $a->slug) }}" class="hn-card">
                            <div class="hn-img">
                                <img src="{{ $a->foto_url }}" alt="{{ $a->judul }}" loading="lazy">
                            </div>
                            <div class="hn-body">
                                <span class="hn-meta"><i class="fa-regular fa-calendar"></i> {{ $a->tanggal?->locale('id')->translatedFormat('d F Y') }}</span>
                                <h3>{{ $a->judul }}</h3>
                                <span class="hn-more">Baca selengkapnya <i class="fa-solid fa-arrow-right"></i></span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="hn-empty">Belum ada artikel yang dipublikasikan.</p>
            @endif
        </div>
    </section>

    <!-- ============================================== -->
    <!-- BAGIAN 3: AJAKAN PENGADUAN (tepat di atas Tentang Kami) -->
    <!-- ============================================== -->
    @php $urlPengaduan = config('tautan_layanan.pengaduan'); @endphp
    @if(!empty($urlPengaduan))
        <section class="hn-cta">
            <div class="content-wrapper hn-cta-inner">
                <div class="hn-cta-text">
                    <h2>Ada keluhan atau laporan lingkungan?</h2>
                    <p>Sampaikan pengaduan Anda langsung kepada Dinas Lingkungan Hidup Kabupaten Majalengka.</p>
                </div>
                <a href="https://www.lapor.go.id/" target="_blank" rel="noopener noreferrer" class="hn-cta-btn">
                    <i class="fa-solid fa-bullhorn"></i> Sampaikan Pengaduan
                </a>
            </div>
        </section>
    @endif

    <!-- ============================================== -->
    <!-- BAGIAN 4: TENTANG KAMI -->
    <!-- ============================================== -->
    <section class="section-container">
        <div class="content-wrapper selayang-pandang">
            <div class="sp-text">
                <h2><span class="text-green">Tentang</span> Kami</h2>
                <p class="desc">
                    Dinas Lingkungan Hidup (DLH) Kabupaten Majalengka bertugas menyelenggarakan urusan pemerintahan di bidang lingkungan hidup. DLH berperan strategis dalam menjaga keseimbangan ekosistem, mengelola kebersihan, serta mengendalikan pencemaran dan kerusakan lingkungan.
                </p>
                
                <!--<div class="stats-box">
                    <span class="stats-number">271</span>
                    <span class="stats-label">ASN</span>
                </div> 
                
                <a href="#" class="btn-outline">Kenali lebih lanjut</a>-->
            </div>
            <div class="sp-image">
                <!-- Siapkan logo DLH ukuran besar berformat PNG di folder ini -->
                <img src="{{ asset('assets/img/logo-dlh.jpg') }}" alt="Logo DLH Besar">
            </div>
        </div>
    </section>

    <!-- ============================================== -->
    <!-- BAGIAN 5: LAYANAN PUBLIK (kartu seperti halaman Pelayanan) -->
    <!-- ============================================== -->
    <section class="section-container bg-light">
        <div class="content-wrapper">
            <div class="hn-head">
                <h2 class="section-title"><span class="text-blue">Layanan</span> Publik</h2>
                <a href="{{ route('pelayanan.index') }}" class="btn-outline">Lihat Semua Layanan <i class="fa-solid fa-arrow-right"></i></a>
            </div>

            <div class="pl-grid hn-pl">
                @foreach($layananBeranda as $l)
                    <a href="{{ route($l['route']) }}" class="pl-card">
                        <span class="pl-card-img {{ empty($l['img']) ? 'pl-no-photo' : '' }}">
                            @if(!empty($l['img']))
                                <img src="{{ asset($l['img']) }}" alt="{{ $l['judul'] }}" loading="lazy">
                            @else
                                <i class="fa-solid {{ $l['icon'] }}"></i>
                            @endif
                            <span class="pl-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        </span>
                        <span class="pl-card-info">
                            <strong>{{ $l['judul'] }}</strong>
                            <small>{{ $l['deskripsi'] }}</small>
                            <span class="pl-more">Lihat layanan <i class="fa-solid fa-arrow-right"></i></span>
                        </span>
                    </a>
                @endforeach

                {{-- Kartu terakhir: menuju halaman Pelayanan --}}
                <a href="{{ route('pelayanan.index') }}" class="pl-card hn-pl-more">
                    <span class="hn-pl-more-body">
                        <i class="fa-solid fa-circle-arrow-right"></i>
                        <strong>Layanan Lainnya</strong>
                        @if($sisaLayanan > 0)
                            <small>{{ $sisaLayanan }} layanan lain tersedia</small>
                        @endif
                    </span>
                </a>
            </div>
        </div>
    </section>

    <!-- ============================================== -->
    <!-- BAGIAN 6: GALERI -->
    <!-- ============================================== -->
    <section class="section-container">
        <div class="content-wrapper">
            <div class="hn-head">
                <h2 class="section-title"><span class="text-blue">Galeri</span> Kegiatan</h2>
                <a href="{{ route('client.galeri.foto') }}" class="btn-outline">Lihat Semua Galeri</a>
            </div>

            @if(isset($galeriFoto) && $galeriFoto->count())
                <div class="gl-photo-grid hn-gl">
                    @foreach($galeriFoto as $f)
                        <a href="{{ route('client.galeri.foto') }}" class="gl-photo">
                            <span class="gl-photo-img"><img src="{{ $f->foto_url }}" alt="{{ $f->judul }}" loading="lazy"></span>
                            <span class="gl-photo-info">
                                <strong>{{ $f->judul }}</strong>
                                <small><i class="fa-regular fa-calendar"></i> {{ $f->tanggal?->locale('id')->translatedFormat('d F Y') }}</small>
                            </span>
                        </a>
                    @endforeach
                </div>
                <p class="hn-gl-video">
                    <a href="{{ route('client.galeri.video') }}">Lihat juga galeri video <i class="fa-solid fa-arrow-right"></i></a>
                </p>
            @else
                <p class="hn-empty">Belum ada foto yang dipublikasikan.</p>
            @endif
        </div>
    </section>
@endsection
