<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lokasi Angkut - DLH Kab. Majalengka</title>
    <!-- Leaflet CSS untuk Peta GIS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- CSS Utama & Khusus Lokasi -->
    <link rel="stylesheet" href="{{ asset('css/armada.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/lokasi.css') }}">
</head>
<body>
    @include('admin.sidebar', ['aktif' => 'lokasi'])

    <!-- Area Konten Utama -->
    <main class="main-wrapper">
        <header class="topbar">
            <div>
                <h1>Lokasi Angkut</h1>
                <p>Kelola titik Pool, TPS, dan TPA yang menjadi pilihan pada rute pengangkutan</p>
            </div>
        </header>

        <section class="content">
            <!-- Kartu Ringkasan -->
            <div class="kpi-container">
                <div class="kpi-card">
                    <span class="kpi-title">Total Titik Lokasi</span>
                    <h3 id="statTotalLokasi">0</h3>
                    <small>Pool, TPS, dan TPA terdaftar</small>
                </div>
                <div class="kpi-card border-accent">
                    <span class="kpi-title">Total TPS</span>
                    <h3 id="statTps" class="text-accent">0</h3>
                    <small>Titik pengambilan sampah</small>
                </div>
                <div class="kpi-card border-blue">
                    <span class="kpi-title">Kecamatan Terlayani</span>
                    <h3 id="statKecamatan" class="text-blue">0</h3>
                    <small>Berdasarkan lokasi TPS</small>
                </div>
                <div class="kpi-card border-red">
                    <span class="kpi-title">TPS Belum Masuk Rute</span>
                    <h3 id="statBelumDipakai" class="text-red">0</h3>
                    <small>TPS yang belum dilayani rute</small>
                </div>
            </div>

            <!-- Peta Sebaran Lokasi -->
            <div class="panel">
                <div class="lokasi-panel-header">
                    <div>
                        <h3>Peta Sebaran Lokasi</h3>
                        <small>Peta mengikuti pencarian dan filter pada tabel di bawah</small>
                    </div>
                    <div class="legenda-lokasi">
                        <span><i class="dot dot-tps"></i> TPS</span>
                        <span><i class="dot dot-tpa"></i> TPA</span>
                        <span><i class="dot dot-pool"></i> Pool Armada</span>
                    </div>
                </div>
                <div id="petaLokasi"></div>
            </div>

            <!-- Tabel Lokasi -->
            <div class="panel" style="margin-top: 1.25rem;">
                <div class="toolbar">
                    <div class="filters">
                        <input type="text" id="searchLokasi" placeholder="Cari nama lokasi, kode, kecamatan, atau desa..." autocomplete="off">
                        <select id="filterTipe">
                            <option value="ALL">Semua Tipe</option>
                            <option value="TPS">TPS</option>
                            <option value="TPA">TPA</option>
                            <option value="POOL">Pool Armada</option>
                        </select>
                    </div>
                    <div class="toolbar-aksi">
                        <button class="btn btn-secondary" id="btnEksporExcel">Ekspor Excel</button>
                        <button class="btn btn-primary" id="btnTambahLokasi">Tambah Lokasi Baru</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Lokasi</th>
                                <th>Tipe</th>
                                <th>Kecamatan / Desa</th>
                                <th>Koordinat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelLokasiBody">
                            <!-- Di-render dinamis oleh public/js/lokasi.js -->
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <!-- Modal Form Tambah / Edit Lokasi -->
    <div class="modal-overlay" id="modalLokasi">
        <div class="modal-card" style="max-width: 840px;">
            <div class="modal-header">
                <h3 id="modalLokasiTitle">Tambah Lokasi Angkut Baru</h3>
                <button class="btn-close" id="btnTutupModalLokasi" type="button">&times;</button>
            </div>

            <form id="formLokasi">
                <input type="hidden" id="lokasiId">

                <div class="modal-body-lokasi">
                    <div class="lokasi-form-grid">
                        <!-- Kolom Kiri: Data Lokasi -->
                        <div class="lokasi-fields">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="tipeLokasi">Tipe Lokasi</label>
                                    <select id="tipeLokasi" required>
                                        <option value="" selected disabled hidden>Pilih Tipe</option>
                                        <option value="TPS">TPS (Titik Pengambilan)</option>
                                        <option value="TPA">TPA (Pembuangan Akhir)</option>
                                        <option value="POOL">Pool Armada</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="kodeLokasi">Kode Lokasi</label>
                                    <input type="text" id="kodeLokasi" required maxlength="20" placeholder="Contoh: TPS-10" autocomplete="off">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="namaLokasi">Nama Lokasi</label>
                                <input type="text" id="namaLokasi" required placeholder="Contoh: TPS Pasar Maja">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="kecLokasi">Kecamatan</label>
                                    <select id="kecLokasi" required></select>
                                </div>
                                <div class="form-group">
                                    <label for="desaLokasi">Desa / Kelurahan</label>
                                    <select id="desaLokasi" required disabled></select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="alamatLokasi">Alamat / Patokan (opsional)</label>
                                <input type="text" id="alamatLokasi" placeholder="Contoh: Depan pasar, sebelah terminal">
                            </div>

                        </div>

                        <!-- Kolom Kanan: Pilih Titik di Peta -->
                        <div class="lokasi-peta-box">
                            <label>Titik Koordinat</label>
                            <div id="petaMini"></div>
                            <small>Klik peta atau geser pin untuk menentukan posisi.</small>

                            <div class="form-row" style="margin-top: 0.6rem;">
                                <div class="form-group">
                                    <label for="latLokasi">Latitude</label>
                                    <input type="text" id="latLokasi" required inputmode="decimal" placeholder="-6.836100" autocomplete="off">
                                </div>
                                <div class="form-group">
                                    <label for="lngLokasi">Longitude</label>
                                    <input type="text" id="lngLokasi" required inputmode="decimal" placeholder="108.242200" autocomplete="off">
                                </div>
                            </div>

                            <button type="button" class="btn btn-secondary btn-sm" id="btnLokasiSaya">Gunakan Lokasi Saya</button>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnBatalLokasi">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Lokasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Leaflet JS & Script Lokasi -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="{{ asset('js/api.js') }}"></script>
    <script src="{{ asset('js/rute-data.js') }}"></script>
    <script src="{{ asset('js/lokasi-data.js') }}"></script>
    <script src="{{ asset('js/pembuat-xlsx.js') }}"></script>
    <script src="{{ asset('js/lokasi.js') }}"></script>
</body>
</html>
