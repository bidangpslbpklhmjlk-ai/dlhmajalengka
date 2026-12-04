// File: public/js/rute-tambahan.js
// Halaman Rute Tambahan: lapor gangguan armada -> rute terdampak nonaktif otomatis -> tunjuk armada pengganti (cover).
// Memerlukan: pembuat-xlsx.js, rute-data.js, gangguan-data.js (dimuat lebih dulu).

let listArmada = [];
let listRute = [];
let listGangguan = [];
let listCover = [];

function dua(n) {
    return String(n).padStart(2, "0");
}

function hariIniIso() {
    const t = new Date();
    return `${t.getFullYear()}-${dua(t.getMonth() + 1)}-${dua(t.getDate())}`;
}

function formatTanggal(iso) {
    if (!tanggalIsoValid(iso)) return "-";
    const [y, m, d] = iso.split("-").map(Number);
    return tanggalIndonesia(new Date(y, m - 1, d));
}

// ===== Penyimpanan ke server =====
function simpanKeStorage() {
    DataApp.data.gangguan = listGangguan;
    DataApp.data.cover = listCover;
    DataApp.simpan();
    return true;
}

// Jalankan perubahan data lalu kirim ke server.
function lakukanPerubahan(ubah) {
    ubah();
    return simpanKeStorage();
}

function idBaru(daftar) {
    return Math.max(0, ...daftar.map(x => Number(x.id) || 0)) + 1;
}

// ===== Pemberitahuan =====
let timerNotifikasi = null;
function tampilkanNotifikasi(pesan, peringatan = false) {
    const el = document.getElementById("notifikasi");
    el.textContent = pesan;
    el.className = peringatan ? "notifikasi peringatan" : "notifikasi";
    el.hidden = false;
    if (timerNotifikasi) clearTimeout(timerNotifikasi);
    timerNotifikasi = setTimeout(() => { el.hidden = true; }, 9000);
}

// ===== Pembantu data =====
// Daftar pilihan gangguan: nama supir + kendaraan yang dipakai supirnya.
// Sumber utama = penugasan rute ("Nama Supir - No Polisi"); cadangan = Data Armada (namaSopir).
function bacaKendaraanTerdaftar() {
    return (Array.isArray(DataApp.data.kendaraan) ? DataApp.data.kendaraan : [])
        .filter(k => k && (String(k.noPolisi || "").trim() || String(k.kodeKendaraan || "").trim()))
        .map(k => ({
            id: k.id,
            kodeKendaraan: String(k.kodeKendaraan || "").trim(),
            noPolisi: String(k.noPolisi || "").trim(),
            jenisKendaraan: String(k.jenisKendaraan || "").trim(),
            merkKendaraan: String(k.merkKendaraan || "").trim()
        }));
}

function nopolKendaraan(k) {
    return String((k && (k.noPolisi || k.kodeKendaraan)) || "").trim();
}

function kendaraanDariNopol(nopol) {
    const target = normalisasiCari(nopol);
    if (!target) return null;
    return bacaKendaraanTerdaftar().find(k => normalisasiCari(nopolKendaraan(k)) === target) || null;
}

function jenisKendaraanDariLabel(label) {
    const kendaraan = kendaraanDariNopol(ambilPlat(label));
    if (kendaraan && kendaraan.jenisKendaraan) return kendaraan.jenisKendaraan;
    const armada = armadaTerdaftar(label);
    return (armada && armada.jenisTruk) || "";
}

function daftarPilihanArmadaGangguan() {
    const hasil = [];
    const labelTerpakai = new Set();
    const nopolTerpakai = new Set();
    const tambah = (label, namaSupir, nopol) => {
        const kunciLabel = normalisasiCari(label);
        const kunciNopol = normalisasiCari(nopol);
        if (!kunciLabel || labelTerpakai.has(kunciLabel)) return;
        if (kunciNopol && nopolTerpakai.has(kunciNopol)) return;
        labelTerpakai.add(kunciLabel);
        if (kunciNopol) nopolTerpakai.add(kunciNopol);
        const kendaraan = kendaraanDariNopol(nopol);
        const armada = listArmada.find(a => normalisasiCari(a.noPolisi) === kunciNopol);
        const jenis = (kendaraan && kendaraan.jenisKendaraan) || (armada && armada.jenisTruk) || "";
        hasil.push({
            label,
            namaSupir: String(namaSupir || ambilNamaArmada(label) || "-").trim(),
            nopol: String(nopol || ambilPlat(label) || "").trim(),
            jenis
        });
    };

    // 1) Dari rute: label sudah berbentuk "Nama Supir - No Polisi" = kendaraan yang benar-benar dipakai.
    listRute.forEach(r => {
        if (!r.armadaAssigned) return;
        tambah(r.armadaAssigned, ambilNamaArmada(r.armadaAssigned), ambilPlat(r.armadaAssigned));
    });

    // 2) Cadangan dari Data Armada yang sudah punya nama supir (mis. belum dibuat rutenya).
    listArmada.forEach(a => {
        const namaSopir = String(a.namaSopir || "").trim();
        if (!namaSopir || namaSopir === "-") return;
        const nopol = String(a.noPolisi || "").trim();
        tambah(`${namaSopir} - ${nopol}`, namaSopir, nopol);
    });

    return hasil.sort((a, b) => a.namaSupir.localeCompare(b.namaSupir, "id"));
}

