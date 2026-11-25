{{--
    Menu samping (drawer) untuk tampilan HP. Dipakai oleh layout Client.layouts.app.
    Harus tetap memuat id: mobileDrawer dan drawerCloseBtn; tombol #mobile-menu-button ada di header
    (dipakai oleh public/js/dashboard.js).
--}}
    <!-- MOBILE DRAWER -->
    <div class="mobile-drawer" id="mobileDrawer">
        <div class="drawer-header">
            <div class="drawer-brand">
                <img src="{{ asset('assets/img/logoMJL.png') }}" alt="Logo" class="drawer-logo">
                <div class="drawer-title">
                    <span class="sub-title">DINAS LINGKUNGAN HIDUP</span>
                    <span class="main-title">KABUPATEN MAJALENGKA</span>
                </div>
            </div>
            <button class="drawer-close-btn" id="drawerCloseBtn">&times;</button>
        </div>
        <div class="drawer-menu">
            <div class="drawer-item-group"><a href="{{ url('/Dashboard') }}" class="drawer-link">Beranda</a></div>
            <div class="drawer-item-group">
                <button class="drawer-item-btn">
                    <span>Profil</span>
                    <i class="fa-solid fa-chevron-down arrow-icon"></i>
                </button>
                <div class="drawer-submenu">
                    <a href="{{ url('/profil/sejarah') }}">Sejarah</a>
                    <a href="{{ url('/profil/visi-misi') }}">Visi & Misi</a>
                    <a href="{{ url('/profil/tugas-pokok') }}">Tugas Pokok dan Fungsi</a>
                    <a href="{{ url('/profil/bagan') }}">Bagan Struktural</a>
                    <a href="{{ url('/profil/fasilitas') }}">Fasilitas</a>
                    <a href="{{ url('/profil/maklumat-pelayanan') }}">Maklumat Pelayanan</a>
                </div>
            </div>
            <div class="drawer-item-group"><a href="https://ppid.majalengkakab.go.id/" class="drawer-link">PPID</a></div>
            <div class="drawer-item-group">
                <button class="drawer-item-btn">
                    <span>Informasi</span>
                    <i class="fa-solid fa-chevron-down arrow-icon"></i>
                </button>
                <div class="drawer-submenu">
                    <a href="{{ route('client.berita') }}">Berita</a>
                    <a href="{{ route('client.artikel') }}">Artikel</a>
                    <a href="{{ route('client.inovasi') }}">Inovasi</a>
                </div>
            </div>
             <div class="drawer-item-group"> <a href="https://www.lapor.go.id/"  class="drawer-link">Pengaduan</a></div>
              <div class="drawer-item-group"><a href="{{ route('client.skm') }}"  class="drawer-link">SKM</a></div>
            <div class="drawer-item-group">
                <button class="drawer-item-btn">
                    <span><a href="{{ route('pelayanan.index') }}">Pelayanan</a></span>
                </button>
            </div>
            <div class="drawer-item-group">
                <button class="drawer-item-btn">
                    <span>Galeri</span>
                    <i class="fa-solid fa-chevron-down arrow-icon"></i>
                </button>
                <div class="drawer-submenu">
                    <a href="{{ route('client.galeri.foto') }}">Foto</a>
                    <a href="{{ route('client.galeri.video') }}">Video</a>
                </div>
            </div>
            <div class="drawer-item-group"><a href="{{ route('client.dokumen') }}" class="drawer-link">Dokumen</a></div>
            <div class="drawer-item-group"><a href="#" class="drawer-link">FAQ</a></div>
        </div>
    </div>
