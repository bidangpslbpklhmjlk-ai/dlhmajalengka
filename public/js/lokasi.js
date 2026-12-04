// File: public/js/lokasi.js
// Halaman Lokasi Angkut: kelola titik Pool / TPS / TPA yang dipakai pada rute pengangkutan.
// (Memerlukan public/js/lokasi-data.js dimuat lebih dulu.)

const KEY_RUTE = "dlh_rute_ritasi_v3";
const LABEL_TIPE = { TPS: "TPS", TPA: "TPA", POOL: "Pool Armada" };
const WARNA_TIPE = { TPS: "#069cf9", TPA: "#dc2626", POOL: "#2563eb" };
const PUSAT_PETA = [-6.7950, 108.2250];
// Batas kasar wilayah sekitar Kab. Majalengka, hanya untuk peringatan salah ketik koordinat
const BATAS_WILAYAH = { latMin: -7.2, latMax: -6.4, lngMin: 107.9, lngMax: 108.6 };

let listLokasi = [];

function escapeHTML(str) {
    return String(str).replace(/[&<>"']/g, m => ({
        "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
    }[m]));
}

function normalisasiTeks(teks) {
    return String(teks || "").toLowerCase().replace(/\s+/g, " ").trim();
}

// Simpan perubahan lokasi ke server (MongoDB) lewat lapisan data tunggal /api/data.
// Kembalikan true bila server menerima, false bila gagal (state server dikembalikan).
async function simpanLokasi() {
    const snapshot = DataApp.data.lokasi;
    DataApp.data.lokasi = listLokasi;
    const sukses = await DataApp.simpan();
    if (!sukses) {
        DataApp.data.lokasi = snapshot; // kembalikan state server bila gagal disimpan
    }
    return sukses;
}

// ===== Hubungan dengan data Rute =====
function bacaRute() {
    try {
        const data = JSON.parse(localStorage.getItem(KEY_RUTE));
        return Array.isArray(data) ? data.filter(r => r && Array.isArray(r.tpsIds)) : [];
    } catch (err) {
        return [];
    }
}

// Peta: id lokasi -> daftar kode rute yang memakainya
function petaPemakaian() {
    const hasil = {};
    bacaRute().forEach(r => {
        new Set(r.tpsIds).forEach(id => {
            (hasil[id] = hasil[id] || []).push(String(r.kodeRute || "-"));
        });
    });
    return hasil;
}

// ===== Kode lokasi (diisi manual) =====
// Huruf besar/angka, boleh tanda minus (-) dan garis bawah (_), tanpa spasi, maksimal 20 karakter
const POLA_KODE = /^[A-Z0-9][A-Z0-9_-]{0,19}$/;

// ===== Jarak antar titik (meter), untuk mendeteksi titik yang hampir sama =====
function jarakMeter(a, b) {
    const R = 6371000;
    const rad = d => (d * Math.PI) / 180;
    const dLat = rad(b[0] - a[0]);
    const dLng = rad(b[1] - a[1]);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
    return 2 * R * Math.asin(Math.sqrt(h));
}

function parseKoordinat(teks) {
    const t = String(teks === undefined || teks === null ? "" : teks).trim().replace(",", ".");
    return t === "" ? NaN : Number(t);
}

function koordinatValid(lat, lng) {
    return Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
}

function didalamWilayah(lat, lng) {
    return lat >= BATAS_WILAYAH.latMin && lat <= BATAS_WILAYAH.latMax && lng >= BATAS_WILAYAH.lngMin && lng <= BATAS_WILAYAH.lngMax;
}

