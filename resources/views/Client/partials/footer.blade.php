{{--
    Footer situs (desktop dan HP). Dipakai oleh layout Client.layouts.app.
--}}
    <!-- FOOTER -->
    <footer class="site-footer">
        <div class="footer-wrapper">
            <div class="footer-header">
                <img src="{{ asset('assets/img/logoMJL.png') }}" alt="Logo Majalengka">
                <div class="footer-title-box">
                    <span class="footer-subtitle">PEMERINTAH KABUPATEN MAJALENGKA</span>
                    <span class="footer-title">DINAS LINGKUNGAN HIDUP</span>
                </div>
            </div>
            <hr class="footer-divider">
            <div class="footer-grid">
                <div class="footer-col map-col">
                    <div class="contact-item">
                        <i class="fa-solid fa-location-dot"></i>
                        <div>
                            <h4>Alamat</h4>
                            <p>Jl. Gerakan Koperasi No.38, Majalengka Wetan, Kec. Majalengka, Kabupaten Majalengka, Jawa Barat 45411</p>
                        </div>
                    </div>
                    <div class="contact-item mt-3">
                        <i class="fa-regular fa-map"></i>
                        <div>
                            <h4>Peta Lokasi</h4>
                            <a href="https://www.google.com/maps/dir/?api=1&destination=Dinas+Lingkungan+Hidup+Kabupaten+Majalengka" target="_blank" rel="noopener noreferrer">
                                <div class="map-container">
                                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.434330368273!2d108.23809857370966!3d-6.838417266892997!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6f25f5cdb7670f%3A0x3871ec69971dc405!2sDinas%20Lingkungan%20Hidup%20Kabupaten%20Majalengka!5e0!3m2!1sid!2sid!4v1791378946108!5m2!1sid!2sid" width="100%" height="180" style="border:0; pointer-events: none;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="footer-col">
                    <div class="contact-item">
                        <i class="fa-solid fa-phone"></i>
                        <div>
                            <h4>Kontak</h4>
                            <p>Email    : dlhmedsos26@gmail.com</p>
                            <p>WhatsApp : 085864500751</p>
                        </div>
                    </div>
                </div>
                <div class="footer-col">
                    <div class="contact-item">
                        <i class="fa-solid fa-share-nodes"></i>
                        <div>
                            <h4>Media Sosial</h4>
                            <div class="social-links">
                                <a href="https://www.instagram.com/dlh.majalengka?xtok=MXdicHJhaTYwZG03"><i class="fa-brands fa-instagram"></i></a>
                                <a href="https://www.tiktok.com/@dlh.majalengka?_r=1&_t=ZS-9Akrs5TIYvV"><i class="fa-brands fa-tiktok"></i></a>
                                <a href="https://www.facebook.com/share/1EjhqkARnE/"><i class="fa-brands fa-facebook"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NAVIGASI CEPAT KE HALAMAN LAIN -->
            <hr class="footer-divider">
            <nav class="footer-quick" aria-label="Navigasi cepat">
                <div class="footer-quick-col">
                    <h4>Halaman Utama</h4>
                    <ul>
                        <li><a href="{{ url('/Dashboard') }}">Beranda</a></li>
                        <li><a href="{{ route('pelayanan.index') }}">Pelayanan</a></li>
                        <li><a href="{{ route('client.skm') }}">SKM</a></li>
                        <li><a href="{{ route('client.faq') }}">FAQ</a></li>
                    </ul>
                </div>
                <div class="footer-quick-col">
                    <h4>Profil</h4>
                    <ul>
                        <li><a href="{{ route('profil.sejarah') }}">Sejarah</a></li>
                        <li><a href="{{ route('profil.tugas-pokok') }}">Tugas Pokok dan Fungsi</a></li>
                        <li><a href="{{ route('client.bagan') }}">Bagan Struktural</a></li>
                        <li><a href="{{ route('profil.fasilitas') }}">Fasilitas</a></li>
                        <li><a href="{{ route('profil.maklumat-pelayanan') }}">Maklumat Pelayanan</a></li>
                        <li><a href="{{ route('client.inovasi') }}">Inovasi</a></li>
                    </ul>
                </div>
                <div class="footer-quick-col">
                    <h4>Informasi</h4>
                    <ul>
                        <li><a href="{{ route('client.berita') }}">Berita</a></li>
                        <li><a href="{{ route('client.artikel') }}">Artikel</a></li>
                        <li><a href="{{ route('client.galeri.foto') }}">Galeri Foto</a></li>
                        <li><a href="{{ route('client.galeri.video') }}">Galeri Video</a></li>
                        <li><a href="{{ route('client.dokumen') }}">Dokumen</a></li>
                    </ul>
                </div>
                <div class="footer-quick-col">
                    <h4>Tautan Lain</h4>
                    <ul>
                        <li><a href="https://ppid.majalengkakab.go.id/" target="_blank" rel="noopener noreferrer">PPID <i class="fa-solid fa-arrow-up-right-from-square"></i></a></li>
                        <li><a href="https://www.lapor.go.id/" target="_blank" rel="noopener noreferrer">SP4N LAPOR <i class="fa-solid fa-arrow-up-right-from-square"></i></a></li>
                    </ul>
                </div>
            </nav>
        </div>
        <div class="footer-bottom">
            <p>Hak Cipta Pemerintah Kabupaten Majalengka - 2026</p>
        </div>
    </footer>
