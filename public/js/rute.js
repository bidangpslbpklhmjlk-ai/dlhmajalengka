// File: public/js/rute.js (Versi Pilihan Kosong dari Awal & Kalkulasi Jarak Bertahap)

// 1. Daftar Master Titik Lokasi: dikelola di halaman "Lokasi Angkut" (lihat public/js/lokasi-data.js)
let masterTitikLokasi = [];

// Cari bentrok: armada yang sama sudah dipakai rute lain pada slot yang sama
function cariBentrokJadwal(armada, jadwalBaru, idDiabaikan) {
    const slotBaru = slotJadwal(jadwalBaru);
    const hasil = [];
    listRute.forEach(r => {
        if (r.id === idDiabaikan || r.armadaAssigned !== armada) return;
        slotJadwal(r.jadwal).forEach(sl => {
            if (slotBaru.has(sl)) hasil.push({ kode: r.kodeRute, slot: sl });
        });
    });
    return hasil;
}

let listRute = [];

// Gangguan armada & penugasan pengganti (dikelola di halaman "Rute Tambahan")
let listGangguan = [];
let listCover = [];

// Status rute saat ini: "aktif", "nonaktif" (armada bermasalah & belum ada pengganti), atau "dicover" (diganti armada lain)
function statusRuteSaatIni(r) {
    return statusRute(r, listGangguan, listCover);
}
let selectedRouteId = null;
const roadGeometryCache = {};

function simpanRuteStorage() {
    DataApp.data.rute = listRute;
    DataApp.simpan();
    return true;
}

// ID baru = ID terbesar + 1, supaya tidak pernah bentrok
function buatIdRute() {
    return Math.max(200, ...listRute.map(r => Number(r.id) || 0)) + 1;
}

// 3. Inisialisasi Peta Leaflet
// Jika Leaflet gagal dimuat (offline/diblokir), peta dinonaktifkan tapi daftar & form rute tetap jalan
const petaTersedia = typeof L !== "undefined";
let map = null;
let routeLayerGroup = null;

if (petaTersedia) {
    map = L.map("map").setView([-6.7950, 108.2250], 12);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap | Routing: OSRM Jalan Raya | GIS DLH Majalengka"
    }).addTo(map);

    routeLayerGroup = L.layerGroup().addTo(map);
} else {
    document.getElementById("map").innerHTML =
        '<div style="display:flex; align-items:center; justify-content:center; height:100%; padding:1rem; text-align:center; color:#64748b;">' +
        'Peta tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman. Daftar rute tetap bisa dikelola.</div>';
}

// 4. Fungsi Mengambil Geometri Jalan Raya & Jarak Otomatis dari OSRM
async function getRoadGeometryFromOSRM(waypointsCoords) {
    if (waypointsCoords.length < 2) {
        return { latLngs: waypointsCoords, distanceKm: 0, durationMinutes: 0 };
    }

    const coordString = waypointsCoords.map(c => `${c[1]},${c[0]}`).join(";");

    if (roadGeometryCache[coordString]) {
        return roadGeometryCache[coordString];
    }

    const url = `https://router.project-osrm.org/route/v1/driving/${coordString}?overview=full&geometries=geojson`;

    try {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 12000);
        let response;
        try {
            response = await fetch(url, { signal: controller.signal });
        } finally {
            clearTimeout(timeoutId);
        }
        if (!response.ok) throw new Error("Gagal mengambil rute jalan raya");
        const data = await response.json();

        if (data.routes && data.routes.length > 0) {
            const roadLatLngs = data.routes[0].geometry.coordinates.map(coord => [coord[1], coord[0]]);
            const distanceKm = Number((data.routes[0].distance / 1000).toFixed(1));
            const durationMinutes = distanceKm > 0 ? Math.max(1, Math.round(data.routes[0].duration / 60)) : 0;

            const result = {
                latLngs: roadLatLngs,
                distanceKm: distanceKm,
                durationMinutes: durationMinutes
            };

            roadGeometryCache[coordString] = result;
            return result;
        }
    } catch (error) {
        // Layanan OSRM sibuk/offline: pakai estimasi cadangan tanpa mengganggu pengguna.
    }

    // gagal: true = layanan rute jalan tidak terjangkau, jarak yang ditampilkan 0 bukan berarti jaraknya memang 0
    return {
        latLngs: waypointsCoords,
        distanceKm: 0,
        durationMinutes: 0,
        gagal: true
    };
}

// 5. Render Jalur Jalan Raya Sesuai Urutan Dropdown Ritasi
let renderToken = 0;