// ===== Ekspor Excel (.xlsx) =====
// Susun isi file Excel dari daftar lokasi (fungsi murni, mudah diuji)
function susunDataEkspor(daftar, totalSemua = daftar.length, tanggal = new Date()) {
    const catatanFilter = daftar.length < totalSemua ? ` (hasil filter dari ${totalSemua})` : "";
    return {
        judul: "Daftar Lokasi Angkut",
        subjudul: `Dinas Lingkungan Hidup Kabupaten Majalengka  |  ${daftar.length} lokasi${catatanFilter}  |  Diekspor ${tanggalIndonesia(tanggal)}`,
        namaSheet: "Lokasi Angkut",
        kolom: [
            { judul: "No", lebar: 6, tipe: "tengah" },
            { judul: "Kode", lebar: 16, tipe: "teks" },
            { judul: "Nama Lokasi", lebar: 38, tipe: "teks" },
            { judul: "Tipe", lebar: 14, tipe: "tengah" },
            { judul: "Kecamatan", lebar: 18, tipe: "teks" },
            { judul: "Desa / Kelurahan", lebar: 20, tipe: "teks" },
            { judul: "Alamat / Patokan", lebar: 34, tipe: "teks" },
            { judul: "Latitude", lebar: 13, tipe: "angka" },
            { judul: "Longitude", lebar: 13, tipe: "angka" }
        ],
        baris: daftar.map((l, i) => [i + 1, l.id, l.nama, LABEL_TIPE[l.tipe] || l.tipe, l.kec, l.desa, l.alamat, l.coords[0], l.coords[1]])
    };
}

// ===== Peta sebaran =====
const petaTersedia = typeof L !== "undefined";
let peta = null;
let lapisMarker = null;
const markerPerId = {};

if (petaTersedia) {
    peta = L.map("petaLokasi").setView(PUSAT_PETA, 11);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap | GIS DLH Majalengka"
    }).addTo(peta);
    lapisMarker = L.layerGroup().addTo(peta);
} else {
    document.getElementById("petaLokasi").innerHTML =
        '<div style="display:flex; align-items:center; justify-content:center; height:100%; padding:1rem; text-align:center; color:#64748b;">' +
        "Peta tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman. Data lokasi tetap bisa dikelola.</div>";
}

function renderPeta(daftar, sesuaikanTampilan = false) {
    if (!petaTersedia) return;
    lapisMarker.clearLayers();
    Object.keys(markerPerId).forEach(k => delete markerPerId[k]);

    daftar.forEach(l => {
        const marker = L.circleMarker(l.coords, {
            radius: l.tipe === "TPS" ? 7 : 10,
            fillColor: WARNA_TIPE[l.tipe],
            color: "#ffffff",
            weight: 2.5,
            fillOpacity: 1
        }).addTo(lapisMarker);

        marker.bindPopup(`
            <div style="font-size:12.5px; line-height:1.5;">
                <strong>${escapeHTML(l.nama)}</strong><br>
                Kode: ${escapeHTML(l.id)} &middot; ${escapeHTML(LABEL_TIPE[l.tipe])}<br>
                Kecamatan: ${escapeHTML(l.kec || "-")}${l.desa ? `, ${escapeHTML(l.desa)}` : ""}<br>
                ${l.alamat ? `Patokan: ${escapeHTML(l.alamat)}<br>` : ""}
            </div>
        `);
        markerPerId[l.id] = marker;
    });

    if (sesuaikanTampilan && daftar.length > 0) {
        peta.fitBounds(daftar.map(l => l.coords), { padding: [40, 40], maxZoom: 14 });
    }
}

// ===== Tabel & KPI =====
function lokasiTersaring() {
    const kata = normalisasiTeks(document.getElementById("searchLokasi").value);
    const tipe = document.getElementById("filterTipe").value;

    return listLokasi.filter(l => {
        const cocokKata = !kata || [l.nama, l.id, l.kec, l.desa].some(t => normalisasiTeks(t).includes(kata));
        return cocokKata && (tipe === "ALL" || l.tipe === tipe);
    });
}

function updateKPI(pemakaian) {
    const tps = listLokasi.filter(l => l.tipe === "TPS");
    const kecamatan = new Set(tps.map(l => normalisasiTeks(l.kec)).filter(Boolean));
    const belumDipakai = tps.filter(l => !pemakaian[l.id]);

    document.getElementById("statTotalLokasi").textContent = listLokasi.length;
    document.getElementById("statTps").textContent = tps.length;
    document.getElementById("statKecamatan").textContent = kecamatan.size;
    document.getElementById("statBelumDipakai").textContent = belumDipakai.length;
}

