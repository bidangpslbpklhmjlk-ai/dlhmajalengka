// File: public/js/armada.js
// Halaman Data Armada dirombak: kelola Supir dan Kendaraan (MongoDB), dan sinkronkan Armada operasional
// agar modul Rute/Gangguan/Cover tetap kompatibel (label armada: "namaArmada - noPolisi").

let listSupir = [];
let listKendaraan = [];
let listArmada = [];
let fotoSupirBase64 = '';

function idBaru(daftar, mulai = 1) {
    return Math.max(mulai, ...daftar.map((x) => Number(x.id) || 0)) + 1;
}

function normal(str) {
    return String(str || '').trim();
}

function escapeText(str) {
    return String(str == null ? '' : str);
}

function setTab(tab) {
    document.querySelectorAll('.tab-btn').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
    document.querySelectorAll('.tab-panel').forEach((p) => p.classList.toggle('active', p.id === 'panel-' + tab));
}

function bacaMentah(key) {
    return bacaStorage(key, []);
}

function pemakaianArmada(label) {
    return {
        rute: bacaMentah(STORAGE_KEY).filter((r) => r && r.armadaAssigned === label),
        gangguanAktif: bacaMentah(KEY_GANGGUAN).filter((g) => g && g.status !== 'Selesai' && g.armada === label)
    };
}

function gantiLabelArmadaDiData(lama, baru) {
    const tabel = [
        ['rute', 'armadaAssigned'],
        ['gangguan', 'armada'],
        ['cover', 'pengganti']
    ];
    tabel.forEach(([kunci, field]) => {
        (DataApp.data[kunci] || []).forEach((item) => {
            if (item && item[field] === lama) item[field] = baru;
        });
    });
}

function simpanSemua() {
    DataApp.data.supir = listSupir;
    DataApp.data.kendaraan = listKendaraan;
    DataApp.data.armada = listArmada;
    DataApp.simpan();
    return true;
}

function updateKPI() {
    document.getElementById('statSupir').textContent = String(listSupir.length);
    document.getElementById('statKendaraan').textContent = String(listKendaraan.length);
    document.getElementById('statArmada').textContent = String(listArmada.length);
}

function renderPreviewSupir(src) {
    const box = document.getElementById('previewSupir');
    if (!box) return;
    const placeholder = '<div id="previewSupir" class="photo-preview-frame" aria-label="Preview foto supir"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="M21 15l-5-5L5 21"></path></svg></div>';
    if (src) {
        box.outerHTML = `<img id="previewSupir" class="photo-preview" src="${src}" alt="Preview foto supir">`;
    } else {
        box.outerHTML = placeholder;
    }
}

function renderSupir() {
    const q = normal(document.getElementById('cariSupir').value).toLowerCase();
    const tbody = document.getElementById('tabelSupir');
    const rows = listSupir.filter((s) => {
        const hay = `${s.namaLengkap} ${s.noHp} ${s.alamat} ${s.email || ''}`.toLowerCase();
        return !q || hay.includes(q);
    });
    if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada data supir.</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map((s) => {
        const foto = s.foto ? `<img class="avatar" src="${s.foto}" alt="${escapeHTML(s.namaLengkap)}">` : `<div class="avatar-frame" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="M21 15l-5-5L5 21"></path></svg></div>`;
        return `<tr>
            <td><div class="cell-main">${foto}<div><strong>${escapeHTML(s.namaLengkap)}</strong><div class="muted">ID: ${s.id}</div></div></div></td>
            <td>${escapeHTML(String(s.umur ?? '-'))} tahun</td>
            <td>${escapeHTML(s.alamat || '-')}</td>
            <td><div>${escapeHTML(s.noHp || '-')}</div><div class="muted">${escapeHTML(s.email || '-')}</div></td>
            <td><div class="actions"><button class="btn btn-sm btn-edit" data-edit-supir="${s.id}">Edit</button><button class="btn btn-sm btn-delete" data-hapus-supir="${s.id}">Hapus</button></div></td>
        </tr>`;
    }).join('');
}

