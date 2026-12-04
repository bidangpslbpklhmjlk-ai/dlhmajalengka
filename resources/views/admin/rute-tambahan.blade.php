<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rute Tambahan - DLH Kab. Majalengka</title>
    <!-- CSS Utama & Khusus Rute Tambahan -->
    <link rel="stylesheet" href="{{ asset('css/armada.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rute-tambahan.css') }}">
</head>
<body>
    @include('admin.sidebar', ['aktif' => 'rute-tambahan'])

    <!-- Area Konten Utama -->
    <main class="main-wrapper">
        <header class="topbar">
            <div>
                <h1>Rute Tambahan</h1>
                <p>Penanganan armada bermasalah: rute terdampak nonaktif otomatis dan dapat dicover armada lain</p>
            </div>
        </header>

        <section class="content">
            <div class="notifikasi" id="notifikasi" hidden></div>

            <!-- Kartu Ringkasan -->
            <div class="kpi-container">
                <div class="kpi-card border-red">
                    <span class="kpi-title">Armada Bermasalah</span>
                    <h3 id="statArmadaBermasalah" class="text-red">0</h3>
                    <small>Gangguan yang sedang berlangsung</small>
                </div>
                <div class="kpi-card">
                    <span class="kpi-title">Rute Terdampak</span>
                    <h3 id="statRuteTerdampak">0</h3>
                    <small>Rute nonaktif otomatis</small>
                </div>
                <div class="kpi-card border-accent">
                    <span class="kpi-title">Sudah Dicover</span>
                    <h3 id="statSudahDicover" class="text-accent">0</h3>
                    <small>Rute berjalan dengan armada pengganti</small>
                </div>
                <div class="kpi-card border-blue">
                    <span class="kpi-title">Belum Dicover</span>
                    <h3 id="statBelumDicover" class="text-blue">0</h3>
                    <small>Rute yang masih perlu pengganti</small>
                </div>
            </div>

            <!-- Rute Terdampak -->
            <div class="panel">
                <div class="panel-judul">
                    <h3>Rute Terdampak</h3>
                    <small>Rute dari armada yang sedang bermasalah. Pilih armada pengganti agar rute tetap berjalan.</small>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Rute</th>
                                <th>Armada Asal</th>
                                <th>Jadwal</th>
                                <th>Status</th>
                                <th>Armada Pengganti</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelTerdampakBody">
                            <!-- Di-render dinamis oleh public/js/rute-tambahan.js -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Gangguan Armada -->
            <div class="panel" style="margin-top: 1.25rem;">
                <div class="toolbar">
                    <div class="filters">
                        <select id="filterStatusGangguan">
                            <option value="ALL">Semua Status</option>
                            <option value="Berlangsung">Berlangsung</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="toolbar-aksi">
                        <button class="btn btn-secondary" id="btnEksporGangguan">Ekspor Excel</button>
                        <button class="btn btn-primary" id="btnLaporGangguan">Laporkan Gangguan</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Armada</th>
                                <th>Jenis Kendaraan</th>
                                <th>Jenis Gangguan</th>
                                <th>Rute Terdampak</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tabelGangguanBody">
                            <!-- Di-render dinamis oleh public/js/rute-tambahan.js -->
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    <!-- Modal: Laporkan Gangguan Armada -->
    <div class="modal-overlay" id="modalGangguan">
        <div class="modal-card" style="max-width: 560px;">
            <div class="modal-header">
                <h3>Laporkan Gangguan Armada</h3>
                <button class="btn-close" id="btnTutupGangguan" type="button">&times;</button>
            </div>

            <form id="formGangguan">
                <div class="modal-body-rt">
                    <div class="form-group">
                        <label for="armadaGangguan">Armada</label>
                        <select id="armadaGangguan" required></select>
                    </div>

                                        <div class="form-row">
                        <div class="form-group">
                            <label for="jenisGangguan">Jenis Gangguan</label>
                            <select id="jenisGangguan" required>
                                <option value="" selected disabled hidden>Pilih Jenis Gangguan</option>
                                <option value="Kecelakaan">Kecelakaan</option>
                                <option value="Rusak / Mogok">Rusak / Mogok</option>
                                <option value="Perawatan">Perawatan</option>
                                <option value="Tidak Aktif">Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="kategoriPenyebab">Kategori Penyebab</label>
                            <select id="kategoriPenyebab">
                                <option value="">- Pilih Kategori -</option>
                                <option value="Mogok">Mogok</option>
                                <option value="Ban bocor">Ban bocor</option>
                                <option value="Kecelakaan">Kecelakaan</option>
                                <option value="Cuaca/Jalan">Cuaca/Jalan</option>
                                <option value="Sakit">Sakit</option>
                                <option value="Perawatan">Perawatan</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggalGangguan">Tanggal Kejadian</label>
                            <input type="date" id="tanggalGangguan" required>
                        </div>
                        <div class="form-group">
                            <label for="waktuMulaiGangguan">Waktu Mulai</label>
                            <input type="time" id="waktuMulaiGangguan">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="waktuSelesaiGangguan">Waktu Selesai (opsional)</label>
                            <input type="time" id="waktuSelesaiGangguan">
                        </div>
                        <div class="form-group">
                            <label for="statusPersetujuanCover">Status Persetujuan Cover</label>
                            <select id="statusPersetujuanCover">
                                <option value="">-</option>
                                <option value="Pending">Pending</option>
                                <option value="Disetujui">Disetujui</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="lokasiKejadianGangguan">Lokasi Kejadian</label>
                        <input type="text" id="lokasiKejadianGangguan" maxlength="255" placeholder="Contoh: Jl. Raya Cigasong">
                    </div>

                    <div class="form-group">
                        <label for="keteranganGangguan">Keterangan (opsional)</label>
                        <textarea id="keteranganGangguan" rows="2" placeholder="Contoh: Tabrakan, bak penyok"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="fotoBuktiGangguan">Foto Bukti (opsional)</label>
                        <input type="file" id="fotoBuktiGangguan" accept="image/*">
                        <img id="previewFotoGangguan" alt="Preview bukti" style="display:none;max-width:140px;margin-top:.5rem;border-radius:8px;border:1px solid #cbd5e1;">
                    </div>

                    <div class="kotak-info" id="dampakPreview">Pilih armada untuk melihat rute yang terdampak.</div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnBatalGangguan">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Gangguan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Pilih Armada Pengganti (Cover) -->
    <div class="modal-overlay" id="modalCover">
        <div class="modal-card" style="max-width: 560px;">
            <div class="modal-header">
                <h3 id="judulModalCover">Pilih Armada Pengganti</h3>
                <button class="btn-close" id="btnTutupCover" type="button">&times;</button>
            </div>

            <form id="formCover">
                <input type="hidden" id="coverRuteId">
                <div class="modal-body-rt">
                    <div class="kotak-info" id="infoRuteCover"></div>

                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="penggantiCover">Armada Pengganti</label>
                        <select id="penggantiCover" required></select>
                    </div>
                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="coverSupirPengganti">Supir Pengganti</label>
                        <select id="coverSupirPengganti" required></select>
                    </div>

                    <div class="kotak-info" id="detailPengganti" hidden></div>

                    <div class="form-group" style="margin-top: 1rem;">
                        <label for="catatanCover">Catatan (opsional)</label>
                        <textarea id="catatanCover" rows="2" placeholder="Contoh: Berangkat dari pool pukul 05.30"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnBatalCover">Batal</button>
                    <button type="submit" class="btn btn-primary">Tunjuk Pengganti</button>
                </div>
            </form>
        </div>
    </div>

    <script src="{{ asset('js/api.js') }}"></script>
    <script src="{{ asset('js/pembuat-xlsx.js') }}"></script>
    <script src="{{ asset('js/rute-data.js') }}"></script>
    <script src="{{ asset('js/gangguan-data.js') }}"></script>
    <script src="{{ asset('js/rute-tambahan.js') }}"></script>
</body>
</html>