function renderTabel(daftar, pemakaian) {
    const tbody = document.getElementById("tabelLokasiBody");

    if (daftar.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center; padding: 2rem; color:#64748b;">Lokasi tidak ditemukan.</td></tr>`;
        return;
    }

    tbody.innerHTML = daftar.map(l => `
        <tr>
            <td><span class="kode-lokasi">${escapeHTML(l.id)}</span></td>
            <td>
                <strong>${escapeHTML(l.nama)}</strong>
                ${l.alamat ? `<br><small style="color:#64748b;">${escapeHTML(l.alamat)}</small>` : ""}
            </td>
            <td><span class="badge badge-tipe-${l.tipe}">${escapeHTML(LABEL_TIPE[l.tipe])}</span></td>
            <td>
                ${escapeHTML(l.kec || "-")}
                ${l.desa ? `<br><small style="color:#64748b;">${escapeHTML(l.desa)}</small>` : ""}
            </td>
            <td class="koordinat">${l.coords[0].toFixed(5)}, ${l.coords[1].toFixed(5)}</td>
            <td class="aksi-lokasi">
                <button class="btn btn-sm btn-secondary" data-aksi="peta" data-id="${escapeHTML(l.id)}">Peta</button>
                <button class="btn btn-sm btn-edit" data-aksi="edit" data-id="${escapeHTML(l.id)}">Edit</button>
                <button class="btn btn-sm btn-delete" data-aksi="hapus" data-id="${escapeHTML(l.id)}">Hapus</button>
            </td>
        </tr>
    `).join("");
}

function renderSemua(sesuaikanPeta = false) {
    const pemakaian = petaPemakaian();
    const daftar = lokasiTersaring();
    updateKPI(pemakaian);
    renderTabel(daftar, pemakaian);
    renderPeta(daftar, sesuaikanPeta);
}

["searchLokasi"].forEach(id => document.getElementById(id).addEventListener("input", () => renderSemua()));
["filterTipe"].forEach(id => document.getElementById(id).addEventListener("change", () => renderSemua()));

// ===== Aksi pada tabel (Peta / Edit / Hapus) =====
function fokusLokasi(id) {
    const item = listLokasi.find(l => l.id === id);
    if (!item || !petaTersedia) return;
    document.getElementById("petaLokasi").scrollIntoView({ behavior: "smooth", block: "center" });
    peta.setView(item.coords, 15);
    if (markerPerId[id]) markerPerId[id].openPopup();
}

async function hapusLokasi(id) {
    const item = listLokasi.find(l => l.id === id);
    if (!item) return;

    const pakai = petaPemakaian()[id] || [];
    if (pakai.length > 0) {
        alert(`"${item.nama}" tidak bisa dihapus karena masih dipakai di rute: ${pakai.join(", ")}.\n\nHapus titik ini dari rute tersebut terlebih dahulu.`);
        return;
    }
    if (!confirm(`Hapus lokasi "${item.nama}" (${item.id})?`)) return;

    const salinan = JSON.stringify(listLokasi);
    listLokasi = listLokasi.filter(l => l.id !== id);
    if (!(await simpanLokasi())) {
        listLokasi = JSON.parse(salinan);
        alert("Lokasi gagal dihapus karena gagal disimpan ke server. Coba lagi.");
        return;
    }
    renderSemua();
}

document.getElementById("tabelLokasiBody").addEventListener("click", (e) => {
    const tombol = e.target.closest("button[data-aksi]");
    if (!tombol) return;
    const id = tombol.dataset.id;
    if (tombol.dataset.aksi === "peta") fokusLokasi(id);
    else if (tombol.dataset.aksi === "edit") bukaModalEdit(id);
    else if (tombol.dataset.aksi === "hapus") hapusLokasi(id);
});

document.getElementById("btnEksporExcel").addEventListener("click", () => {
    // Yang diekspor adalah lokasi yang sedang tampil di tabel (mengikuti pencarian & filter)
    const daftar = lokasiTersaring();
    if (daftar.length === 0) {
        alert("Tidak ada lokasi untuk diekspor. Ubah pencarian atau filter terlebih dahulu.");
        return;
    }

    try {
        const blob = buatFileXlsx(susunDataEkspor(daftar, listLokasi.length));
        unduhFileXlsx(blob, "lokasi-angkut");
    } catch (err) {
        console.error("Gagal membuat file Excel:", err);
        alert("File Excel gagal dibuat. Coba muat ulang halaman.");
    }
});