async function renderMapRoutes(focusId = null) {
    const currentToken = ++renderToken;
    if (!petaTersedia) {
        updateKPIRute();
        return;
    }
    routeLayerGroup.clearLayers();
    const allCoordsBounds = [];

    for (const rute of listRute) {
        if (focusId && rute.id !== focusId) continue;

        const titikLengkap = rute.tpsIds
            .map(id => masterTitikLokasi.find(t => t.id === id))
            .filter(Boolean);

        if (titikLengkap.length < 2) continue;

        const st = statusRuteSaatIni(rute);
        const mati = st.status === "nonaktif";
        const warnaGaris = WARNA_JALUR_PETA;

        const rawWaypoints = titikLengkap.map(t => t.coords);
        allCoordsBounds.push(...rawWaypoints);

        const roadData = await getRoadGeometryFromOSRM(rawWaypoints);
        if (currentToken !== renderToken) return;

        if (roadData.distanceKm) {
            rute.estimasiJarak = roadData.distanceKm;
            rute.estimasiMenit = roadData.durationMinutes;
        }

        // Garis tepi putih
        L.polyline(roadData.latLngs, {
            color: "#ffffff",
            weight: focusId ? 9 : 6,
            opacity: 0.9
        }).addTo(routeLayerGroup);

        // Garis warna utama mengikuti jalan raya
        const polyline = L.polyline(roadData.latLngs, {
            color: warnaGaris,
            weight: focusId ? 6 : 4,
            opacity: 0.95,
            dashArray: mati ? "8 10" : null,
            lineJoin: "round"
        }).addTo(routeLayerGroup);

        polyline.bindPopup(`
            <div style="font-size:13px; line-height:1.5;">
                <strong style="color:${warnaGaris};">${escapeHTML(rute.kodeRute)} - ${escapeHTML(rute.namaRute)}</strong><br>
                ${mati ? `<b style="color:#991b1b;">NONAKTIF: armada sedang ${escapeHTML(st.gangguan.jenis.toLowerCase())}</b><br>` : ""}
                ${st.status === "dicover" ? `<b style="color:#92400e;">Dicover oleh ${escapeHTML(st.cover.pengganti)}</b><br>` : ""}
                Armada: <b>${escapeHTML(rute.armadaAssigned)}</b><br>
                ${escapeHTML(ringkasJadwal(rute.jadwal))}<br>
                Ritasi: <b>${sinkronRitasiRute(rute)}x</b> (patokan TPA Heuleut)<br>
                Jarak: <b>${rute.estimasiJarak} KM (~${rute.estimasiMenit || 0} Menit)</b>
            </div>
        `);

        titikLengkap.forEach((titik, idx) => {
            const isTPA = titik.tipe === "TPA";
            const marker = L.circleMarker(titik.coords, {
                radius: isTPA ? 10 : 7,
                fillColor: isTPA ? "#dc2626" : warnaGaris,
                color: "#ffffff",
                weight: 2.5,
                fillOpacity: 1
            }).addTo(routeLayerGroup);

            marker.bindPopup(`
                <div style="font-size:12.5px; line-height:1.45;">
                    <strong>Urutan 0${idx + 1}: ${escapeHTML(titik.nama)}</strong><br>
                    Kecamatan: ${escapeHTML(titik.kec)}<br>
                    Rute: ${escapeHTML(rute.namaRute)}
                </div>
            `);
        });
    }

    updateKPIRute();

    if (allCoordsBounds.length > 0 && currentToken === renderToken) {
        map.fitBounds(allCoordsBounds, { padding: [45, 45] });
    }
}

// Ritasi: jumlah kunjungan ke TPA patokan (TPA Heuleut) pada urutan titik rute.
function hitungRitasiRute(tpsIds) {
    return hitungRitasi(tpsIds, masterTitikLokasi);
}

function sinkronRitasiRute(rute) {
    if (!rute) return 0;
    rute.ritasi = hitungRitasiRute(rute.tpsIds || []);
    return rute.ritasi;
}

// 6. Update Statistik KPI
function updateKPIRute() {
    document.getElementById("statTotalRute").textContent = listRute.length;

    const tpsUnik = new Set();
    let totalKm = 0;
    let totalRitasi = 0;
    listRute.forEach(r => {
        sinkronRitasiRute(r);
        r.tpsIds.forEach(id => {
            const titik = masterTitikLokasi.find(t => t.id === id);
            if (titik && titik.tipe === "TPS") tpsUnik.add(id);
        });
        totalKm += Number(r.estimasiJarak) || 0;
        totalRitasi += Number(r.ritasi) || 0;
    });

    document.getElementById("statTotalTps").textContent = `${tpsUnik.size} Titik`;
    document.getElementById("statTotalJarak").textContent = `${totalKm.toFixed(1)} KM`;
    const elRitasi = document.getElementById("statTotalRitasi");
    if (elRitasi) elRitasi.textContent = String(totalRitasi);
}

// 7. Render Daftar Kartu Rute
function renderDaftarRute() {
    const keyword = normalisasiCari(document.getElementById("searchRute").value);
    const container = document.getElementById("ruteListContainer");

    // Pencarian hanya berdasarkan Kode Rute dan Plat Nomor armada
    const hasil = listRute.filter(r => {
        return normalisasiCari(r.kodeRute).includes(keyword) ||
               normalisasiCari(ambilPlat(r.armadaAssigned)).includes(keyword);
    });

    if (hasil.length === 0) {
        container.innerHTML = `<div style="text-align:center; padding:2rem; color:#64748b;">Tidak ada rute yang sesuai pencarian.</div>`;
        return;
    }

    container.innerHTML = hasil.map(rute => {
        const namaTitik = rute.tpsIds
            .map(id => {
                const loc = masterTitikLokasi.find(t => t.id === id);
                return loc ? loc.nama : id;
            })
            .join(" -> ");
        const sedangDitampilkan = rute.id === selectedRouteId;
        const st = statusRuteSaatIni(rute);
        let statusHtml = "";
        if (st.status === "nonaktif") {
            statusHtml = `<div class="rute-status nonaktif">Nonaktif: armada ${escapeHTML(ambilNamaArmada(rute.armadaAssigned))} sedang ${escapeHTML(st.gangguan.jenis.toLowerCase())}</div>`;
        } else if (st.status === "dicover") {
            statusHtml = `<div class="rute-status dicover">Dicover oleh ${escapeHTML(ambilNamaArmada(st.cover.pengganti))} (${escapeHTML(ambilPlat(st.cover.pengganti))})</div>`;
        }

        return `
            <div class="rute-card" style="border-left-color: ${WARNA_JALUR_PETA};">
                <div class="rute-card-top">
                    <div>
                        <span class="rute-kode">${escapeHTML(rute.kodeRute)}</span>
                        <div class="rute-title">${escapeHTML(rute.namaRute)}</div>
                    </div>
                </div>

                ${statusHtml}
                <div class="rute-armada-info">${escapeHTML(rute.armadaAssigned)}</div>
                <div class="rute-waypoints">${escapeHTML(namaTitik)}</div>

                <div class="rute-meta">
                    <div class="rute-info">
                        <span>${escapeHTML(ringkasJadwal(rute.jadwal))}</span>
                        <span>Ritasi: <b>${sinkronRitasiRute(rute)}x</b> (TPA Heuleut)</span>
                        <span>Jarak: <b>${rute.estimasiJarak} KM</b> (~${rute.estimasiMenit || 0} mnt)</span>
                    </div>
                    <div class="rute-actions">
                        <button class="btn btn-sm btn-edit" onclick="bukaEditRute(${rute.id})">Edit</button>
                        <button class="btn btn-sm btn-delete" onclick="hapusRute(${rute.id})">Hapus</button>
                    </div>
                </div>

                <button type="button" class="btn btn-sm btn-secondary btn-lihat-jalur${sedangDitampilkan ? " aktif" : ""}" onclick="sorotRute(${rute.id})">
                    ${sedangDitampilkan ? "Tampilkan Semua Jalur" : "Lihat Jalur di Peta"}
                </button>
            </div>
        `;
    }).join("");
}

