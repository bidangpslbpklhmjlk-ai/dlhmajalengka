<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Armada</title>
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f4f7fb; color: #263445; }.main { margin-left: 240px; padding: 30px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; gap: 15px; }
        .header h1 { font-size: 25px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 3px 12px rgba(0,0,0,.05); margin-bottom: 25px; }
        .card h3 { margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px; }
        .form-group label { display: block; margin-bottom: 8px; font-size: 14px; font-weight: bold; }
        input, select { width: 100%; padding: 12px; border: 1px solid #d5deea; border-radius: 7px; outline: none; }
        input:focus, select:focus { border-color: #2865ad; }
        button { border: none; padding: 10px 16px; border-radius: 7px; cursor: pointer; font-weight: bold; }
        .btn-primary { background: #2563a9; color: white; }
        .btn-success { background: #16845b; color: white; }
        .btn-warning { background: #e9a526; color: white; }
        .btn-danger { background: #dc4545; color: white; }
        .btn-secondary { background: #e5eaf1; color: #34445a; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 900px; }
        th, td { text-align: left; padding: 15px 12px; border-bottom: 1px solid #e8edf3; font-size: 14px; vertical-align: top; }
        th { background: #f1f5fa; color: #34445a; }
        .message { padding: 12px; margin-bottom: 18px; border-radius: 7px; display: none; }
        .message.success { background: #d9f5e7; color: #12633e; }
        .message.error { background: #ffe1e1; color: #a52828; }
        .form-actions { margin-top: 20px; display: flex; gap: 10px; }
        @media(max-width: 768px) {
            .main { margin-left: 0; padding: 18px; }
            .form-grid { grid-template-columns: 1fr; }
            .header { align-items: flex-start; flex-direction: column; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h2>Admin Armada</h2>
        <a href="{{ route('armada.index') }}">Dashboard Armada</a>
        <a href="{{ route('admin.kendaraan') }}" class="active">Data Armada</a>
    </aside>

    <main class="main">
        <div class="header">
            <h1>Data Armada</h1>
        </div>

        <div id="message" class="message"></div>

        <div class="card">
            <h3 id="formTitle">Tambah Armada</h3>
            <form id="kendaraanForm">
                <input type="hidden" id="armadaId">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="kodeArmada">Kode Armada</label>
                        <input type="text" id="kodeArmada" placeholder="Contoh: A-001" required>
                    </div>
                    <div class="form-group">
                        <label for="namaArmada">Nama Armada</label>
                        <input type="text" id="namaArmada" placeholder="Contoh: Armada Utara 01" required>
                    </div>
                    <div class="form-group">
                        <label for="noPolisi">Nomor Polisi</label>
                        <input type="text" id="noPolisi" placeholder="Contoh: E 1234 AB" required>
                    </div>
                    <div class="form-group">
                        <label for="jenisTruk">Jenis Truk</label>
                        <select id="jenisTruk" required>
                            <option value="">Pilih Jenis</option>
                            <option value="Dump Truck">Dump Truck</option>
                            <option value="Amroll">Amroll</option>
                            <option value="Compactor">Compactor</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="namaSopir">Nama Sopir</label>
                        <input type="text" id="namaSopir" placeholder="Contoh: Budi" required>
                    </div>
                    <div class="form-group">
                        <label for="kontakSopir">Kontak Sopir</label>
                        <input type="text" id="kontakSopir" placeholder="Contoh: 08123456789">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn-primary" id="submitBtn">Simpan Armada</button>
                    <button type="button" class="btn-secondary" onclick="resetForm()">Batal</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3>Daftar Armada</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Armada</th>
                            <th>No Polisi</th>
                            <th>Jenis Truk</th>
                            <th>Nama Sopir</th>
                            <th>Kontak</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="kendaraanTable">
                        <tr><td colspan="8">Memuat data...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        const API_URL = '/api/armada';
        const form = document.getElementById('kendaraanForm');
        const table = document.getElementById('kendaraanTable');
        const message = document.getElementById('message');

        function showMessage(text, type = 'success') {
            message.textContent = text;
            message.className = 'message ' + type;
            message.style.display = 'block';
            setTimeout(() => { message.style.display = 'none'; }, 3000);
        }

        function rowId(item) {
            return item._id || item.id || '';
        }

        function escapeHTML(str) {
            return String(str ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        }

        async function loadKendaraan() {
            try {
                const response = await fetch(API_URL, { headers: { 'Accept': 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Gagal mengambil data');

                table.innerHTML = '';
                if (!result.data.length) {
                    table.innerHTML = '<tr><td colspan="8" style="text-align:center">Belum ada data armada</td></tr>';
                    return;
                }

                result.data.forEach((item, index) => {
                    const id = rowId(item);
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${index + 1}</td>
                        <td>${escapeHTML(item.id)}</td>
                        <td>${escapeHTML(item.namaArmada)}</td>
                        <td>${escapeHTML(item.noPolisi)}</td>
                        <td>${escapeHTML(item.jenisTruk)}</td>
                        <td>${escapeHTML(item.namaSopir)}</td>
                        <td>${escapeHTML(item.kontakSopir)}</td>
                        <td class="actions">
                            <button class="btn-success" data-action="detail" data-id="${escapeHTML(id)}">Detail</button>
                            <button class="btn-warning" data-action="edit" data-id="${escapeHTML(id)}">Edit</button>
                            <button class="btn-danger" data-action="hapus" data-id="${escapeHTML(id)}">Hapus</button>
                        </td>`;
                    table.appendChild(tr);
                });
            } catch (error) {
                table.innerHTML = `<tr><td colspan="8">${escapeHTML(error.message)}</td></tr>`;
            }
        }

        table.addEventListener('click', (e) => {
            const btn = e.target.closest('button[data-action]');
            if (!btn) return;
            const { action, id } = btn.dataset;
            if (action === 'detail') detailKendaraan(id);
            if (action === 'edit') editKendaraan(id);
            if (action === 'hapus') hapusKendaraan(id);
        });

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const id = document.getElementById('armadaId').value;
            const data = {
                id: document.getElementById('kodeArmada').value.trim(),
                namaArmada: document.getElementById('namaArmada').value.trim(),
                noPolisi: document.getElementById('noPolisi').value.trim(),
                jenisTruk: document.getElementById('jenisTruk').value,
                namaSopir: document.getElementById('namaSopir').value.trim(),
                kontakSopir: document.getElementById('kontakSopir').value.trim(),
            };

            try {
                const response = await fetch(id ? `${API_URL}/${encodeURIComponent(id)}` : API_URL, {
                    method: id ? 'PUT' : 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Gagal menyimpan data');
                showMessage(result.message || 'Data berhasil disimpan');
                resetForm();
                loadKendaraan();
            } catch (error) {
                showMessage(error.message, 'error');
            }
        });

        async function editKendaraan(id) {
            try {
                const response = await fetch(`${API_URL}/${encodeURIComponent(id)}`, { headers: { 'Accept': 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Data tidak ditemukan');
                const item = result.data;
                document.getElementById('armadaId').value = rowId(item);
                document.getElementById('kodeArmada').value = item.id || '';
                document.getElementById('namaArmada').value = item.namaArmada || '';
                document.getElementById('noPolisi').value = item.noPolisi || '';
                document.getElementById('jenisTruk').value = item.jenisTruk || '';
                document.getElementById('namaSopir').value = item.namaSopir || '';
                document.getElementById('kontakSopir').value = item.kontakSopir || '';
                document.getElementById('formTitle').textContent = 'Edit Armada';
                document.getElementById('submitBtn').textContent = 'Perbarui Armada';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } catch (error) {
                showMessage(error.message, 'error');
            }
        }

        async function detailKendaraan(id) {
            try {
                const response = await fetch(`${API_URL}/${encodeURIComponent(id)}`, { headers: { 'Accept': 'application/json' } });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Data tidak ditemukan');
                const item = result.data;
                alert(
                    'DETAIL ARMADA\n\n' +
                    'Kode: ' + (item.id || '-') + '\n' +
                    'Nama Armada: ' + (item.namaArmada || '-') + '\n' +
                    'No Polisi: ' + (item.noPolisi || '-') + '\n' +
                    'Jenis Truk: ' + (item.jenisTruk || '-') + '\n' +
                    'Nama Sopir: ' + (item.namaSopir || '-') + '\n' +
                    'Kontak: ' + (item.kontakSopir || '-')
                );
            } catch (error) {
                showMessage(error.message, 'error');
            }
        }

        async function hapusKendaraan(id) {
            if (!confirm('Apakah Anda yakin ingin menghapus armada ini?')) return;
            try {
                const response = await fetch(`${API_URL}/${encodeURIComponent(id)}`, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json' }
                });
                const result = await response.json();
                if (!response.ok || !result.success) throw new Error(result.message || 'Gagal menghapus data');
                showMessage(result.message || 'Data berhasil dihapus');
                loadKendaraan();
            } catch (error) {
                showMessage(error.message, 'error');
            }
        }

        function resetForm() {
            form.reset();
            document.getElementById('armadaId').value = '';
            document.getElementById('formTitle').textContent = 'Tambah Armada';
            document.getElementById('submitBtn').textContent = 'Simpan Armada';
        }

        loadKendaraan();
    </script>
</body>
</html>
