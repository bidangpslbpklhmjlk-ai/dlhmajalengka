<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rute Pengangkutan - DLH Kab. Majalengka</title>
    <!-- Leaflet CSS untuk Peta GIS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- CSS Utama & Khusus Rute -->
    <link rel="stylesheet" href="{{ asset('css/armada.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rute.css') }}">
</head>
<body>
    @include('admin.sidebar', ['aktif' => 'rute'])

    <!-- Area Konten Utama -->
    <main class="main-wrapper">
        <header class="topbar">
            <div>
                <h1>Peta Jalur & Rute Pengangkutan Sampah</h1>
                <p>Pemantauan rute pengambilan sampah</p>
            </div>
        </header>

        <section class="content">
            <!-- Kartu Ringkasan (KPI Rute) -->
            <div class="kpi-container">
                <div class="kpi-card">
                    <span class="kpi-title">Total Rute Terdaftar</span>
                    <h3 id="statTotalRute">0</h3>
                    <small>Jalur pengangkutan wilayah</small>
                </div>
                <div class="kpi-card border-blue">
                    <span class="kpi-title">Titik TPS Terlayani</span>
                    <h3 id="statTotalTps" class="text-blue">0</h3>
                    <small>Tersebar di Kab. Majalengka</small>
                </div>
                <div class="kpi-card border-red">
                    <span class="kpi-title">Total Jarak Tempuh</span>
                    <h3 id="statTotalJarak" class="text-red">0 KM</h3>
                    <small>Akumulasi jarak jalan raya</small>
                </div>
                <div class="kpi-card">
                    <span class="kpi-title">Total Ritasi</span>
                    <h3 id="statTotalRitasi">0</h3>
                    <small>Patokan kunjungan TPA Heuleut</small>
                </div>
            </div>

            <!-- Layout Utama: Peta GIS (Kiri) & Daftar Rute (Kanan) -->
            <div class="rute-grid">
                <!-- Kolom Kiri: Peta Interaktif -->
                <div class="panel map-panel">
                    <div class="panel-header">
                        <div>
                            <h3>Peta GIS Jalur Armada Majalengka</h3>
                        </div>
                        <button class="btn btn-secondary btn-sm" id="btnResetPeta">Tampilkan Semua Jalur</button>
                    </div>

                    <div id="map"></div>

                    <!-- Legenda Peta -->
                    <div class="map-legend">
                        <span><i class="dot dot-tps"></i> Titik Pemberhentian TPS</span>
                        <span><i class="dot dot-tpa"></i> TPA Heuleut (Tujuan Akhir)</span>
                        <span><i class="line-sample"></i> Jalur Jalan Raya Truk</span>
                    </div>
                </div>

                <!-- Kolom Kanan: Daftar & Kontrol Rute -->
                <div class="panel list-panel">
                    <div class="panel-header">
                        <div>
                            <h3>Daftar Rute & Penugasan</h3>
                        </div>
                        <button class="btn btn-primary btn-sm" id="btnTambahRute">Buat Rute Baru</button>
                    </div>

                    <!-- Filter Pencarian Rute -->
                    <div class="rute-filter">
                        <div class="search-box">
                            <input type="text" id="searchRute" placeholder="Cari kode rute atau plat nomor..." autocomplete="off" aria-autocomplete="list" aria-controls="saranPencarian">
                            <ul id="saranPencarian" class="search-suggest" role="listbox" hidden></ul>
                        </div>
                    </div>

                    <!-- Daftar Kartu Rute -->
                    <div class="rute-card-list" id="ruteListContainer">
                        <!-- Di-render dinamis oleh public/js/rute.js -->
                    </div>
                </div>
            </div>

            <!-- Jadwal Rotasi 2 Minggu: Armada x 14 Hari -->
            <div class="panel jadwal-panel">
                <div class="panel-header">
                    <div>
                        <h3>Jadwal Rotasi 2 Minggu</h3>
                    </div>
                    <div class="jadwal-kontrol">
                        <div class="search-box jadwal-cari">
                            <input type="text" id="cariJadwal" placeholder="Cari plat nomor..." autocomplete="off" aria-autocomplete="list" aria-controls="saranJadwal">
                            <ul id="saranJadwal" class="search-suggest" role="listbox" hidden></ul>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" id="btnEksporJadwal">Ekspor Excel</button>
                    </div>
                </div>

                <div class="jadwal-scroll">
                    <table class="jadwal-table" id="tabelJadwal"></table>
                </div>
            </div>
        </section>
    </main>

    <!-- Modal Form Tambah / Edit Rute Pengangkutan -->
    <div class="modal-overlay" id="modalRute">
        <div class="modal-card" style="max-width: 680px;">
            <div class="modal-header">
                <h3 id="modalRuteTitle">Buat Rute Pengangkutan Baru</h3>
                <button class="btn-close" id="btnTutupModalRute" type="button" aria-label="Tutup">&times;</button>
            </div>

            <form id="formRute">
                <input type="hidden" id="ruteId">

                <div class="modal-body-rute">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="kodeRute">Kode Rute</label>
                            <input type="text" id="kodeRute" required placeholder="Contoh: RT-MJL-04">
                        </div>
                        <div class="form-group">
                            <label for="namaRute">Nama Jalur / Wilayah Rute</label>
                            <input type="text" id="namaRute" required placeholder="Contoh: Jalur Rajagaluh - Sindangwangi">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="supirRute">Pilih Supir</label>
                            <select id="supirRute" required>
                                <option value="">-- Pilih Supir --</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="jenisTrukRute">Pilih Jenis Truk</label>
                            <select id="jenisTrukRute" required>
                                <option value="">-- Pilih Jenis Truk --</option>
                                <option value="Dump Truck">Dump Truck</option>
                                <option value="Compactor Truck">Compactor Truck</option>
                                <option value="Armroll Truck">Armroll Truck</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row" style="grid-template-columns: 1fr;">
                        <div class="form-group">
                            <label for="kendaraanRute">Pilih Kendaraan (Kode / Merk / Nomor Polisi)</label>
                            <select id="kendaraanRute" required>
                                <option value="">-- Pilih Jenis Truk dulu --</option>
                            </select>
                        </div>
                    </div>

                    <!-- Jadwal Tugas: rotasi 2 minggu (dropdown Minggu + Hari) -->
                    <div class="form-group" style="margin-bottom: 1rem;">
                        <div class="waypoint-header">
                            <div>
                                <label style="margin-bottom:0;">Jadwal Tugas (Rotasi 2 Minggu)</label>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" id="btnTambahJadwal">Tambah Jadwal</button>
                        </div>

                        <div class="dropdown-route-list" id="jadwalContainer">
                            <!-- Baris jadwal (Minggu + Hari) di-generate oleh public/js/rute.js -->
                        </div>
                    </div>

                    <!-- Pemilih Urutan Titik Rute via Dropdown (Sistem Ritasi) -->
                    <div class="form-group">
                        <div class="waypoint-header">
                            <div>
                                <label style="margin-bottom:0;">Urutan Titik Rute & Ritasi Armada</label>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" id="btnTambahDropdownTps">Tambah Titik Rute</button>
                        </div>

                        <div class="dropdown-route-list" id="dropdownTpsContainer">
                            <!-- Dropdown titik rute & TPA Heuleut di-generate oleh public/js/rute.js -->
                        </div>
                    </div>

                    <!-- Kalkulasi Jarak Otomatis -->
                    <div class="form-row" style="margin-top: 0.9rem;">
                        <div class="form-group">
                            <label for="estimasiJarak">Estimasi Jarak & Waktu (Dihitung Otomatis)</label>
                            <div class="auto-distance-box">
                                <input type="text" id="estimasiJarakDisplay" readonly value="Menghitung rute...">
                                <input type="hidden" id="estimasiJarak" value="0">
                                <input type="hidden" id="estimasiMenit" value="0">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="ritasiRute">Ritasi</label>
                            <input type="text" id="ritasiRute" readonly value="0">
                            <small id="ritasiInfo" style="display:block; margin-top:0.35rem; color:#64748b;">Dihitung dari jumlah kunjungan ke TPA Heuleut.</small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnBatalRute">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Rute</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Leaflet JS & Script Rute -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/api.js') }}"></script>
    <script src="{{ asset('js/lokasi-data.js') }}"></script>
    <script src="{{ asset('js/pembuat-xlsx.js') }}"></script>
    <script src="{{ asset('js/rute-data.js') }}"></script>
    <script src="{{ asset('js/gangguan-data.js') }}"></script>
    <script src="{{ asset('js/rute.js') }}"></script>
</body>
</html>