// Tombol "Lihat Jalur di Peta" pada kartu: peta hanya menampilkan jalur rute itu.
// Klik lagi pada rute yang sama untuk kembali menampilkan semua jalur.
window.sorotRute = function(id) {
    selectedRouteId = selectedRouteId === id ? null : id;
    renderDaftarRute();
    renderMapRoutes(selectedRouteId);
    if (selectedRouteId !== null && petaTersedia) {
        document.getElementById("map").scrollIntoView({ behavior: "smooth", block: "nearest" });
    }
};

document.getElementById("btnResetPeta").addEventListener("click", () => {
    selectedRouteId = null;
    renderDaftarRute();
    renderMapRoutes(null);
});

// 8. Pilihan Supir & Kendaraan (dari database supir/kendaraan)
function bacaSupirTerdaftar() {
    return (Array.isArray(DataApp.data.supir) ? DataApp.data.supir : [])
        .filter(s => s && String(s.namaLengkap || "").trim() && String(s.noHp || "").trim())
        .map(s => ({
            id: Number(s.id),
            namaLengkap: String(s.namaLengkap).trim(),
            noHp: String(s.noHp).trim(),
        }));
}

function bacaKendaraanTerdaftar() {
    return (Array.isArray(DataApp.data.kendaraan) ? DataApp.data.kendaraan : [])
        .filter(k => k && String(k.kodeKendaraan || "").trim())
        .map(k => ({
            id: Number(k.id),
            kodeKendaraan: String(k.kodeKendaraan).trim(),
            noPolisi: String(k.noPolisi || "").trim(),
            jenisKendaraan: String(k.jenisKendaraan || "").trim(),
            merkKendaraan: String(k.merkKendaraan || "").trim(),
        }));
}

function muatPilihanSupir(supirTerpilihId = "") {
    const selectSupir = document.getElementById("supirRute");
    const daftar = bacaSupirTerdaftar();
    let opsi = `<option value="">-- Pilih Supir --</option>` + daftar.map(s =>
        `<option value="${s.id}">${escapeHTML(s.namaLengkap)} (${escapeHTML(s.noHp)})</option>`
    ).join("");

    if (daftar.length === 0) {
        opsi = `<option value="" selected disabled>Belum ada supir - tambahkan dulu di Data Armada</option>`;
    }
    selectSupir.innerHTML = opsi;
    if (supirTerpilihId && daftar.some(s => String(s.id) === String(supirTerpilihId))) {
        selectSupir.value = String(supirTerpilihId);
    }
}

function nopolKendaraan(k) { return String(k?.noPolisi || k?.kodeKendaraan || "").trim(); }
function labelKendaraanOpsi(k) {
    const nopol = nopolKendaraan(k);
    return `${k.kodeKendaraan}${k.merkKendaraan ? ` - ${k.merkKendaraan}` : ""}${nopol ? ` (${nopol})` : ""}`;
}

function muatPilihanKendaraan(jenisTruk = "", kendaraanIdTerpilih = "", nopolFallback = "") {
    const select = document.getElementById("kendaraanRute");
    const semua = bacaKendaraanTerdaftar();
    const daftar = jenisTruk ? semua.filter(k => k.jenisKendaraan === jenisTruk) : [];
    let opsi = `<option value="">-- ${jenisTruk ? "Pilih Kendaraan" : "Pilih Jenis Truk dulu"} --</option>`;

    if (jenisTruk && daftar.length === 0) {
        opsi = `<option value="" selected disabled>Belum ada kendaraan untuk jenis truk ini</option>`;
    } else {
        opsi += daftar.map(k => `<option value="${k.id}" data-nopol="${escapeHTML(nopolKendaraan(k))}">${escapeHTML(labelKendaraanOpsi(k))}</option>`).join("");
    }

    if (nopolFallback && !daftar.some(k => String(k.id) === String(kendaraanIdTerpilih) || nopolKendaraan(k) === nopolFallback)) {
        opsi = `<option value="" data-nopol="${escapeHTML(nopolFallback)}" selected>${escapeHTML(`Data lama (${nopolFallback}) - pilih kendaraan baru`)}</option>` + opsi;
    }

    select.innerHTML = opsi;
    if (kendaraanIdTerpilih && daftar.some(k => String(k.id) === String(kendaraanIdTerpilih))) {
        select.value = String(kendaraanIdTerpilih);
    } else if (nopolFallback) {
        const cocok = daftar.find(k => nopolKendaraan(k) === nopolFallback);
        if (cocok) select.value = String(cocok.id);
    }
}

function labelArmadaDariSupirKendaraan(supirId, kendaraanId) {
    const supir = bacaSupirTerdaftar().find(s => String(s.id) === String(supirId));
    const kendaraan = bacaKendaraanTerdaftar().find(k => String(k.id) === String(kendaraanId));
    const nama = supir ? supir.namaLengkap : "-";
    return `${nama} - ${nopolKendaraan(kendaraan)}`;
}

function cariSupirIdDariLabel(label) {
    const nama = ambilNamaArmada(label);
    const supir = bacaSupirTerdaftar().find(s => normalisasiCari(s.namaLengkap) === normalisasiCari(nama));
    return supir ? supir.id : "";
}