function renderKendaraan() {
    const q = normal(document.getElementById('cariKendaraan').value).toLowerCase();
    const tbody = document.getElementById('tabelKendaraan');
    const rows = listKendaraan.filter((k) => {
        const hay = `${k.kodeKendaraan} ${k.noPolisi || ""} ${k.jenisKendaraan} ${k.merkKendaraan}`.toLowerCase();
        return !q || hay.includes(q);
    });
    if (rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="empty">Belum ada data kendaraan.</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map((k) => `<tr>
        <td><strong>${escapeHTML(k.kodeKendaraan)}</strong><div class="muted">ID: ${k.id}</div></td>
        <td>${escapeHTML(k.noPolisi || "-")}</td>
        <td>${escapeHTML(k.jenisKendaraan)}</td>
        <td>${escapeHTML(k.merkKendaraan)}</td>
        <td><div class="actions"><button class="btn btn-sm btn-edit" data-edit-kendaraan="${k.id}">Edit</button><button class="btn btn-sm btn-delete" data-hapus-kendaraan="${k.id}">Hapus</button></div></td>
    </tr>`).join('');
}

function resetFormSupir() {
    document.getElementById('formSupir').reset();
    document.getElementById('supirId').value = '';
    document.getElementById('judulFormSupir').textContent = 'Tambah Supir Baru';
    document.getElementById('btnSimpanSupir').textContent = 'Simpan Supir';
    fotoSupirBase64 = '';
    renderPreviewSupir('');
}

function resetFormKendaraan() {
    document.getElementById('formKendaraan').reset();
    document.getElementById('kendaraanId').value = '';
    document.getElementById('judulFormKendaraan').textContent = 'Tambah Kendaraan Baru';
    document.getElementById('btnSimpanKendaraan').textContent = 'Simpan Kendaraan';
}

function isiFormSupir(id) {
    const s = listSupir.find((x) => Number(x.id) === Number(id));
    if (!s) return;
    document.getElementById('supirId').value = s.id;
    document.getElementById('namaLengkap').value = s.namaLengkap || '';
    document.getElementById('umur').value = s.umur || '';
    document.getElementById('alamat').value = s.alamat || '';
    document.getElementById('noHp').value = s.noHp || '';
    document.getElementById('email').value = s.email || '';
    document.getElementById('fotoSupir').value = '';
    fotoSupirBase64 = s.foto || '';
    renderPreviewSupir(fotoSupirBase64);
    document.getElementById('judulFormSupir').textContent = 'Edit Data Supir';
    document.getElementById('btnSimpanSupir').textContent = 'Perbarui Supir';
    setTab('supir');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function isiFormKendaraan(id) {
    const k = listKendaraan.find((x) => Number(x.id) === Number(id));
    if (!k) return;
    document.getElementById('kendaraanId').value = k.id;
    document.getElementById('kodeKendaraan').value = k.kodeKendaraan || '';
    document.getElementById('noPolisi').value = k.noPolisi || '';
    document.getElementById('jenisKendaraan').value = k.jenisKendaraan || '';
    document.getElementById('merkKendaraan').value = k.merkKendaraan || '';
    document.getElementById('judulFormKendaraan').textContent = 'Edit Data Kendaraan';
    document.getElementById('btnSimpanKendaraan').textContent = 'Perbarui Kendaraan';
    setTab('kendaraan');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function sinkronArmadaDariSupirKendaraan() {
    // Kompatibilitas rute: pastikan setiap kendaraan punya entri armada operasional.
    // Label rute memakai "namaArmada - noPolisi"; kita pakai kodeKendaraan sebagai noPolisi/kode identitas.
    listKendaraan.forEach((k) => {
        const nopol = normal(k.noPolisi) || normal(k.kodeKendaraan);
        const ada = listArmada.find((a) => String(a.kendaraanId) === String(k.id) || normal(a.noPolisi) === nopol || normal(a.noPolisi) === normal(k.kodeKendaraan));
        if (!ada) {
            listArmada.push({
                id: idBaru(listArmada, 100),
                kendaraanId: k.id,
                namaArmada: `${normal(k.merkKendaraan)} ${normal(k.jenisKendaraan)}`.trim() || kode,
                noPolisi: nopol,
                jenisTruk: normal(k.jenisKendaraan),
                namaSopir: '-',
                kontakSopir: '-',
                foto: ''
            });
        } else {
            ada.kendaraanId = k.id;
            ada.noPolisi = nopol;
            ada.jenisTruk = normal(k.jenisKendaraan);
            if (!normal(ada.namaArmada)) ada.namaArmada = `${normal(k.merkKendaraan)} ${normal(k.jenisKendaraan)}`.trim() || normal(k.kodeKendaraan);
        }
    });
    // Hapus armada operasional yang kendaraan sumbernya sudah dihapus, hanya jika tidak dipakai rute/gangguan aktif.
    listArmada = listArmada.filter((a) => {
        const masihAdaKendaraan = listKendaraan.some((k) => String(k.id) === String(a.kendaraanId) || normal(k.noPolisi) === normal(a.noPolisi) || normal(k.kodeKendaraan) === normal(a.noPolisi));
        if (masihAdaKendaraan) return true;
        const label = `${normal(a.namaArmada)} - ${normal(a.noPolisi)}`;
        const pakai = pemakaianArmada(label);
        return pakai.rute.length > 0 || pakai.gangguanAktif.length > 0;
    });
}

function hapusSupir(id) {
    const s = listSupir.find((x) => Number(x.id) === Number(id));
    if (!s) return;
    if (!confirm(`Hapus supir "${s.namaLengkap}"?`)) return;
    listSupir = listSupir.filter((x) => Number(x.id) !== Number(id));
    simpanSemua();
    updateKPI(); renderSupir();
    DataApp.notifikasi('Data supir dihapus.', 'sukses');
}

function hapusKendaraan(id) {
    const k = listKendaraan.find((x) => Number(x.id) === Number(id));
    if (!k) return;
    const labelArmada = listArmada.filter((a) => String(a.kendaraanId) === String(k.id) || normal(a.noPolisi) === normal(k.noPolisi) || normal(a.noPolisi) === normal(k.kodeKendaraan))
        .map((a) => `${normal(a.namaArmada)} - ${normal(a.noPolisi)}`);
    const dipakai = labelArmada.some((label) => {
        const p = pemakaianArmada(label);
        return p.rute.length > 0 || p.gangguanAktif.length > 0;
    });
    let pesan = `Hapus kendaraan "${k.kodeKendaraan}"?`;
    if (dipakai) pesan += '\n\nKendaraan ini masih dipakai rute/gangguan. Data armada operasional akan dipertahankan untuk kompatibilitas.';
    if (!confirm(pesan)) return;
    listKendaraan = listKendaraan.filter((x) => Number(x.id) !== Number(id));
    sinkronArmadaDariSupirKendaraan();
    simpanSemua();
    updateKPI(); renderKendaraan();
    DataApp.notifikasi('Data kendaraan dihapus.', 'sukses');
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.tab-btn').forEach((btn) => btn.addEventListener('click', () => setTab(btn.dataset.tab)));
    document.getElementById('cariSupir').addEventListener('input', renderSupir);
    document.getElementById('cariKendaraan').addEventListener('input', renderKendaraan);
    document.getElementById('btnBatalSupir').addEventListener('click', resetFormSupir);
    document.getElementById('btnBatalKendaraan').addEventListener('click', resetFormKendaraan);

    document.getElementById('fotoSupir').addEventListener('change', (e) => {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) { DataApp.notifikasi('File foto harus berupa gambar.', 'peringatan'); e.target.value = ''; return; }
        if (file.size > 2 * 1024 * 1024) { DataApp.notifikasi('Ukuran foto maksimal 2MB.', 'peringatan'); e.target.value = ''; return; }
        const reader = new FileReader();
        reader.onload = (ev) => { fotoSupirBase64 = String(ev.target.result || ''); renderPreviewSupir(fotoSupirBase64); };
        reader.readAsDataURL(file);
    });

    document.getElementById('namaLengkap').addEventListener('input', (e) => {
        if (!fotoSupirBase64) renderPreviewSupir('');
    });

    document.getElementById('tabelSupir').addEventListener('click', (e) => {
        const edit = e.target.closest('[data-edit-supir]');
        const hapus = e.target.closest('[data-hapus-supir]');
        if (edit) isiFormSupir(edit.dataset.editSupir);
        if (hapus) hapusSupir(hapus.dataset.hapusSupir);
    });
    document.getElementById('tabelKendaraan').addEventListener('click', (e) => {
        const edit = e.target.closest('[data-edit-kendaraan]');
        const hapus = e.target.closest('[data-hapus-kendaraan]');
        if (edit) isiFormKendaraan(edit.dataset.editKendaraan);
        if (hapus) hapusKendaraan(hapus.dataset.hapusKendaraan);
    });

    document.getElementById('formSupir').addEventListener('submit', (e) => {
        e.preventDefault();
        const idEdit = normal(document.getElementById('supirId').value);
        const payload = {
            id: idEdit ? Number(idEdit) : idBaru(listSupir, 1),
            namaLengkap: normal(document.getElementById('namaLengkap').value),
            umur: Number(document.getElementById('umur').value),
            alamat: normal(document.getElementById('alamat').value),
            noHp: normal(document.getElementById('noHp').value),
            email: normal(document.getElementById('email').value),
            foto: fotoSupirBase64 || ''
        };
        if (!payload.namaLengkap || !payload.alamat || !payload.noHp || !payload.umur) {
            DataApp.notifikasi('Nama lengkap, umur, alamat, dan nomor HP wajib diisi.', 'peringatan'); return;
        }
        if (payload.umur < 17 || payload.umur > 80) {
            DataApp.notifikasi('Umur supir harus antara 17 sampai 80 tahun.', 'peringatan'); return;
        }

        const hpKembar = listSupir.find((s) => Number(s.id) !== payload.id && normal(s.noHp) === payload.noHp);
        if (hpKembar) { DataApp.notifikasi('Nomor HP sudah digunakan supir lain.', 'peringatan'); return; }

        if (idEdit) {
            const idx = listSupir.findIndex((s) => Number(s.id) === payload.id);
            if (idx !== -1) listSupir[idx] = payload;
            DataApp.notifikasi('Data supir diperbarui.', 'sukses');
        } else {
            listSupir.unshift(payload);
            DataApp.notifikasi('Supir baru ditambahkan.', 'sukses');
        }
        simpanSemua(); updateKPI(); renderSupir(); resetFormSupir();
    });

    document.getElementById('formKendaraan').addEventListener('submit', (e) => {
        e.preventDefault();
        const idEdit = normal(document.getElementById('kendaraanId').value);
        const payload = {
            id: idEdit ? Number(idEdit) : idBaru(listKendaraan, 1),
            kodeKendaraan: normal(document.getElementById('kodeKendaraan').value).toUpperCase(),
            noPolisi: normal(document.getElementById('noPolisi').value).toUpperCase(),
            jenisKendaraan: normal(document.getElementById('jenisKendaraan').value),
            merkKendaraan: normal(document.getElementById('merkKendaraan').value)
        };
        if (!payload.kodeKendaraan || !payload.noPolisi || !payload.jenisKendaraan || !payload.merkKendaraan) {
            DataApp.notifikasi('Kode kendaraan, nomor polisi, jenis truk, dan merk wajib diisi.', 'peringatan'); return;
        }
        const jenisValid = ['Dump Truck', 'Compactor Truck', 'Armroll Truck'];
        if (!jenisValid.includes(payload.jenisKendaraan)) { DataApp.notifikasi('Jenis truk harus dipilih dari daftar.', 'peringatan'); return; }
        const kodeKembar = listKendaraan.find((k) => Number(k.id) !== payload.id && normal(k.kodeKendaraan).toUpperCase() === payload.kodeKendaraan);
        if (kodeKembar) { DataApp.notifikasi('Kode kendaraan sudah digunakan.', 'peringatan'); return; }

        const lama = idEdit ? listKendaraan.find((k) => Number(k.id) === payload.id) : null;
        const kodeLama = lama ? normal(lama.kodeKendaraan) : '';

        if (idEdit) {
            const idx = listKendaraan.findIndex((k) => Number(k.id) === payload.id);
            if (idx !== -1) listKendaraan[idx] = payload;
        } else {
            listKendaraan.unshift(payload);
        }

        // Sinkron armada operasional; bila kode berubah, update label rute/gangguan/cover melalui armada.
        const armadaTerkait = listArmada.find((a) => String(a.kendaraanId) === String(payload.id) || normal(a.noPolisi) === normal(lama?.noPolisi) || normal(a.noPolisi) === kodeLama);
        if (armadaTerkait) {
            const labelLama = `${normal(armadaTerkait.namaArmada)} - ${normal(armadaTerkait.noPolisi)}`;
            armadaTerkait.kendaraanId = payload.id;
            armadaTerkait.noPolisi = payload.noPolisi;
            armadaTerkait.jenisTruk = payload.jenisKendaraan;
            if (!normal(armadaTerkait.namaArmada) || armadaTerkait.namaArmada === `${normal(lama?.merkKendaraan)} ${normal(lama?.jenisKendaraan)}`.trim()) {
                armadaTerkait.namaArmada = `${payload.merkKendaraan} ${payload.jenisKendaraan}`.trim();
            }
            const labelBaru = `${normal(armadaTerkait.namaArmada)} - ${normal(armadaTerkait.noPolisi)}`;
            if (labelLama !== labelBaru) gantiLabelArmadaDiData(labelLama, labelBaru);
        } else {
            sinkronArmadaDariSupirKendaraan();
        }

        simpanSemua(); updateKPI(); renderKendaraan();
        resetFormKendaraan();
        DataApp.notifikasi(idEdit ? 'Data kendaraan diperbarui.' : 'Kendaraan baru ditambahkan.', 'sukses');
    });

    DataApp.siap.then(() => {
        listSupir = Array.isArray(DataApp.data.supir) ? DataApp.data.supir.map((x) => ({ ...x })) : [];
        listKendaraan = Array.isArray(DataApp.data.kendaraan) ? DataApp.data.kendaraan.map((x) => ({ ...x })) : [];
        listArmada = Array.isArray(DataApp.data.armada) ? DataApp.data.armada.map((x) => ({ ...x })) : [];
        sinkronArmadaDariSupirKendaraan();
        updateKPI(); renderSupir(); renderKendaraan(); resetFormSupir();
    });
});