function teksPilihanArmada(item) {
    const kendaraan = [item.nopol, item.jenis ? `(${item.jenis})` : ""].filter(Boolean).join(" ");
    return kendaraan ? `${item.namaSupir} \u2014 ${kendaraan}` : `${item.namaSupir} \u2014 kendaraan belum diisi`;
}

function armadaTerdaftar(label) {
    const exact = listArmada.find(a => labelArmada(a) === label);
    if (exact) return exact;
    // Pengganti disimpan sebagai "Nama Supir - No Polisi"; cocokkan kendaraannya lewat nopol.
    const nopol = normalisasiCari(ambilPlat(label));
    if (!nopol) return null;
    return listArmada.find(a => normalisasiCari(a.noPolisi) === nopol) || null;
}

function bacaSupirTerdaftar() {
    return (Array.isArray(DataApp.data.supir) ? DataApp.data.supir : [])
        .filter(s => s && String(s.namaLengkap || "").trim())
        .map(s => ({
            id: s.id,
            namaLengkap: String(s.namaLengkap).trim(),
            noHp: String(s.noHp || "").trim()
        }));
}

// Supir yang sibuk pada slot jadwal rute ini (sedang bertugas di rute lain, armadanya gangguan, atau jadi cover).
function supirSibukUntukRute(rute) {
    const slot = slotJadwal(rute.jadwal);
    const sibuk = new Set();
    const tandai = (label) => {
        const nama = normalisasiCari(ambilNamaArmada(label));
        if (nama) sibuk.add(nama);
    };
    listRute.forEach(r => {
        if (r.id === rute.id || !r.armadaAssigned) return;
        if (slotJadwal(r.jadwal).some(sl => slot.has(sl))) tandai(r.armadaAssigned);
    });
    listGangguan.filter(g => g.status === "Berlangsung").forEach(g => tandai(g.armada));
    listCover.forEach(c => {
        if (c.ruteId === rute.id) return;
        const g = listGangguan.find(x => x.id === c.gangguanId && x.status === "Berlangsung");
        if (!g) return;
        const r2 = listRute.find(x => x.id === c.ruteId);
        if (!r2 || !slotJadwal(r2.jadwal).some(sl => slot.has(sl))) return;
        tandai(c.pengganti);
    });
    return sibuk;
}

// Supir yang masih tersedia untuk rute ini (belum bertugas pada slot jadwal yang sama).
function daftarSupirTersedia(rute) {
    const sibuk = supirSibukUntukRute(rute);
    const hasil = [];
    const sudah = new Set();
    const tambah = (nama, noHp, id) => {
        const bersih = String(nama || "").trim();
        const kunci = normalisasiCari(bersih);
        if (!kunci || bersih === "-" || sudah.has(kunci) || sibuk.has(kunci)) return;
        sudah.add(kunci);
        hasil.push({ id: id ?? null, namaLengkap: bersih, noHp: String(noHp || "").trim() });
    };
    bacaSupirTerdaftar().forEach(s => tambah(s.namaLengkap, s.noHp, s.id));
    // Cadangan: nama sopir dari Data Armada yang belum ada di master supir.
    listArmada.forEach(a => {
        const nama = String(a.namaSopir || "").trim();
        if (!nama || nama === "-") return;
        tambah(nama, a.kontakSopir);
    });
    // Cadangan: nama supir dari penugasan rute (label "Nama Supir - No Polisi").
    listRute.forEach(r => {
        if (!r.armadaAssigned) return;
        tambah(ambilNamaArmada(r.armadaAssigned), "");
    });
    return hasil.sort((a, b) => a.namaLengkap.localeCompare(b.namaLengkap, "id"));
}

function kontakSupir(nama, armada) {
    const target = normalisasiCari(nama);
    if (!target) return "";
    const s = bacaSupirTerdaftar().find(x => normalisasiCari(x.namaLengkap) === target);
    if (s && s.noHp) return s.noHp;
    if (armada && normalisasiCari(armada.namaSopir) === target && armada.kontakSopir) return armada.kontakSopir;
    return "";
}

function gangguanAktifArmada(label) {
    return listGangguan.find(g => g.status === "Berlangsung" && g.armada === label) || null;
}