function cariKendaraanDariLabel(label) {
    const nopol = ambilPlat(label);
    const semua = bacaKendaraanTerdaftar();
    return semua.find(k => nopolKendaraan(k) === nopol) || semua.find(k => normalisasiCari(nopolKendaraan(k)) === normalisasiCari(nopol)) || null;
}
// 9. Pemilih Titik Rute: Kosong dari Awal (0 Baris) & Bebas Hapus Tanpa Batasan
function buildSelectOptionsHtml(selectedId = "") {
    const fasilitasUtama = masterTitikLokasi.filter(t => t.tipe !== "TPS");
    const daftarTps = masterTitikLokasi.filter(t => t.tipe === "TPS");

    const placeholderSelected = selectedId === "" ? "selected" : "";

    const renderGroup = (items) => items.map(loc => {
        const isSelected = loc.id === selectedId ? "selected" : "";
        const kec = loc.kec ? ` (Kec. ${escapeHTML(loc.kec)})` : "";
        return `<option value="${escapeHTML(loc.id)}" ${isSelected}>${escapeHTML(loc.nama)}${kec}</option>`;
    }).join("");

    return `
        <option value="" ${placeholderSelected}>-- Pilih Titik Lokasi / TPS --</option>
        <optgroup label="Fasilitas Utama (Pool & TPA Akhir)">
            ${renderGroup(fasilitasUtama)}
        </optgroup>
        <optgroup label="Titik TPS Pengangkutan Sampah">
            ${renderGroup(daftarTps)}
        </optgroup>
    `;
}

// Tampilkan pesan petunjuk jika belum ada satu pun baris titik rute
function cekPlaceholderKosong() {
    const container = document.getElementById("dropdownTpsContainer");
    const semuaBaris = container.querySelectorAll(".waypoint-row");
    const existingEmptyMsg = container.querySelector(".empty-waypoint-msg");

    if (semuaBaris.length === 0) {
        if (!existingEmptyMsg) {
            const msg = document.createElement("div");
            msg.className = "empty-waypoint-msg";
            msg.style.cssText = "text-align:center; padding: 1rem; color:#64748b; font-size:0.82rem; border:1px dashed #cbd5e1; border-radius:8px; background:#ffffff;";
            msg.innerHTML = `Belum ada titik rute yang ditambahkan.<br>Klik tombol <b>Tambah Titik Rute</b> di kanan atas untuk mulai memilih titik.`;
            container.appendChild(msg);
        }
    } else if (existingEmptyMsg) {
        existingEmptyMsg.remove();
    }
}

function tambahBarisDropdownTps(selectedId = "") {
    const container = document.getElementById("dropdownTpsContainer");

    // Hapus pesan kosong jika ada
    const existingEmptyMsg = container.querySelector(".empty-waypoint-msg");
    if (existingEmptyMsg) existingEmptyMsg.remove();

    const row = document.createElement("div");
    row.className = "waypoint-row";

    row.innerHTML = `
        <span class="waypoint-step-badge">1</span>
        <select class="select-tps-waypoint" required>
            ${buildSelectOptionsHtml(selectedId)}
        </select>
        <button type="button" class="btn-remove-step" title="Hapus titik ini">&times;</button>
    `;

    // Setiap kali user memilih lokasi di dropdown, langsung hitung jarak
    row.querySelector(".select-tps-waypoint").addEventListener("change", hitungJarakOtomatisForm);

    // Bebas hapus baris tanpa batasan alert!
    row.querySelector(".btn-remove-step").addEventListener("click", () => {
        row.remove();
        perbaruiNomorUrutDropdown();
        cekPlaceholderKosong();
        hitungJarakOtomatisForm();
    });

    container.appendChild(row);
    perbaruiNomorUrutDropdown();
}

function perbaruiNomorUrutDropdown() {
    const semuaBaris = document.querySelectorAll("#dropdownTpsContainer .waypoint-row");
    semuaBaris.forEach((row, index) => {
        const badge = row.querySelector(".waypoint-step-badge");
        badge.textContent = index + 1;
    });
}

// Default array kosong [] agar saat Buat Rute Baru dibuka, kotaknya kosong terlebih dahulu
function renderDropdownWaypoints(tpsIds = []) {
    const container = document.getElementById("dropdownTpsContainer");
    container.innerHTML = "";
    tpsIds.forEach(id => tambahBarisDropdownTps(id));
    cekPlaceholderKosong();
    hitungJarakOtomatisForm();
}

// Klik "+ Tambah Titik Rute" untuk menambah baris satu per satu
document.getElementById("btnTambahDropdownTps").addEventListener("click", () => {
    tambahBarisDropdownTps("");
    hitungJarakOtomatisForm();
});

// Kalkulasi Jarak Otomatis: Tetap 0 KM jika titik yang terisi kurang dari 2.
// Mengembalikan hasil OSRM ({ distanceKm, durationMinutes, gagal }) agar pemanggil tahu jika perhitungan gagal.
let tokenHitungJarak = 0;

async function hitungJarakOtomatisForm() {
    const token = ++tokenHitungJarak;
    const displayInput = document.getElementById("estimasiJarakDisplay");
    const hiddenKm = document.getElementById("estimasiJarak");
    const hiddenMenit = document.getElementById("estimasiMenit");
    const hiddenRitasi = document.getElementById("ritasiRute");
    const ritasiInfo = document.getElementById("ritasiInfo");

    const filledIds = Array.from(document.querySelectorAll(".select-tps-waypoint"))
        .map(sel => sel.value)
        .filter(val => val !== "");

    const ritasi = hitungRitasiRute(filledIds);
    if (hiddenRitasi) hiddenRitasi.value = String(ritasi);
    if (ritasiInfo) ritasiInfo.textContent = ritasi > 0 ? `${ritasi} ritasi (dihitung dari kunjungan ke TPA Heuleut)` : "0 ritasi (belum ada kunjungan ke TPA Heuleut)";

    // Jika 0 titik atau baru 1 titik (Titik A saja), jarak tetap 0 KM
    if (filledIds.length < 2) {
        hiddenKm.value = 0;
        hiddenMenit.value = 0;
        displayInput.value = "0 KM";
        return { distanceKm: 0, durationMinutes: 0, gagal: false };
    }

    const coordsList = filledIds
        .map(id => masterTitikLokasi.find(t => t.id === id)?.coords)
        .filter(Boolean);

    displayInput.value = "Menghitung rute jalan raya...";

    const roadInfo = await getRoadGeometryFromOSRM(coordsList);

    // Pilihan titik sudah berubah lagi selama menunggu: hasil lama tidak boleh menimpa hasil yang lebih baru
    if (token !== tokenHitungJarak) return roadInfo;

    hiddenKm.value = roadInfo.distanceKm;
    hiddenMenit.value = roadInfo.durationMinutes;
    displayInput.value = roadInfo.gagal
        ? "Jarak belum dapat dihitung (layanan peta tidak terjangkau)"
        : `${roadInfo.distanceKm} KM (Estimasi ~${roadInfo.durationMinutes} Menit via Jalan Raya)`;
    return roadInfo;
}