// ===== Modal Tambah / Edit =====
const modal = document.getElementById("modalLokasi");
const elTipe = document.getElementById("tipeLokasi");
const elKode = document.getElementById("kodeLokasi");
const elLat = document.getElementById("latLokasi");
const elLng = document.getElementById("lngLokasi");
const elKec = document.getElementById("kecLokasi");
const elDesa = document.getElementById("desaLokasi");

// ===== Dropdown Kecamatan -> Desa/Kelurahan (master dari backend /api/wilayah) =====
let WILAYAH_MAJALENGKA = {};

async function muatWilayah() {
    try {
        const res = await fetch('/api/wilayah', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        WILAYAH_MAJALENGKA = json && json.wilayah && typeof json.wilayah === 'object' ? json.wilayah : {};
    } catch (err) {
        console.error('Gagal memuat data wilayah:', err);
        WILAYAH_MAJALENGKA = {};
    }
}

// kecTambahan: kecamatan pada data lama yang tidak ada di daftar resmi, agar tetap bisa dibuka & diedit
function isiOpsiKecamatan(kecTambahan = "") {
    const daftar = Object.keys(WILAYAH_MAJALENGKA);
    let opsi = `<option value="" selected disabled hidden>Pilih Kecamatan</option>` +
        daftar.map(k => `<option value="${escapeHTML(k)}">${escapeHTML(k)}</option>`).join("");
    if (kecTambahan && !daftar.includes(kecTambahan)) {
        opsi += `<option value="${escapeHTML(kecTambahan)}">${escapeHTML(kecTambahan)}</option>`;
    }
    elKec.innerHTML = opsi;
}

function isiOpsiDesa(kec, terpilih = "") {
    if (!kec) {
        elDesa.innerHTML = `<option value="">Pilih kecamatan terlebih dahulu</option>`;
        elDesa.disabled = true;
        elDesa.value = "";
        return;
    }

    const daftar = WILAYAH_MAJALENGKA[kec] || [];
    let opsi = `<option value="" selected disabled hidden>Pilih Desa / Kelurahan</option>` +
        daftar.map(d => `<option value="${escapeHTML(d)}">${escapeHTML(d)}</option>`).join("");
    if (terpilih && !daftar.includes(terpilih)) {
        opsi += `<option value="${escapeHTML(terpilih)}">${escapeHTML(terpilih)}</option>`;
    }
    elDesa.innerHTML = opsi;
    elDesa.disabled = false;
    elDesa.value = terpilih || "";
}

// Desa/kelurahan yang tampil selalu sesuai kecamatan yang dipilih
elKec.addEventListener("change", () => isiOpsiDesa(elKec.value, ""));
let petaMini = null;
let markerMini = null;

function siapkanPetaMini() {
    if (!petaTersedia) return;
    if (!petaMini) {
        petaMini = L.map("petaMini").setView(PUSAT_PETA, 11);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap"
        }).addTo(petaMini);
        petaMini.on("click", (e) => aturKoordinat(e.latlng.lat, e.latlng.lng, false));
    }
}

function isiInputKoordinat(lat, lng) {
    elLat.value = lat.toFixed(6);
    elLng.value = lng.toFixed(6);
}

function pasangMarkerMini(lat, lng, geser) {
    if (!petaTersedia || !petaMini) return;
    if (!markerMini) {
        markerMini = L.marker([lat, lng], { draggable: true }).addTo(petaMini);
        markerMini.on("dragend", () => {
            const p = markerMini.getLatLng();
            isiInputKoordinat(p.lat, p.lng);
        });
    } else {
        markerMini.setLatLng([lat, lng]);
    }
    if (geser) petaMini.setView([lat, lng], Math.max(petaMini.getZoom(), 15));
}

function aturKoordinat(lat, lng, geser) {
    isiInputKoordinat(lat, lng);
    pasangMarkerMini(lat, lng, geser);
}