function statusSaatIni(rute) {
    return statusRute(rute, listGangguan, listCover);
}

function ruteTerdampakSekarang() {
    const hasil = listRute
        .map(r => ({ rute: r, st: statusSaatIni(r) }))
        .filter(x => x.st.status !== "aktif");
    // Yang belum dicover tampil lebih dulu
    return hasil.sort((a, b) => (a.st.status === "nonaktif" ? 0 : 1) - (b.st.status === "nonaktif" ? 0 : 1) || a.rute.kodeRute.localeCompare(b.rute.kodeRute));
}

function urutanGangguan() {
    return listGangguan.slice().sort((a, b) => {
        const sa = a.status === "Berlangsung" ? 0 : 1;
        const sb = b.status === "Berlangsung" ? 0 : 1;
        return sa - sb || String(b.tanggal).localeCompare(String(a.tanggal)) || b.id - a.id;
    });
}

// Tautan WhatsApp ke supir pengganti dengan pesan siap kirim
function tautanWhatsApp(rute, st) {
    const pengganti = armadaTerdaftar(st.cover.pengganti);
    const nomor = nomorWhatsApp(st.cover.supirKontak || (pengganti ? pengganti.kontakSopir : ""));
    if (!nomor) return "";
    const namaSupir = st.cover.supirPengganti || ambilNamaArmada(st.cover.pengganti);
    const sopir = namaSupir ? `Pak ${namaSupir}` : "Pak";
    const pesan = `Halo ${sopir}, mohon bertugas sebagai pengganti pada rute ${rute.kodeRute} (${rute.namaRute}) ` +
        `dengan jadwal ${ringkasJadwal(rute.jadwal)}, menggantikan armada ${ambilNamaArmada(rute.armadaAssigned)} ` +
        `(${ambilPlat(rute.armadaAssigned)}) yang sedang ${st.gangguan.jenis.toLowerCase()}. Terima kasih. - DLH Kab. Majalengka`;
    return `https://wa.me/${nomor}?text=${encodeURIComponent(pesan)}`;
}

// ===== Render =====
function renderKPI() {
    const terdampak = ruteTerdampakSekarang();
    const armadaBermasalah = new Set(listGangguan.filter(g => g.status === "Berlangsung").map(g => g.armada));
    document.getElementById("statArmadaBermasalah").textContent = armadaBermasalah.size;
    document.getElementById("statRuteTerdampak").textContent = terdampak.length;
    document.getElementById("statSudahDicover").textContent = terdampak.filter(x => x.st.status === "dicover").length;
    document.getElementById("statBelumDicover").textContent = terdampak.filter(x => x.st.status === "nonaktif").length;
}

function renderTerdampak() {
    const tbody = document.getElementById("tabelTerdampakBody");
    const daftar = ruteTerdampakSekarang();

    if (daftar.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty">Tidak ada rute terdampak. Semua armada berjadwal dalam kondisi aktif.</td></tr>`;
        return;
    }

    tbody.innerHTML = daftar.map(({ rute, st }) => {
        const dicover = st.status === "dicover";
        let pengganti = `<span class="sel-kecil">-</span>`;
        let tombolWa = "";
        if (dicover) {
            const a = armadaTerdaftar(st.cover.pengganti);
            pengganti = `
                <strong>${escapeHTML(ambilNamaArmada(st.cover.pengganti))}</strong><br>
                <span class="sel-kecil">${escapeHTML(ambilPlat(st.cover.pengganti))}${a && a.jenisTruk ? ` &middot; ${escapeHTML(a.jenisTruk)}` : ""}</span>
                ${st.cover.catatan ? `<br><span class="sel-kecil">${escapeHTML(st.cover.catatan)}</span>` : ""}
            `;
            const url = tautanWhatsApp(rute, st);
            if (url) tombolWa = `<a class="btn btn-sm btn-secondary" href="${escapeHTML(url)}" target="_blank" rel="noopener">WhatsApp</a>`;
        }

        return `
            <tr>
                <td>
                    <span class="kode-rute">${escapeHTML(rute.kodeRute)}</span><br>
                    <strong>${escapeHTML(rute.namaRute)}</strong>
                </td>
                <td>
                    <strong>${escapeHTML(ambilNamaArmada(rute.armadaAssigned))}</strong><br>
                    <span class="sel-kecil">${escapeHTML(ambilPlat(rute.armadaAssigned))}</span><br>
                    <span class="badge badge-jenis-gangguan">${escapeHTML(st.gangguan.jenis)}</span>
                </td>
                <td>${escapeHTML(ringkasJadwal(rute.jadwal))}</td>
                <td><span class="badge ${dicover ? "badge-dicover" : "badge-belum-dicover"}">${dicover ? "Dicover" : "Belum dicover"}</span></td>
                <td>${pengganti}</td>
                <td class="aksi-rt">
                    <button class="btn btn-sm btn-edit" data-aksi="pilih" data-id="${rute.id}">${dicover ? "Ganti" : "Pilih Pengganti"}</button>
                    ${dicover ? `<button class="btn btn-sm btn-delete" data-aksi="batal" data-id="${rute.id}">Batalkan</button>` : ""}
                    ${tombolWa}
                </td>
            </tr>
        `;
    }).join("");
}