// ===== Form: Jadwal Tugas (dropdown Minggu + Hari per baris) =====
function bangunOpsiHari() {
    return `<option value="" selected disabled hidden>Pilih Hari</option>` +
        HARI.map(h => `<option value="${h}">${h}</option>`).join("");
}

function cekJadwalKosong() {
    const container = document.getElementById("jadwalContainer");
    const adaBaris = container.querySelectorAll(".jadwal-row").length > 0;
    const pesan = container.querySelector(".empty-jadwal-msg");

    if (!adaBaris && !pesan) {
        const msg = document.createElement("div");
        msg.className = "empty-jadwal-msg";
        msg.style.cssText = "text-align:center; padding: 1rem; color:#64748b; font-size:0.82rem; border:1px dashed #cbd5e1; border-radius:8px; background:#ffffff;";
        msg.innerHTML = `Belum ada jadwal tugas.<br>Klik tombol <b>Tambah Jadwal</b> di kanan atas untuk memilih minggu dan hari.`;
        container.appendChild(msg);
    } else if (adaBaris && pesan) {
        pesan.remove();
    }
}

function tambahBarisJadwal(nilai = { mingguKe: "", hari: "" }) {
    const container = document.getElementById("jadwalContainer");
    const pesan = container.querySelector(".empty-jadwal-msg");
    if (pesan) pesan.remove();

    const row = document.createElement("div");
    row.className = "waypoint-row jadwal-row";
    row.innerHTML = `
        <select class="select-minggu" required>
            <option value="" selected disabled hidden>Pilih Minggu ke-</option>
            <option value="1">Minggu 1</option>
            <option value="2">Minggu 2</option>
            <option value="semua">Setiap Minggu</option>
        </select>
        <select class="select-hari" required>
            ${bangunOpsiHari()}
        </select>
        <button type="button" class="btn-remove-step" title="Hapus jadwal ini">&times;</button>
    `;

    const mingguKe = normalisasiMingguKe(nilai.mingguKe ?? nilai.minggu);
    if (mingguKe) row.querySelector(".select-minggu").value = mingguKe;
    if (HARI.includes(nilai.hari)) row.querySelector(".select-hari").value = nilai.hari;

    row.querySelector(".btn-remove-step").addEventListener("click", () => {
        row.remove();
        cekJadwalKosong();
    });

    container.appendChild(row);
}

function renderBarisJadwal(daftar = []) {
    const container = document.getElementById("jadwalContainer");
    container.innerHTML = "";
    daftar.forEach(j => tambahBarisJadwal(j));
    cekJadwalKosong();
}

function bacaBarisJadwal() {
    return Array.from(document.querySelectorAll("#jadwalContainer .jadwal-row")).map(row => ({
        mingguKe: normalisasiMingguKe(row.querySelector(".select-minggu").value),
        hari: row.querySelector(".select-hari").value
    }));
}

document.getElementById("btnTambahJadwal").addEventListener("click", () => tambahBarisJadwal());

// ===== Panel: Jadwal Rotasi 2 Minggu (matriks armada x 14 hari) =====
// Tanpa pencarian, matriks hanya menampilkan beberapa armada yang punya jadwal agar tidak terlalu panjang
const BATAS_JADWAL_AWAL = 3;

// Semua armada: armada terdaftar + armada pada rute yang datanya sudah tidak ada
function daftarLabelArmada() {
    const label = bacaArmadaTerdaftar().map(labelArmada);
    listRute.forEach(r => {
        if (r.armadaAssigned && !label.includes(r.armadaAssigned)) label.push(r.armadaAssigned);
    });
    return label;
}

function armadaPunyaJadwal(label) {
    return listRute.some(r => {
        if (slotJadwal(r.jadwal).size === 0) return false;
        if (r.armadaAssigned === label) return true;
        const st = statusRuteSaatIni(r);
        return st.status === "dicover" && st.cover.pengganti === label; // armada pengganti juga dianggap bertugas
    });
}

// Saran pencarian jadwal: plat nomor semua armada (yang belum berjadwal juga ditandai)
function bangunSaranJadwal(kataKunci) {
    const k = normalisasiCari(kataKunci);
    if (!k) return [];

    const sudah = new Set();
    const hasil = [];
    daftarLabelArmada().forEach(label => {
        const plat = ambilPlat(label);
        if (plat && normalisasiCari(plat).includes(k) && !sudah.has(plat)) {
            sudah.add(plat);
            hasil.push({
                nilai: plat,
                jenis: armadaPunyaJadwal(label) ? "Berjadwal" : "Belum berjadwal",
                info: ambilNamaArmada(label)
            });
        }
    });
    return hasil.slice(0, 8);
}

