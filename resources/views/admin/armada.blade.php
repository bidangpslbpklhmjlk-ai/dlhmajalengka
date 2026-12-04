<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Armada - DLH Kab. Majalengka</title>
    <link rel="stylesheet" href="{{ asset('css/armada.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <style>
        .armada-tabs { display:flex; gap:.6rem; margin-bottom:1rem; }
        .tab-btn { padding:.7rem 1rem; border:1px solid var(--dlh-green-border); background:#fff; color:var(--text-secondary); border-radius:8px; font-weight:600; cursor:pointer; }
        .tab-btn.active { background:var(--dlh-green-light); color:var(--dlh-dark); border-color:var(--dlh-green); }
        .tab-panel { display:none; }
        .tab-panel.active { display:block; }
        .section-title { font-size:1rem; font-weight:700; color:var(--text-primary); margin-bottom:1rem; }
        .grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        .grid-3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem; }
        .field { display:flex; flex-direction:column; gap:.45rem; }
        .field label { font-size:.85rem; font-weight:600; color:var(--text-secondary); }
        .field input, .field textarea { width:100%; padding:.8rem .9rem; border:1px solid var(--border-color); border-radius:8px; font-size:.95rem; outline:none; }
        .field input:focus, .field textarea:focus { border-color:var(--dlh-green); }
        .field textarea { resize:vertical; min-height:90px; }
        .form-actions { display:flex; justify-content:flex-end; gap:.6rem; margin-top:1rem; padding-top:1rem; border-top:1px solid var(--border-color); }
        .table-wrap { overflow-x:auto; }
        .data-table { width:100%; border-collapse:collapse; min-width:760px; }
        .data-table th, .data-table td { padding:.9rem .8rem; border-bottom:1px solid var(--border-color); text-align:left; font-size:.92rem; vertical-align:top; }
        .data-table th { background:#f8fbff; color:var(--text-secondary); font-size:.8rem; text-transform:uppercase; letter-spacing:.03em; }
        .avatar { width:44px; height:44px; border-radius:8px; object-fit:cover; background:#f1f5f9; border:1px solid #cbd5e1; display:block; }
        .avatar-frame { width:44px; height:44px; border-radius:8px; background:#f8fafc; border:1px solid #cbd5e1; display:flex; align-items:center; justify-content:center; overflow:hidden; color:#94a3b8; }
        .avatar-frame svg { width:22px; height:22px; display:block; }
        .photo-preview { width:96px; height:96px; border-radius:10px; border:1px solid #cbd5e1; background:#f8fafc; object-fit:cover; display:block; }
        .photo-preview-frame { width:96px; height:96px; border-radius:10px; border:1px solid #cbd5e1; background:#f8fafc; display:flex; align-items:center; justify-content:center; color:#94a3b8; overflow:hidden; }
        .photo-preview-frame svg { width:40px; height:40px; display:block; }
        .cell-main { display:flex; gap:.75rem; align-items:center; }
        .muted { color:var(--text-secondary); font-size:.83rem; }
        .empty { text-align:center; color:var(--text-secondary); padding:2rem 1rem; }
        @media (max-width: 900px) { .grid-3 { grid-template-columns:1fr 1fr; } }
        @media (max-width: 700px) { .grid-2,.grid-3 { grid-template-columns:1fr; } .armada-tabs{flex-direction:column;} }
    </style>
</head>
<body>
    @include('admin.sidebar', ['aktif' => 'armada'])

    <main class="main-wrapper">
        <header class="topbar">
            <div>
                <h1>Data Supir & Kendaraan</h1>
                <p>Kelola data supir dan kendaraan operasional DLH Kabupaten Majalengka</p>
            </div>
        </header>

        <section class="content">
            <div class="kpi-container">
                <div class="kpi-card">
                    <span class="kpi-title">Total Supir</span>
                    <h3 id="statSupir">0</h3>
                    <small>Terdaftar di database</small>
                </div>
                <div class="kpi-card border-accent">
                    <span class="kpi-title">Total Kendaraan</span>
                    <h3 id="statKendaraan" class="text-accent">0</h3>
                    <small>Unit kendaraan terdaftar</small>
                </div>
                <div class="kpi-card border-blue">
                    <span class="kpi-title">Armada Operasional</span>
                    <h3 id="statArmada" class="text-blue">0</h3>
                    <small>Gabungan untuk rute & gangguan</small>
                </div>
            </div>

            <div class="armada-tabs">
                <button type="button" class="tab-btn active" data-tab="supir">Data Supir</button>
                <button type="button" class="tab-btn" data-tab="kendaraan">Data Kendaraan</button>
            </div>

            <div class="tab-panel active" id="panel-supir">
                <div class="panel">
                    <div class="section-title" id="judulFormSupir">Tambah Supir Baru</div>
                    <form id="formSupir">
                        <input type="hidden" id="supirId">
                        <div class="grid-3">
                            <div class="field"><label for="namaLengkap">Nama Lengkap <span style="color:#dc2626">*</span></label><input id="namaLengkap" required maxlength="150" placeholder="Nama lengkap supir"></div>
                            <div class="field"><label for="umur">Umur <span style="color:#dc2626">*</span></label><input id="umur" type="number" min="17" max="80" required placeholder="Contoh: 35"></div>
                            <div class="field"><label for="noHp">Nomor HP <span style="color:#dc2626">*</span></label><input id="noHp" required maxlength="30" inputmode="tel" placeholder="Contoh: 081234567890"></div>
                            <div class="field" style="grid-column:1/-1"><label for="alamat">Alamat <span style="color:#dc2626">*</span></label><textarea id="alamat" required maxlength="255" placeholder="Alamat lengkap supir"></textarea></div>
                            <div class="field"><label for="email">Email</label><input id="email" type="email" maxlength="150" placeholder="Opsional"></div>
                            <div class="field"><label for="fotoSupir">Upload Foto</label><input id="fotoSupir" type="file" accept="image/jpeg,image/png,image/webp"><small class="muted">Opsional. JPG/PNG/WEBP, maks 2MB.</small></div>
                            <div class="field"><label>Preview Foto</label><div id="previewSupir" class="photo-preview-frame" aria-label="Preview foto supir"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="M21 15l-5-5L5 21"></path></svg></div></div>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" id="btnBatalSupir">Batal</button>
                            <button type="submit" class="btn btn-primary" id="btnSimpanSupir">Simpan Supir</button>
                        </div>
                    </form>
                </div>

                <div class="panel" style="margin-top:1rem;">
                    <div class="toolbar"><div class="filters"><input id="cariSupir" placeholder="Cari nama, nomor HP, atau alamat supir..."></div></div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Supir</th><th>Umur</th><th>Alamat</th><th>Kontak</th><th>Aksi</th></tr></thead>
                            <tbody id="tabelSupir"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-panel" id="panel-kendaraan">
                <div class="panel">
                    <div class="section-title" id="judulFormKendaraan">Tambah Kendaraan Baru</div>
                    <form id="formKendaraan">
                        <input type="hidden" id="kendaraanId">
                        <div class="grid-3">
                            <div class="field"><label for="kodeKendaraan">Kode Kendaraan <span style="color:#dc2626">*</span></label><input id="kodeKendaraan" required maxlength="60" placeholder="Contoh: DT-01"></div>
                            <div class="field"><label for="noPolisi">Nomor Polisi <span style="color:#dc2626">*</span></label><input id="noPolisi" required maxlength="30" placeholder="Contoh: E 8102 V"></div>
                            <div class="field">
                                <label for="jenisKendaraan">Jenis Truk <span style="color:#dc2626">*</span></label>
                                <select id="jenisKendaraan" required>
                                    <option value="">-- Pilih Jenis Truk --</option>
                                    <option value="Dump Truck">Dump Truck</option>
                                    <option value="Compactor Truck">Compactor Truck</option>
                                    <option value="Armroll Truck">Armroll Truck</option>
                                </select>
                            </div>
                            <div class="field"><label for="merkKendaraan">Merk Kendaraan <span style="color:#dc2626">*</span></label><input id="merkKendaraan" required maxlength="120" placeholder="Contoh: Hino / Mitsubishi"></div>
                        </div>
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary" id="btnBatalKendaraan">Batal</button>
                            <button type="submit" class="btn btn-primary" id="btnSimpanKendaraan">Simpan Kendaraan</button>
                        </div>
                    </form>
                </div>

                <div class="panel" style="margin-top:1rem;">
                    <div class="toolbar"><div class="filters"><input id="cariKendaraan" placeholder="Cari kode, nomor polisi, jenis, atau merk kendaraan..."></div></div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Kode Kendaraan</th><th>Nomor Polisi</th><th>Jenis Truk</th><th>Merk</th><th>Aksi</th></tr></thead>
                            <tbody id="tabelKendaraan"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script src="{{ asset('js/api.js') }}"></script>
    <script src="{{ asset('js/rute-data.js') }}"></script>
    <script src="{{ asset('js/gangguan-data.js') }}"></script>
    <script src="{{ asset('js/armada.js') }}"></script>
</body>
</html>