function ruteDariGangguan(g) {
    return listRute.filter(r => r.armadaAssigned === g.armada);
}

function renderGangguan() {
    const tbody = document.getElementById("tabelGangguanBody");
    const filter = document.getElementById("filterStatusGangguan").value;
    const daftar = urutanGangguan().filter(g => !filter || filter === "ALL" || g.status === filter);

    if (daftar.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="empty">Belum ada data gangguan armada.</td></tr>`;
        return;
    }

    tbody.innerHTML = daftar.map(g => {
        const rute = ruteDariGangguan(g);
        const chip = rute.length
            ? rute.map(r => {
                const c = listCover.find(x => x.gangguanId === g.id && x.ruteId === r.id);
                return `<span class="chip-rute-kecil" title="${escapeHTML(r.namaRute)}">${escapeHTML(r.kodeRute)}${c ? ` &rarr; ${escapeHTML(ambilNamaArmada(c.pengganti))}` : ""}</span>`;
            }).join("")
            : `<span class="sel-kecil">Tidak ada rute</span>`;
        const berlangsung = g.status === "Berlangsung";

        return `
            <tr>
                <td>${escapeHTML(formatTanggal(g.tanggal))}</td>
                <td>
                    <strong>${escapeHTML(ambilNamaArmada(g.armada))}</strong><br>
                    <span class="sel-kecil">${escapeHTML(ambilPlat(g.armada))}</span>
                </td>
                <td>${jenisKendaraanDariLabel(g.armada) ? escapeHTML(jenisKendaraanDariLabel(g.armada)) : `<span class="sel-kecil">-</span>`}</td>
                <td><span class="badge badge-jenis-gangguan">${escapeHTML(g.jenis)}</span></td>
                <td>${chip}</td>
                <td>
                    <span class="badge ${berlangsung ? "badge-status-berlangsung" : "badge-status-selesai"}">${escapeHTML(g.status)}</span>
                    ${!berlangsung && g.selesaiTanggal ? `<br><span class="sel-kecil">${escapeHTML(formatTanggal(g.selesaiTanggal))}</span>` : ""}
                </td>
                <td>${g.keterangan ? escapeHTML(g.keterangan) : `<span class="sel-kecil">-</span>`}</td>
                <td class="aksi-rt">
                    ${berlangsung ? `<button class="btn btn-sm btn-edit" data-aksi="selesai" data-id="${g.id}">Tandai Selesai</button>` : ""}
                    <button class="btn btn-sm btn-delete" data-aksi="hapus" data-id="${g.id}">Hapus</button>
                </td>
            </tr>
        `;
    }).join("");
}

function renderSemua() {
    renderKPI();
    renderTerdampak();
    renderGangguan();
}

document.getElementById("filterStatusGangguan").addEventListener("change", renderGangguan);

// ===== Modal: Laporkan Gangguan =====
const modalGangguan = document.getElementById("modalGangguan");
const elArmadaG = document.getElementById("armadaGangguan");
const elTanggalG = document.getElementById("tanggalGangguan");

function ringkasDampak(label) {
    const rute = ruteTerdampakArmada(label, listRute);
    if (rute.length === 0) {
        return `Armada ini belum memiliki rute terjadwal, jadi tidak ada rute yang terdampak.`;
    }
    return `Rute yang <b>otomatis nonaktif</b>:<br>` +
        rute.map(r => `&bull; <b>${escapeHTML(r.kodeRute)}</b> ${escapeHTML(r.namaRute)} (${escapeHTML(ringkasJadwal(r.jadwal))})`).join("<br>") +
        `<br>Setelah disimpan, Anda bisa langsung menunjuk armada pengganti.`;
}

function isiPilihanArmadaGangguan() {
    const tersedia = daftarPilihanArmadaGangguan().filter(x => !gangguanAktifArmada(x.label));
    if (!tersedia.length) {
        elArmadaG.innerHTML = `<option value="" selected disabled hidden>Belum ada supir/kendaraan terdaftar</option>`;
        return;
    }
    elArmadaG.innerHTML = `<option value="" selected disabled hidden>Pilih Supir &amp; Kendaraan</option>` +
        tersedia.map(x => `<option value="${escapeHTML(x.label)}">${escapeHTML(teksPilihanArmada(x))}</option>`).join("");
}

elArmadaG.addEventListener("change", () => {
    document.getElementById("dampakPreview").innerHTML = elArmadaG.value ? ringkasDampak(elArmadaG.value) : "Pilih supir & kendaraan untuk melihat rute yang terdampak.";
});

let fotoBuktiGangguanBase64 = "";
document.getElementById("fotoBuktiGangguan").addEventListener("change", (e) => {
    const file = e.target.files && e.target.files[0];
    const prev = document.getElementById("previewFotoGangguan");
    if (!file) { fotoBuktiGangguanBase64 = ""; prev.style.display="none"; prev.src=""; return; }
    if (!file.type.startsWith("image/") || file.size > 2 * 1024 * 1024) { DataApp.notifikasi("Foto bukti harus gambar maksimal 2MB.", "peringatan"); e.target.value=""; return; }
    const reader = new FileReader();
    reader.onload = () => { fotoBuktiGangguanBase64 = String(reader.result); prev.src=fotoBuktiGangguanBase64; prev.style.display="block"; };
    reader.readAsDataURL(file);
});

document.getElementById("btnLaporGangguan").addEventListener("click", () => {
    document.getElementById("formGangguan").reset();
    fotoBuktiGangguanBase64 = "";
    const prev = document.getElementById("previewFotoGangguan"); prev.src=""; prev.style.display="none";
    isiPilihanArmadaGangguan();
    elTanggalG.value = hariIniIso();
    elTanggalG.max = hariIniIso();
    document.getElementById("dampakPreview").textContent = "Pilih supir & kendaraan untuk melihat rute yang terdampak.";
    modalGangguan.classList.add("show");
});

function tutupModalGangguan() {
    modalGangguan.classList.remove("show");
}
document.getElementById("btnTutupGangguan").addEventListener("click", tutupModalGangguan);
document.getElementById("btnBatalGangguan").addEventListener("click", tutupModalGangguan);

document.getElementById("formGangguan").addEventListener("submit", function (e) {
    e.preventDefault();

        const armada = elArmadaG.value;
    const jenis = document.getElementById("jenisGangguan").value;
    const kategoriPenyebab = document.getElementById("kategoriPenyebab").value;
    const tanggal = elTanggalG.value;
    const waktuMulai = document.getElementById("waktuMulaiGangguan").value;
    const waktuSelesai = document.getElementById("waktuSelesaiGangguan").value;
    const lokasiKejadian = document.getElementById("lokasiKejadianGangguan").value.trim();
    const statusPersetujuanCover = document.getElementById("statusPersetujuanCover").value;
    const keterangan = document.getElementById("keteranganGangguan").value.trim();

    if (!armada || !jenis) {
        notifikasi("Mohon pilih supir/kendaraan dan jenis gangguan.");
        return;
    }
    if (!tanggalIsoValid(tanggal)) {
        notifikasi("Tanggal kejadian belum valid.");
        return;
    }
    if (tanggal > hariIniIso()) {
        notifikasi("Tanggal kejadian tidak boleh di masa depan.");
        return;
    }
    if (gangguanAktifArmada(armada)) {
        notifikasi("Armada ini sudah tercatat sedang bermasalah. Tandai selesai dulu gangguan sebelumnya.");
        return;
    }

    const terdampak = ruteTerdampakArmada(armada, listRute);
    const berhasil = lakukanPerubahan(() => {
        listGangguan.push({ id: idBaru(listGangguan), armada, jenis, kategoriPenyebab, tanggal, waktuMulai, waktuSelesai, lokasiKejadian, titikTerdampak: [], keterangan, fotoBukti: fotoBuktiGangguanBase64 || "", status: "Berlangsung", selesaiTanggal: "", statusPersetujuanCover });
    });
    if (!berhasil) return;

    renderSemua();
    tutupModalGangguan();
    tampilkanNotifikasi(terdampak.length > 0
        ? `Gangguan ${ambilNamaArmada(armada)} tercatat. ${terdampak.length} rute otomatis nonaktif: ${terdampak.map(r => r.kodeRute).join(", ")}. Silakan pilih armada pengganti.`
        : `Gangguan ${ambilNamaArmada(armada)} tercatat. Armada ini tidak memiliki rute terjadwal.`, terdampak.length > 0);
});

// ===== Modal: Pilih Armada Pengganti =====
const modalCover = document.getElementById("modalCover");
const elPenggantiC = document.getElementById("penggantiCover");
const elSupirC = document.getElementById("supirPengganti");
let kandidatSaatIni = [];

function dataKandidat() {
    return { armada: listArmada, rute: listRute, gangguan: listGangguan, cover: listCover };
}

function kandidatTerpilih() {
    return kandidatSaatIni.find(x => x.label === elPenggantiC.value) || null;
}

function tampilkanDetailPengganti() {
    const kotak = document.getElementById("detailPengganti");
    const k = kandidatTerpilih();
    if (!k) {
        kotak.hidden = true;
        return;
    }
    const a = k.armada;
    const ruteId = Number(document.getElementById("coverRuteId").value);
    const rute = listRute.find(r => r.id === ruteId);
    const asal = rute ? armadaTerdaftar(rute.armadaAssigned) : null;
    let catatanJenis = "";
    if (asal && asal.jenisTruk && a.jenisTruk && asal.jenisTruk !== a.jenisTruk) {
        catatanJenis = `Jenis truk berbeda (${asal.jenisTruk} &rarr; ${a.jenisTruk}), pastikan kapasitas dan alat angkutnya sesuai.`;
    }
    const supirNama = elSupirC.value || k.namaSupir || "-";
    const kontak = kontakSupir(supirNama, a) || "-";
    kotak.className = asal && asal.jenisTruk && a.jenisTruk && asal.jenisTruk !== a.jenisTruk ? "kotak-info peringatan" : "kotak-info";
    kotak.innerHTML = `Supir: <b>${escapeHTML(supirNama)}</b> &middot; WhatsApp: <b>${escapeHTML(kontak)}</b><br>Kendaraan: <b>${escapeHTML(k.nopol || "-")}</b> &middot; Jenis: <b>${escapeHTML(a.jenisTruk || "-")}</b>${catatanJenis ? `<br>${catatanJenis}` : ""}`;
    kotak.hidden = false;
}

function pilihSupirDefault() {
    const k = kandidatTerpilih();
    const favorit = k ? normalisasiCari(k.namaSupir) : "";
    const opsi = Array.from(elSupirC.options).filter(o => o.value);
    if (favorit) {
        const cocok = opsi.find(o => normalisasiCari(o.value) === favorit);
        if (cocok) { elSupirC.value = cocok.value; tampilkanDetailPengganti(); return; }
    }
    if (!elSupirC.value && opsi.length) elSupirC.value = opsi[0].value;
    tampilkanDetailPengganti();
}

elPenggantiC.addEventListener("change", pilihSupirDefault);
elSupirC.addEventListener("change", tampilkanDetailPengganti);

function bukaModalCover(ruteId) {
    const rute = listRute.find(r => r.id === ruteId);
    if (!rute) return;
    const st = statusSaatIni(rute);
    if (st.status === "aktif") return;

    const asal = armadaTerdaftar(rute.armadaAssigned);
    document.getElementById("coverRuteId").value = String(rute.id);
    document.getElementById("judulModalCover").textContent = st.status === "dicover" ? "Ganti Supir/Armada Pengganti" : "Pilih Supir & Armada Pengganti";
    document.getElementById("infoRuteCover").innerHTML =
        `Rute <b>${escapeHTML(rute.kodeRute)}</b> - ${escapeHTML(rute.namaRute)}<br>` +
        `Armada asal: <b>${escapeHTML(ambilNamaArmada(rute.armadaAssigned))}</b> (${escapeHTML(ambilPlat(rute.armadaAssigned))})${asal && asal.jenisTruk ? `, ${escapeHTML(asal.jenisTruk)}` : ""} &middot; ${escapeHTML(st.gangguan.jenis)}<br>` +
        `Jadwal: ${escapeHTML(ringkasJadwal(rute.jadwal))}`;

    kandidatSaatIni = hitungKandidatPengganti(rute, dataKandidat());
    // Hanya tampilkan armada yang benar-benar tersedia (tidak sedang beroperasi/rusak/sedang cover).
    const tersedia = kandidatSaatIni.filter(k => k.status === "tersedia");
    const nopolTerpilih = st.status === "dicover" ? normalisasiCari(ambilPlat(st.cover.pengganti)) : "";

    if (tersedia.length === 0) {
        elPenggantiC.innerHTML = `<option value="" selected disabled hidden>Belum ada armada pengganti (semua sedang beroperasi)</option>`;
    } else {
        elPenggantiC.innerHTML = `<option value="" selected disabled hidden>Pilih Armada Pengganti</option>` +
            tersedia.map(k => {
                const nama = k.namaSupir && k.namaSupir !== "-" ? k.namaSupir : "Supir belum diisi";
                const teks = `${nama} \u2014 ${k.nopol || "-"}${k.jenisTruk ? ` (${k.jenisTruk})` : ""}`;
                return `<option value="${escapeHTML(k.label)}">${escapeHTML(teks)}</option>`;
            }).join("");
    }
    const cocokTerpilih = tersedia.find(k => nopolTerpilih && normalisasiCari(k.nopol) === nopolTerpilih);
    if (cocokTerpilih) elPenggantiC.value = cocokTerpilih.label;

    // Supir yang masih tersedia pada slot jadwal rute ini.
    const daftarSupir = daftarSupirTersedia(rute);
    elSupirC.innerHTML = `<option value="" selected disabled hidden>Pilih Supir Pengganti</option>` +
        daftarSupir.map(s => `<option value="${escapeHTML(s.namaLengkap)}">${escapeHTML(s.namaLengkap)}${s.noHp ? ` (${escapeHTML(s.noHp)})` : ""}</option>`).join("");
    const supirTerpilih = st.status === "dicover" ? (st.cover.supirPengganti || ambilNamaArmada(st.cover.pengganti)) : "";
    const cocokSupir = supirTerpilih
        ? daftarSupir.find(s => normalisasiCari(s.namaLengkap) === normalisasiCari(supirTerpilih))
        : null;
    if (cocokSupir) elSupirC.value = cocokSupir.namaLengkap;
    else pilihSupirDefault();

    document.getElementById("catatanCover").value = st.status === "dicover" ? (st.cover.catatan || "") : "";
    tampilkanDetailPengganti();
    modalCover.classList.add("show");
}

function tutupModalCover() {
    modalCover.classList.remove("show");
}
document.getElementById("btnTutupCover").addEventListener("click", tutupModalCover);
document.getElementById("btnBatalCover").addEventListener("click", tutupModalCover);

document.getElementById("formCover").addEventListener("submit", function (e) {
    e.preventDefault();

    const ruteId = Number(document.getElementById("coverRuteId").value);
    const rute = listRute.find(r => r.id === ruteId);
    const labelPengganti = elPenggantiC.value;
    const supirNama = elSupirC.value;
    const catatan = document.getElementById("catatanCover").value.trim();
    if (!rute || !labelPengganti || !supirNama) {
        notifikasi("Mohon pilih armada dan supir pengganti.");
        return;
    }

    const st = statusSaatIni(rute);
    if (st.status === "aktif") {
        notifikasi("Rute ini sudah tidak terdampak gangguan.");
        tutupModalCover();
        renderSemua();
        return;
    }

    // Periksa ulang ketersediaan armada & supir saat disimpan
    const kandidat = hitungKandidatPengganti(rute, dataKandidat()).find(k => k.label === labelPengganti);
    if (!kandidat || kandidat.status !== "tersedia") {
        notifikasi(kandidat ? `Armada tersebut tidak dapat dipilih: ${kandidat.alasan}.` : "Armada pengganti tidak tersedia.");
        return;
    }
    const supirValid = daftarSupirTersedia(rute).find(s => normalisasiCari(s.namaLengkap) === normalisasiCari(supirNama));
    if (!supirValid) {
        notifikasi("Supir tersebut sedang bertugas pada jadwal ini.");
        return;
    }

    const nopol = String(kandidat.nopol || kandidat.armada.noPolisi || "").trim();
    const pengganti = `${supirNama} - ${nopol}`;
    const supirKontak = kontakSupir(supirNama, kandidat.armada) || supirValid.noHp || "";

    const berhasil = lakukanPerubahan(() => {
        listCover = listCover.filter(c => !(c.gangguanId === st.gangguan.id && c.ruteId === rute.id));
        listCover.push({ id: idBaru(listCover), gangguanId: st.gangguan.id, ruteId: rute.id, pengganti, supirPengganti: supirNama, supirKontak, catatan, tanggal: hariIniIso() });
    });
    if (!berhasil) return;

    renderSemua();
    tutupModalCover();
    tampilkanNotifikasi(`Rute ${rute.kodeRute} sekarang dicover oleh ${supirNama} (${nopol}).`);
});

// ===== Aksi pada tabel =====
function batalkanCover(ruteId) {
    const rute = listRute.find(r => r.id === ruteId);
    if (!rute) return;
    const st = statusSaatIni(rute);
    if (st.status !== "dicover") return;
    if (!confirm(`Batalkan armada pengganti untuk rute ${rute.kodeRute}? Rute akan kembali nonaktif sampai ada pengganti baru.`)) return;

    const berhasil = lakukanPerubahan(() => {
        listCover = listCover.filter(c => c.id !== st.cover.id);
    });
    if (!berhasil) return;
    renderSemua();
    tampilkanNotifikasi(`Pengganti rute ${rute.kodeRute} dibatalkan. Rute kembali nonaktif.`, true);
}

function tandaiSelesai(id) {
    const g = listGangguan.find(x => x.id === id);
    if (!g || g.status !== "Berlangsung") return;
    const rute = ruteDariGangguan(g);
    if (!confirm(`Tandai gangguan armada ${ambilNamaArmada(g.armada)} sebagai selesai?\n\n` +
        (rute.length ? `Rute ${rute.map(r => r.kodeRute).join(", ")} akan aktif kembali dan armada penggantinya dibebaskan.` : "Armada ini akan kembali aktif."))) return;

    const berhasil = lakukanPerubahan(() => {
        g.status = "Selesai";
        g.selesaiTanggal = hariIniIso();
    });
    if (!berhasil) return;
    renderSemua();
    tampilkanNotifikasi(`Gangguan ${ambilNamaArmada(g.armada)} selesai.${rute.length ? ` Rute ${rute.map(r => r.kodeRute).join(", ")} aktif kembali.` : ""}`);
}

function hapusGangguan(id) {
    const g = listGangguan.find(x => x.id === id);
    if (!g) return;
    if (!confirm(`Hapus catatan gangguan armada ${ambilNamaArmada(g.armada)} (${formatTanggal(g.tanggal)})?\n\nPenugasan armada pengganti yang terkait ikut dihapus.`)) return;

    const berhasil = lakukanPerubahan(() => {
        listGangguan = listGangguan.filter(x => x.id !== id);
        listCover = listCover.filter(c => c.gangguanId !== id);
    });
    if (!berhasil) return;
    renderSemua();
    tampilkanNotifikasi("Catatan gangguan dihapus.");
}

document.getElementById("tabelTerdampakBody").addEventListener("click", (e) => {
    const tombol = e.target.closest("button[data-aksi]");
    if (!tombol) return;
    const id = Number(tombol.dataset.id);
    if (tombol.dataset.aksi === "pilih") bukaModalCover(id);
    else if (tombol.dataset.aksi === "batal") batalkanCover(id);
});

document.getElementById("tabelGangguanBody").addEventListener("click", (e) => {
    const tombol = e.target.closest("button[data-aksi]");
    if (!tombol) return;
    const id = Number(tombol.dataset.id);
    if (tombol.dataset.aksi === "selesai") tandaiSelesai(id);
    else if (tombol.dataset.aksi === "hapus") hapusGangguan(id);
});

// ===== Ekspor Excel: riwayat gangguan & armada pengganti =====
function susunDataEksporGangguan(tanggal = new Date()) {
    const daftar = urutanGangguan();
    const baris = daftar.map((g, i) => {
        const rute = ruteDariGangguan(g);
        const pengganti = rute.map(r => {
            const c = listCover.find(x => x.gangguanId === g.id && x.ruteId === r.id);
            return c ? `${r.kodeRute}: ${ambilNamaArmada(c.pengganti)} (${ambilPlat(c.pengganti)})` : "";
        }).filter(Boolean);
        return [
            i + 1,
            formatTanggal(g.tanggal),
            ambilNamaArmada(g.armada),
            ambilPlat(g.armada),
            jenisKendaraanDariLabel(g.armada),
            g.jenis,
            g.status,
            g.status === "Selesai" ? formatTanggal(g.selesaiTanggal) : "",
            rute.map(r => r.kodeRute).join(", "),
            pengganti.join("; "),
            g.keterangan
        ];
    });

    return {
        judul: "Riwayat Gangguan Armada & Armada Pengganti",
        subjudul: `Dinas Lingkungan Hidup Kabupaten Majalengka  |  ${daftar.length} catatan gangguan  |  Diekspor ${tanggalIndonesia(tanggal)}`,
        namaSheet: "Gangguan Armada",
        bekuKolom: 3,
        kolom: [
            { judul: "No", lebar: 6, tipe: "tengah" },
            { judul: "Tanggal Kejadian", lebar: 18, tipe: "tengah" },
            { judul: "Armada", lebar: 28, tipe: "teks" },
            { judul: "No. Polisi", lebar: 14, tipe: "tengah" },
            { judul: "Jenis Kendaraan", lebar: 18, tipe: "teks" },
            { judul: "Jenis Gangguan", lebar: 16, tipe: "teks" },
            { judul: "Status", lebar: 13, tipe: "tengah" },
            { judul: "Selesai Pada", lebar: 18, tipe: "tengah" },
            { judul: "Rute Terdampak", lebar: 24, tipe: "teks" },
            { judul: "Armada Pengganti", lebar: 44, tipe: "teks" },
            { judul: "Keterangan", lebar: 36, tipe: "teks" }
        ],
        baris
    };
}

document.getElementById("btnEksporGangguan").addEventListener("click", () => {
    const data = susunDataEksporGangguan();
    if (data.baris.length === 0) {
        notifikasi("Belum ada catatan gangguan untuk diekspor.");
        return;
    }
    try {
        unduhFileXlsx(buatFileXlsx(data), "gangguan-armada");
    } catch (err) {
        notifikasi("File Excel gagal dibuat. Coba muat ulang halaman.", "error");
    }
});

// Jalankan setelah data selesai dimuat dari server
DataApp.siap.then(() => {
    listArmada = bacaArmadaTerdaftar();
    listRute = bacaRuteTersimpan();
    listGangguan = bacaGangguan();
    listCover = bacaCover();
    renderSemua();
});