function hapusMarkerMini() {
    if (markerMini) {
        markerMini.remove();
        markerMini = null;
    }
}

function sinkronMarkerDariInput() {
    const lat = parseKoordinat(elLat.value);
    const lng = parseKoordinat(elLng.value);
    if (koordinatValid(lat, lng)) pasangMarkerMini(lat, lng, true);
}
elLat.addEventListener("change", sinkronMarkerDariInput);
elLng.addEventListener("change", sinkronMarkerDariInput);

function tampilkanModal() {
    modal.classList.add("show");
    siapkanPetaMini();
    if (petaTersedia) {
        setTimeout(() => {
            petaMini.invalidateSize();
            const lat = parseKoordinat(elLat.value);
            const lng = parseKoordinat(elLng.value);
            if (koordinatValid(lat, lng)) pasangMarkerMini(lat, lng, true);
            else petaMini.setView(PUSAT_PETA, 11);
        }, 60);
    }
}

function tutupModal() {
    modal.classList.remove("show");
}

document.getElementById("btnTambahLokasi").addEventListener("click", () => {
    document.getElementById("formLokasi").reset();
    isiOpsiKecamatan();
    isiOpsiDesa("");
    document.getElementById("lokasiId").value = "";
    document.getElementById("modalLokasiTitle").textContent = "Tambah Lokasi Angkut Baru";
    elKode.value = "";
    elKode.readOnly = false;
    elKode.title = "";
    elLat.value = "";
    elLng.value = "";
    hapusMarkerMini();
    tampilkanModal();
});

function bukaModalEdit(id) {
    const item = listLokasi.find(l => l.id === id);
    if (!item) return;

    document.getElementById("modalLokasiTitle").textContent = "Edit Lokasi Angkut";
    document.getElementById("lokasiId").value = item.id;
    elKode.value = item.id;
    elKode.readOnly = true; // kode dipakai oleh rute, jadi tidak diubah setelah disimpan
    elKode.title = "Kode tidak dapat diubah karena menjadi acuan rute pengangkutan";
    elTipe.value = item.tipe;
    document.getElementById("namaLokasi").value = item.nama;
    isiOpsiKecamatan(item.kec);
    elKec.value = item.kec;
    isiOpsiDesa(item.kec, item.desa);
    document.getElementById("alamatLokasi").value = item.alamat;
    elLat.value = item.coords[0].toFixed(6);
    elLng.value = item.coords[1].toFixed(6);
    hapusMarkerMini();
    tampilkanModal();
}

document.getElementById("btnTutupModalLokasi").addEventListener("click", tutupModal);
document.getElementById("btnBatalLokasi").addEventListener("click", tutupModal);

// Gunakan lokasi perangkat (berguna saat petugas berada di titik TPS)
const btnLokasiSaya = document.getElementById("btnLokasiSaya");
btnLokasiSaya.addEventListener("click", () => {
    if (!navigator.geolocation) {
        alert("Browser ini tidak mendukung pengambilan lokasi. Isi koordinat secara manual atau klik pada peta.");
        return;
    }
    const labelAwal = btnLokasiSaya.textContent;
    btnLokasiSaya.disabled = true;
    btnLokasiSaya.textContent = "Mencari lokasi...";

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            aturKoordinat(pos.coords.latitude, pos.coords.longitude, true);
            btnLokasiSaya.disabled = false;
            btnLokasiSaya.textContent = labelAwal;
        },
        (err) => {
            alert(err && err.code === 1
                ? "Izin lokasi ditolak. Aktifkan izin lokasi di browser, atau isi koordinat secara manual."
                : "Lokasi perangkat tidak dapat ditentukan. Isi koordinat secara manual atau klik pada peta.");
            btnLokasiSaya.disabled = false;
            btnLokasiSaya.textContent = labelAwal;
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
});