function renderJadwalRotasi() {
    const tabel = document.getElementById("tabelJadwal");
    const singkat = ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"];

    // Pilih armada yang ditampilkan: hasil pencarian plat nomor, atau (awal) beberapa armada berjadwal
    const semuaLabel = daftarLabelArmada();
    const teksCari = document.getElementById("cariJadwal").value.trim();
    const kata = normalisasiCari(teksCari);
    const berjadwal = semuaLabel.filter(armadaPunyaJadwal);
    let daftarLabel;
    let pesanKosong;

    if (kata) {
        daftarLabel = semuaLabel.filter(l => normalisasiCari(ambilPlat(l)).includes(kata));
        pesanKosong = "Tidak ada armada dengan plat nomor tersebut.";
    } else {
        daftarLabel = berjadwal.slice(0, BATAS_JADWAL_AWAL);
        pesanKosong = "Belum ada armada yang memiliki jadwal. Atur jadwal pada form rute.";
    }

    let kepala = `<tr><th rowspan="2" class="kolom-armada">Armada</th><th colspan="7" class="kepala-minggu">Minggu 1</th><th colspan="7" class="kepala-minggu minggu-dua">Minggu 2</th></tr><tr>`;
    [1, 2].forEach(m => {
        singkat.forEach((h, i) => {
            kepala += `<th class="kepala-hari${m === 2 && i === 0 ? " minggu-dua" : ""}">${h}</th>`;
        });
    });
    kepala += "</tr>";

    const baris = daftarLabel.map(label => {
        const rutePunya = listRute.filter(r => r.armadaAssigned === label);
        // Rute milik armada lain yang sedang dicover oleh armada ini
        const ruteCover = listRute.filter(r => {
            const st = statusRuteSaatIni(r);
            return st.status === "dicover" && st.cover.pengganti === label;
        });
        const warnaChip = () => WARNA_JALUR_PETA;
        let sel = "";
        [1, 2].forEach(m => {
            HARI.forEach((hari, i) => {
                const ada = r => slotJadwal(r.jadwal).has(`${m}|${hari}`);
                const chipAsli = rutePunya.filter(ada).map(r => {
                    const st = statusRuteSaatIni(r);
                    const kelas = st.status === "aktif" ? "chip-rute" : "chip-rute nonaktif";
                    const judul = st.status === "aktif" ? r.namaRute
                        : `${r.namaRute} (${st.status === "dicover" ? "digantikan armada lain" : "nonaktif: armada bermasalah"})`;
                    return `<span class="${kelas}" style="border-left-color:${warnaChip(r)};" title="${escapeHTML(judul)}">${escapeHTML(r.kodeRute)}</span>`;
                }).join("");
                const chipCover = ruteCover.filter(ada).map(r =>
                    `<span class="chip-rute cover" style="border-left-color:${warnaChip(r)};" title="${escapeHTML(`Cover untuk ${r.namaRute} (armada ${ambilNamaArmada(r.armadaAssigned)})`)}">${escapeHTML(r.kodeRute)} (cover)</span>`
                ).join("");
                const chip = chipAsli + chipCover;
                sel += `<td class="${m === 2 && i === 0 ? "minggu-dua" : ""}">${chip}</td>`;
            });
        });
        const plat = ambilPlat(label);
        return `<tr><th class="kolom-armada" scope="row"><div class="armada-nama">${escapeHTML(ambilNamaArmada(label))}</div>${plat ? `<div class="armada-plat">${escapeHTML(plat)}</div>` : ""}</th>${sel}</tr>`;
    }).join("");

    tabel.innerHTML = `<thead>${kepala}</thead><tbody>${baris || `<tr><td colspan="15" class="jadwal-kosong">${escapeHTML(pesanKosong)}</td></tr>`}</tbody>`;
}

// ===== Ekspor Excel: semua armada terdaftar + jadwal rotasi 14 harinya =====
// Tidak terpengaruh pencarian/batas tampilan di layar: yang diekspor selalu semua armada terdaftar.
function susunDataEksporArmada(tanggal = new Date()) {
    const armada = bacaArmadaTerdaftar();
    const singkat = ["Sen", "Sel", "Rab", "Kam", "Jum", "Sab", "Min"];

    const kolomHari = [];
    [1, 2].forEach(m => singkat.forEach(h => kolomHari.push({ judul: `M${m} ${h}`, lebar: 10, tipe: "tengah" })));

    const baris = armada.map((a, i) => {
        const label = labelArmada(a);
        const rutePunya = listRute.filter(r => r.armadaAssigned === label);
        const jadwal = [];
        [1, 2].forEach(m => HARI.forEach(hari => {
            jadwal.push(rutePunya.filter(r => slotJadwal(r.jadwal).has(`${m}|${hari}`)).map(r => r.kodeRute).join(", "));
        }));
        return [i + 1, a.namaArmada, a.noPolisi || "", a.jenisTruk || "", a.namaSopir || "", a.kontakSopir || ""].concat(jadwal);
    });

    return {
        judul: "Data Armada & Jadwal Rotasi 2 Minggu",
        subjudul: `Dinas Lingkungan Hidup Kabupaten Majalengka  |  ${armada.length} armada terdaftar  |  Diekspor ${tanggalIndonesia(tanggal)}  |  M1 / M2 = Minggu 1 / Minggu 2`,
        namaSheet: "Armada dan Jadwal",
        bekuKolom: 3,
        kolom: [
            { judul: "No", lebar: 6, tipe: "tengah" },
            { judul: "Nama Armada", lebar: 30, tipe: "teks" },
            { judul: "No. Polisi", lebar: 14, tipe: "tengah" },
            { judul: "Jenis Truk", lebar: 17, tipe: "teks" },
            { judul: "Sopir Utama", lebar: 22, tipe: "teks" },
            { judul: "Kontak WhatsApp", lebar: 18, tipe: "teks" }
        ].concat(kolomHari),
        baris
    };
}

document.getElementById("btnEksporJadwal").addEventListener("click", () => {
    const data = susunDataEksporArmada();
    if (data.baris.length === 0) {
        notifikasi("Belum ada armada terdaftar untuk diekspor. Tambahkan armada di halaman Data Armada.");
        return;
    }
    try {
        unduhFileXlsx(buatFileXlsx(data), "armada-jadwal");
    } catch (err) {
        notifikasi("File Excel gagal dibuat. Coba muat ulang halaman.", "error");
    }
});

// 10. Kontrol Modal Tambah & Edit Rute
const modalRute = document.getElementById("modalRute");

document.getElementById("btnTambahRute").addEventListener("click", () => {
    document.getElementById("formRute").reset();
    document.getElementById("ruteId").value = "";
    document.getElementById("modalRuteTitle").textContent = "Buat Rute & Ritasi Baru";
    muatPilihanSupir();
    document.getElementById("jenisTrukRute").value = "";
    muatPilihanKendaraan("");
    // Kosongkan daftar titik rute terlebih dahulu (0 baris)
    renderDropdownWaypoints([]);
    renderBarisJadwal([{ mingguKe: "", hari: "" }]); // satu baris jadwal kosong siap diisi
    modalRute.classList.add("show");
});

