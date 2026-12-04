<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Cakupan &amp; Jadwal Armada Sampah - DLH Kabupaten Majalengka</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="{{ asset('css/publik.css') }}">
</head>
<body class="publik-body">
    <header class="publik-header">
        <div class="container publik-header__inner">
            <div class="brand-group">
                <a href="{{ url('/') }}" class="btn-kembali" aria-label="Kembali ke halaman utama">
                    <img src="{{ asset('images/arrow-left-solid-full.png') }}" alt="" class="btn-kembali__icon">
                </a>
                <img src="{{ asset('images/logo-dlh.jpg') }}" alt="Logo DLH Majalengka" class="brand-logo-img">
                <div>
                    <h1 class="brand-title">Layanan Pengangkutan Sampah</h1>
                    <p class="brand-subtitle">Dinas Lingkungan Hidup Kabupaten Majalengka</p>
                </div>
            </div>
            <div class="header-meta">
                <span class="status-pill">Layanan Informasi Publik</span>
            </div>
        </div>
    </header>

    <main class="container publik-main">
        <section class="hero-card">
            <div class="hero-card__content">
                <p class="eyebrow">Transparansi Cakupan &amp; Jadwal Rute</p>
                <h2>Cakupan Armada &amp; Jadwal Angkut Sampah Kabupaten Majalengka</h2>
                <p class="hero-desc">
                    Pantau ringkasan armada operasional, titik lokasi terdaftar, kecamatan/desa tercover, serta cari jadwal
                    operasi truk berdasarkan hari (Senin - Minggu) dan rute pengangkutan.
                </p>
            </div>
            <div class="hero-card__box">
                <span class="hero-box__label">Hari Operasional Layanan</span>
                <strong class="hero-box__value">Senin - Minggu</strong>
                <small class="hero-box__note">Jadwal disesuaikan rute, ritasi &amp; kondisi lapangan</small>
            </div>
        </section>

        <section class="stats-grid" aria-label="Ringkasan Statistik Utama">
            <article class="stat-card stat-card--accent">
                <span class="stat-card__label">Total Truk Operasional</span>
                <strong class="stat-card__number" id="statTotalTruk">0</strong>
            </article>

            <article class="stat-card stat-card--blue">
                <span class="stat-card__label">Total Titik Lokasi Terdaftar</span>
                <strong class="stat-card__number" id="statTotalTitikLokasi">0</strong>
            </article>

            <article class="stat-card stat-card--teal">
                <span class="stat-card__label">Total Kecamatan Terdaftar</span>
                <strong class="stat-card__number" id="statTotalKecamatan">0</strong>
            </article>

            <article class="stat-card stat-card--amber">
                <span class="stat-card__label">Total Desa / Kelurahan</span>
                <strong class="stat-card__number" id="statTotalDesa">0</strong>
            </article>
        </section>

        <section class="panel-card" aria-labelledby="headingJadwal">
            <div class="panel-card__head">
                <div>
                    <p class="eyebrow">Jadwal Rute Pengangkutan</p>
                    <h2 id="headingJadwal">Jadwal Truk Beroperasi (Senin - Minggu)</h2>
                </div>
                <div class="search-wrap">
                    <label for="inputCariJadwal" class="sr-only">Cari rute, kecamatan, atau hari</label>
                    <input type="search" id="inputCariJadwal" class="search-input" placeholder="Cari nama rute atau kecamatan..." autocomplete="off">
                </div>
            </div>

            <div class="day-tabs" id="dayTabs" role="tablist" aria-label="Filter Hari Operasional">
                <button type="button" class="day-tab is-active" data-day="Semua" role="tab" aria-selected="true">Semua Hari</button>
                <button type="button" class="day-tab" data-day="Senin" role="tab" aria-selected="false">Senin</button>
                <button type="button" class="day-tab" data-day="Selasa" role="tab" aria-selected="false">Selasa</button>
                <button type="button" class="day-tab" data-day="Rabu" role="tab" aria-selected="false">Rabu</button>
                <button type="button" class="day-tab" data-day="Kamis" role="tab" aria-selected="false">Kamis</button>
                <button type="button" class="day-tab" data-day="Jumat" role="tab" aria-selected="false">Jumat</button>
                <button type="button" class="day-tab" data-day="Sabtu" role="tab" aria-selected="false">Sabtu</button>
                <button type="button" class="day-tab" data-day="Minggu" role="tab" aria-selected="false">Minggu</button>
            </div>

            <p class="jadwal-hint">Klik kartu jadwal untuk menampilkan rute perjalanan truk di peta.</p>
            <div id="daftarJadwalRute" class="jadwal-list"></div>
        </section>

        <section class="panel-card" aria-labelledby="headingPeta">
            <div class="panel-card__head">
                <div>
                    <p class="eyebrow">Peta Operasional</p>
                    <h2 id="headingPeta">Peta Rute &amp; Titik Angkut</h2>
                </div>
                <div class="search-wrap"></div>
            </div>

            <div class="map-layout map-layout--full">
                <div class="map-wrap">
                    <div id="petaPublik" class="peta-publik" aria-label="Peta rute pengangkutan sampah"></div>
                    <div class="map-legend" aria-label="Legenda peta">
                        <span><i class="legend-dot legend-dot--tps"></i>TPS/Pool</span>
                        <span><i class="legend-dot legend-dot--tpa"></i>TPA</span>
                        <span><i class="legend-line"></i>Jalur rute</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="panel-card" aria-labelledby="headingCakupan">
            <div class="panel-card__head">
                <div>
                    <p class="eyebrow">Pencarian Cepat Wilayah</p>
                    <h2 id="headingCakupan">Cek Cakupan per Kecamatan &amp; Desa</h2>
                </div>
                <div class="search-wrap">
                    <label for="inputCariKecamatan" class="sr-only">Cari kecamatan atau desa</label>
                    <input type="search" id="inputCariKecamatan" class="search-input" placeholder="Cari nama kecamatan atau desa..." autocomplete="off">
                </div>
            </div>

            <div id="daftarKecamatan" class="wilayah-grid"></div>
        </section>

        <section class="info-grid">
            <article class="panel-card">
                <h3>Panduan Pemilahan Sampah Warga</h3>
                <ul class="clean-list">
                    <li><strong>Sampah Organik:</strong> Sisa makanan, daun, dan bahan alami dipisah dalam wadah tertutup.</li>
                    <li><strong>Sampah Anorganik:</strong> Botol plastik, kaleng, kardus, dan kemasan bersih dipilah untuk daur ulang.</li>
                    <li><strong>Sampah Residu / B3 Rumah Tangga:</strong> Dikemas aman agar tidak tercecer saat proses pengangkutan.</li>
                </ul>
            </article>

            <article class="panel-card">
                <h3>Imbauan Layanan di Titik Angkut</h3>
                <ul class="clean-list">
                    <li>Keluarkan sampah sesuai jadwal hari &amp; rute agar tidak menumpuk di titik kumpul/TPS.</li>
                    <li>Pastikan kantong sampah terikat rapat guna mengurangi bau dan mencegah ceceran air lindi.</li>
                    <li>Dukung kebersihan lingkungan sekitar dengan tidak membuang sampah ke saluran air atau sungai.</li>
                </ul>
            </article>
        </section>
    </main>

    <footer class="publik-footer">
        <div class="container publik-footer__inner">
            <p>Dinas Lingkungan Hidup Kabupaten Majalengka - Portal Informasi Publik</p>
            <span>Data ringkasan layanan persampahan</span>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/publik.js') }}"></script>
</body>
</html>