// ===== Simpan =====
document.getElementById("formLokasi").addEventListener("submit", async function (e) {
    e.preventDefault();

    const idAwal = document.getElementById("lokasiId").value;
    const tipe = elTipe.value;
    const nama = document.getElementById("namaLokasi").value.trim();
    const kec = elKec.value.trim();
    const desa = elDesa.value.trim();
    const alamat = document.getElementById("alamatLokasi").value.trim();
    const lat = parseKoordinat(elLat.value);
    const lng = parseKoordinat(elLng.value);

    if (!TIPE_LOKASI.includes(tipe) || !nama || !kec) {
        alert("Mohon lengkapi tipe, nama lokasi, dan kecamatan.");
        return;
    }

    // Desa/kelurahan wajib dipilih dan harus termasuk dalam kecamatan yang dipilih
    if (!desa) {
        alert("Mohon pilih desa / kelurahan sesuai kecamatan yang dipilih.");
        return;
    }
    const desaSebelumnya = idAwal ? ((listLokasi.find(l => l.id === idAwal) || {}).desa || "") : "";
    if (desa && desa !== desaSebelumnya && !(WILAYAH_MAJALENGKA[kec] || []).includes(desa)) {
        alert(`Desa/kelurahan "${desa}" tidak termasuk dalam Kecamatan ${kec}. Pilih ulang dari daftar.`);
        return;
    }

    // Kode lokasi hanya divalidasi saat menambah (saat edit, kode lama dipertahankan)
    const kode = idAwal || elKode.value.trim().toUpperCase();
    if (!idAwal) {
        if (!kode) {
            alert("Mohon isi kode lokasi, contoh: TPS-10.");
            return;
        }
        if (!POLA_KODE.test(kode)) {
            alert("Kode lokasi hanya boleh huruf, angka, tanda minus (-) atau garis bawah (_), tanpa spasi, maksimal 20 karakter.");
            return;
        }
        const kodeKembar = listLokasi.find(l => l.id.toUpperCase() === kode);
        if (kodeKembar) {
            alert(`Kode "${kode}" sudah dipakai oleh "${kodeKembar.nama}". Gunakan kode lain.`);
            return;
        }
    }
    if (!koordinatValid(lat, lng)) {
        alert("Koordinat belum valid. Klik pada peta, gunakan lokasi saya, atau isi latitude dan longitude (contoh: -6.836100 dan 108.242200).");
        return;
    }

    const lain = listLokasi.filter(l => l.id !== idAwal);

    const kembar = lain.find(l => normalisasiTeks(l.nama) === normalisasiTeks(nama) && normalisasiTeks(l.kec) === normalisasiTeks(kec));
    if (kembar) {
        alert(`Lokasi "${kembar.nama}" di kecamatan ${kembar.kec} sudah terdaftar (${kembar.id}).`);
        return;
    }

    if (!didalamWilayah(lat, lng) &&
        !confirm("Koordinat ini tampak berada di luar wilayah sekitar Kab. Majalengka. Periksa kembali tanda minus (-) dan angka desimal. Tetap simpan?")) {
        return;
    }

    const dekat = lain.find(l => jarakMeter(l.coords, [lat, lng]) < 30);
    if (dekat && !confirm(`Titik ini hanya sekitar ${Math.round(jarakMeter(dekat.coords, [lat, lng]))} meter dari "${dekat.nama}" (${dekat.id}). Tetap simpan sebagai lokasi terpisah?`)) {
        return;
    }

    const payload = {
        id: kode,
        nama,
        kec,
        desa,
        tipe,
        coords: [lat, lng],
        alamat
    };

    const salinan = JSON.stringify(listLokasi);
    if (idAwal) {
        const idx = listLokasi.findIndex(l => l.id === idAwal);
        if (idx !== -1) listLokasi[idx] = payload;
    } else {
        listLokasi.push(payload);
    }

    if (!(await simpanLokasi())) {
        listLokasi = JSON.parse(salinan);
        alert("Data gagal disimpan ke server. Coba lagi.");
        return;
    }

    renderSemua();
    tutupModal();
    if (petaTersedia && markerPerId[payload.id]) {
        peta.setView(payload.coords, 14);
        markerPerId[payload.id].openPopup();
    }
});

// Jalankan setelah data selesai dimuat dari server (lihat public/js/api.js)
DataApp.siap.then(async () => {
    await muatWilayah();
    isiOpsiKecamatan();
    isiOpsiDesa("");
    listLokasi = bacaLokasiAngkut();
    renderSemua(true);
});