window.bukaEditRute = function(id) {
    const item = listRute.find(r => r.id === id);
    if (!item) return;

    document.getElementById("modalRuteTitle").textContent = "Edit Rute & Ritasi Armada";
    document.getElementById("ruteId").value = item.id;
    document.getElementById("kodeRute").value = item.kodeRute;
    document.getElementById("namaRute").value = item.namaRute;
    muatPilihanSupir(cariSupirIdDariLabel(item.armadaAssigned));
    const k = cariKendaraanDariLabel(item.armadaAssigned); document.getElementById("jenisTrukRute").value = k ? k.jenisKendaraan : ""; muatPilihanKendaraan(k ? k.jenisKendaraan : "", k ? k.id : "", ambilPlat(item.armadaAssigned));
    renderBarisJadwal(item.jadwal.length ? item.jadwal : [{ mingguKe: "", hari: "" }]);

    renderDropdownWaypoints(item.tpsIds);
    modalRute.classList.add("show");
};

window.hapusRute = function(id) {
    const item = listRute.find(r => r.id === id);
    if (!item) return;
    if (confirm(`Hapus rute "${item.kodeRute} - ${item.namaRute}"?`)) {
        listRute = listRute.filter(r => r.id !== id);
        if (selectedRouteId === id) selectedRouteId = null;
        simpanRuteStorage();
        updateKPIRute();
        renderDaftarRute();
        renderJadwalRotasi();
        renderMapRoutes(selectedRouteId);
    }
};

function tutupModalRute() {
    modalRute.classList.remove("show");
}
document.getElementById("btnTutupModalRute").addEventListener("click", tutupModalRute);
document.getElementById("btnBatalRute").addEventListener("click", tutupModalRute);

// Simpan Form
document.addEventListener('change', function(e){
    if(e.target && e.target.id === 'jenisTrukRute'){ muatPilihanKendaraan(e.target.value); }
});

let sedangMenyimpan = false;

document.getElementById("formRute").addEventListener("submit", async function(e) {
    e.preventDefault();
    if (sedangMenyimpan) return; // cegah klik ganda saat hitungan jarak berjalan

    const selectedTpsIds = Array.from(document.querySelectorAll(".select-tps-waypoint"))
        .map(sel => sel.value)
        .filter(val => val !== "");

    if (selectedTpsIds.length < 2) {
        notifikasi("Mohon tambahkan dan pilih minimal 2 titik lokasi untuk menggambar jalur di peta!");
        return;
    }

    // Validasi jadwal tugas
    const jadwalForm = bacaBarisJadwal();
    if (jadwalForm.length === 0 || jadwalForm.some(j => !j.mingguKe || !j.hari)) {
        notifikasi("Mohon lengkapi jadwal tugas: pilih minggu dan hari pada setiap baris, atau hapus baris yang tidak dipakai.");
        return;
    }

    const slotDipakai = new Set();
    for (const sl of [...jadwalForm.flatMap(j => [...slotJadwal([j])])]) {
        if (slotDipakai.has(sl)) {
            notifikasi(`Jadwal ganda: ${labelSlot(sl)} dipilih lebih dari satu kali pada rute ini.`);
            return;
        }
        slotDipakai.add(sl);
    }

    const supirDipilihId = document.getElementById("supirRute").value;
    const jenisTrukDipilih = document.getElementById("jenisTrukRute").value;
    const kendaraanDipilihId = document.getElementById("kendaraanRute").value;
    if (!supirDipilihId) {
        notifikasi("Mohon pilih supir untuk rute ini.");
        return;
    }
    if (!jenisTrukDipilih) {
        notifikasi("Mohon pilih jenis truk untuk rute ini.");
        return;
    }
    if (!kendaraanDipilihId) {
        notifikasi("Mohon pilih kendaraan untuk rute ini.");
        return;
    }
    const armadaDipilih = labelArmadaDariSupirKendaraan(supirDipilihId, kendaraanDipilihId);
    const idSaatIni = document.getElementById("ruteId").value ? Number(document.getElementById("ruteId").value) : null;

    // Kode rute harus unik (huruf besar/kecil, spasi, dan tanda hubung diabaikan)
    const kodeBaru = document.getElementById("kodeRute").value.trim().toUpperCase();
    const kodeKembar = listRute.find(r => r.id !== idSaatIni && normalisasiCari(r.kodeRute) === normalisasiCari(kodeBaru));
    if (kodeKembar) {
        notifikasi(`Kode rute "${kodeBaru}" sudah dipakai oleh rute "${kodeKembar.namaRute}". Gunakan kode lain.`);
        return;
    }

    const bentrok = cariBentrokJadwal(armadaDipilih, jadwalForm, idSaatIni);
    if (bentrok.length > 0) {
        const rincian = bentrok.slice(0, 3).map(b => `${b.kode} pada ${labelSlot(b.slot)}`).join("; ");
        notifikasi(`Armada ini sudah bertugas di rute lain: ${rincian}${bentrok.length > 3 ? ", dan lainnya" : ""}. Pilih hari atau armada yang berbeda.`);
        return;
    }

    sedangMenyimpan = true;
    const tombolSimpan = this.querySelector('button[type="submit"]');
    if (tombolSimpan) tombolSimpan.disabled = true;

    try {
        const hasilJarak = await hitungJarakOtomatisForm();

        const idVal = document.getElementById("ruteId").value;
        const ruteLama = idVal ? listRute.find(r => r.id === Number(idVal)) : null;
        let jarakSimpan = Number(document.getElementById("estimasiJarak").value) || 0;
        let menitSimpan = Number(document.getElementById("estimasiMenit").value) || 0;

        if (hasilJarak && hasilJarak.gagal) {
            if (ruteLama && ruteLama.tpsIds.join("|") === selectedTpsIds.join("|")) {
                // Titik tidak berubah: pertahankan jarak yang sudah tersimpan
                jarakSimpan = ruteLama.estimasiJarak;
                menitSimpan = ruteLama.estimasiMenit;
            } else if (!confirm("Jarak rute tidak dapat dihitung karena layanan peta tidak terjangkau (periksa koneksi internet).\n\nRute akan disimpan dengan jarak 0 KM. Tetap simpan?")) {
                return;
            }
        }

        const salinanRute = JSON.stringify(listRute);
        const payload = {
            id: idVal ? Number(idVal) : buatIdRute(),
            kodeRute: kodeBaru,
            namaRute: document.getElementById("namaRute").value.trim(),
            armadaAssigned: armadaDipilih,
            jadwal: jadwalForm.map(j => ({ mingguKe: j.mingguKe, hari: j.hari })),
            estimasiJarak: jarakSimpan,
            estimasiMenit: menitSimpan,
            ritasi: hitungRitasiRute(selectedTpsIds),
            warnaJalur: WARNA_JALUR_PETA,
            tpsIds: selectedTpsIds
        };

        if (idVal) {
            const idx = listRute.findIndex(r => r.id === Number(idVal));
            if (idx !== -1) listRute[idx] = payload;
        } else {
            listRute.unshift(payload);
        }

        if (!simpanRuteStorage()) {
            listRute = JSON.parse(salinanRute); // batalkan perubahan di memori; pesan kesalahan sudah ditampilkan
            return;
        }
        selectedRouteId = payload.id;
        renderDaftarRute();
        renderJadwalRotasi();
        renderMapRoutes(payload.id);
        tutupModalRute();
    } finally {
        sedangMenyimpan = false;
        if (tombolSimpan) tombolSimpan.disabled = false;
    }
});

