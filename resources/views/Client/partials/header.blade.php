{{--
    Header / navbar utama (desktop). Dipakai oleh layout Client.layouts.app.
    Ubah menu di sini, maka berlaku di semua halaman publik.
--}}
    <!-- HEADER / NAVBAR -->
    <header>
        <div class="logo-area">
            <img src="{{ asset('assets/img/logoMJL.png') }}" alt="Logo">
            <div class="logo-text">
                <span class="subtitle">Pemerintah Kabupaten Majalengka</span>
                <span class="title">DINAS LINGKUNGAN HIDUP</span>
            </div>
        </div>

        <nav class="nav-desktop">
            <a href="{{ url('/Dashboard') }}">Beranda</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-dropdown-btn">Profil <i class="fa-solid fa-chevron-down arrow-icon"></i></a>
                <div class="dropdown-menu">
                   <a href="{{ url('/profil/sejarah') }}">Sejarah</a>
                    <!-- <a href="{{ url('/profil/<visi-misi') }}">Visi & Misi</a> -->
                    <a href="{{ url('/profil/tugas-pokok') }}">Tugas Pokok dan Fungsi</a>
                    <a href="{{ url('/profil/bagan') }}">Bagan Struktur Organisasi</a>
                    <a href="{{ url('/profil/fasilitas') }}">Fasilitas</a>
                    <a href="{{ url('/profil/maklumat-pelayanan') }}">Maklumat Pelayanan</a>  
                    <a href="{{ route('client.inovasi') }}">Inovasi</a>
                </div>
            </div>
            <a href="https://ppid.majalengkakab.go.id/">PPID</a>
            <div class="nav-dropdown">
                <a href="#" class="nav-dropdown-btn">Informasi <i class="fa-solid fa-chevron-down arrow-icon"></i></a>
                <div class="dropdown-menu">
                    <a href="{{ route('client.berita') }}">Berita</a>
                    <a href="{{ route('client.artikel') }}">Artikel</a>
                </div>
            </div>
            <a href="https://www.lapor.go.id/">SP4N LAPOR</a>
            <a href="{{ route('client.skm') }}">SKM</a>
            <div class="nav-dropdown">
                <a href="{{ route('pelayanan.index') }}" class="nav-dropdown-btn">Pelayanan</a>
            </div>
            <div class="nav-dropdown">
                <a href="#" class="nav-dropdown-btn">Galeri <i class="fa-solid fa-chevron-down arrow-icon"></i></a>
                <div class="dropdown-menu">
                    <a href="{{ route('client.galeri.foto') }}">Foto</a>
                    <a href="{{ route('client.galeri.video') }}">Video</a>
                </div>
            </div>
            <a href="{{ route('client.dokumen') }}">Dokumen</a>
            <a href="{{ route('client.faq') }}">FAQ</a>
        </nav>

        <div class="nav-actions">
            <button type="button" id="headerSearchToggle" class="action-icon" aria-label="Buka pencarian" aria-expanded="false" aria-controls="headerSearchPanel">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
            <button id="mobile-menu-button" class="hamburger-btn">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>

        {{-- Tombol Login admin: tampil di beranda (halaman dengan hero), di bawah ikon pencarian --}}
        @hasSection('pre-header')
            <a href="{{ route('admin.login') }}" class="header-login">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Login
            </a>
        @endif

        <!-- PANEL PENCARIAN HEADER -->
        <div id="headerSearchPanel" class="header-search-panel" aria-hidden="true">
            <form action="{{ route('client.search') }}" method="GET" class="header-search-form" role="search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari berita, layanan, dokumen, dan lainnya..." aria-label="Cari di website Dinas Lingkungan Hidup" autocomplete="off">
                <button type="submit" class="header-search-submit">Cari</button>
                <button type="button" class="header-search-close" aria-label="Tutup pencarian">&times;</button>
            </form>
        </div>
    </header>