// ===== Pencarian dengan dropdown saran (dipakai pada daftar rute & jadwal rotasi) =====
// bangunSaran(teks) -> [{ nilai, jenis, info }]; saatBerubah() dipanggil tiap isi kolom berubah / saran dipilih
function aktifkanPencarianSaran({ input, kotak, bangunSaran, saatBerubah, pesanKosong }) {
    let daftar = [];
    let aktif = -1;

    function tutup() {
        kotak.hidden = true;
        kotak.innerHTML = "";
        daftar = [];
        aktif = -1;
    }

    function tampilkan() {
        aktif = -1;
        daftar = bangunSaran(input.value);

        if (input.value.trim() === "") {
            tutup();
            return;
        }

        if (daftar.length === 0) {
            kotak.innerHTML = `<li class="saran-kosong">${escapeHTML(pesanKosong)}</li>`;
        } else {
            kotak.innerHTML = daftar.map((sar, i) => `
                <li role="option" data-index="${i}">
                    <span class="saran-nilai">${escapeHTML(sar.nilai)}</span>
                    <span class="saran-jenis">${escapeHTML(sar.jenis)}</span>
                    <span class="saran-info">${escapeHTML(sar.info)}</span>
                </li>
            `).join("");
        }
        kotak.hidden = false;
    }

    function tandai() {
        kotak.querySelectorAll("li[data-index]").forEach(li => {
            const dipilih = Number(li.dataset.index) === aktif;
            li.classList.toggle("aktif", dipilih);
            if (dipilih && li.scrollIntoView) li.scrollIntoView({ block: "nearest" });
        });
    }

    function pilih(index) {
        const sar = daftar[index];
        if (!sar) return;
        input.value = sar.nilai;
        tutup();
        saatBerubah();
    }

    input.addEventListener("input", () => {
        saatBerubah();
        tampilkan();
    });

    input.addEventListener("focus", () => {
        if (input.value.trim() !== "") tampilkan();
    });

    input.addEventListener("keydown", (e) => {
        if (kotak.hidden || daftar.length === 0) return;

        if (e.key === "ArrowDown") {
            e.preventDefault();
            aktif = (aktif + 1) % daftar.length;
            tandai();
        } else if (e.key === "ArrowUp") {
            e.preventDefault();
            aktif = (aktif - 1 + daftar.length) % daftar.length;
            tandai();
        } else if (e.key === "Enter") {
            if (aktif >= 0) {
                e.preventDefault();
                pilih(aktif);
            }
        } else if (e.key === "Escape") {
            tutup();
        }
    });

    // mousedown (bukan click) agar input tidak kehilangan fokus sebelum pilihan terbaca
    kotak.addEventListener("mousedown", (e) => {
        e.preventDefault();
        const li = e.target.closest("li[data-index]");
        if (li) pilih(Number(li.dataset.index));
    });

    document.addEventListener("click", (e) => {
        const kotakCari = e.target.closest(".search-box");
        if (!kotakCari || !kotakCari.contains(input)) tutup();
    });
}

function bangunDaftarSaran(kataKunci) {
    const k = normalisasiCari(kataKunci);
    if (!k) return [];

    const kodeCocok = [];
    const platCocok = [];
    const kodeSudah = new Set();
    const platSudah = new Set();

    listRute.forEach(r => {
        const plat = ambilPlat(r.armadaAssigned);

        if (normalisasiCari(r.kodeRute).includes(k) && !kodeSudah.has(r.kodeRute)) {
            kodeSudah.add(r.kodeRute);
            kodeCocok.push({ nilai: r.kodeRute, jenis: "Kode Rute", info: r.namaRute });
        }
        if (plat && normalisasiCari(plat).includes(k) && !platSudah.has(plat)) {
            platSudah.add(plat);
            platCocok.push({ nilai: plat, jenis: "Plat Nomor", info: ambilNamaArmada(r.armadaAssigned) });
        }
    });

    return kodeCocok.concat(platCocok).slice(0, 8);
}

aktifkanPencarianSaran({
    input: document.getElementById("searchRute"),
    kotak: document.getElementById("saranPencarian"),
    bangunSaran: bangunDaftarSaran,
    saatBerubah: renderDaftarRute,
    pesanKosong: "Tidak ada kode rute atau plat nomor yang cocok"
});

aktifkanPencarianSaran({
    input: document.getElementById("cariJadwal"),
    kotak: document.getElementById("saranJadwal"),
    bangunSaran: bangunSaranJadwal,
    saatBerubah: renderJadwalRotasi,
    pesanKosong: "Tidak ada plat nomor yang cocok"
});

// Jalankan setelah data selesai dimuat dari server
DataApp.siap.then(() => {
    masterTitikLokasi = bacaLokasiAngkut();
    listRute = bacaRuteTersimpan();
    listGangguan = bacaGangguan();
    listCover = bacaCover();
    renderDaftarRute();
    renderJadwalRotasi();
    renderMapRoutes();
});

