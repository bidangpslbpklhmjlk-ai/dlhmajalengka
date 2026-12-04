// File: public/js/gangguan-data.js
// Data & aturan GANGGUAN ARMADA dan ARMADA PENGGANTI (cover), dipakai halaman Rute dan Rute Tambahan.
// Memerlukan public/js/rute-data.js dimuat lebih dulu.
//
// Aturan utama:
// - Armada dengan gangguan "Berlangsung" membuat semua rutenya otomatis NONAKTIF.
// - Rute nonaktif yang diberi armada pengganti berstatus DICOVER (tetap beroperasi memakai armada lain).
// - Saat gangguan ditandai "Selesai", rute otomatis AKTIF kembali dan armada pengganti dibebaskan.

const KEY_GANGGUAN = "dlh_gangguan_armada";
const KEY_COVER = "dlh_cover_rute";
const JENIS_GANGGUAN = ["Kecelakaan", "Rusak / Mogok", "Perawatan", "Tidak Aktif"];

function angkaPositif(v) {
    const n = Number(v);
    return Number.isFinite(n) && n > 0 ? Math.floor(n) : NaN;
}

// Tanggal berformat YYYY-MM-DD yang benar-benar ada di kalender
function tanggalIsoValid(t) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(t || ""));
    if (!m) return false;
    const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    return d.getFullYear() === Number(m[1]) && d.getMonth() === Number(m[2]) - 1 && d.getDate() === Number(m[3]);
}

const KATEGORI_PENYEBAB = ["Mogok", "Ban bocor", "Kecelakaan", "Cuaca/Jalan", "Sakit", "Perawatan", "Lainnya"];

function normalisasiGangguan(g) {
    if (!g || typeof g !== "object") return null;
    const id = angkaPositif(g.id);
    const armada = String(g.armada || "").trim();
    if (!Number.isFinite(id) || !armada || !JENIS_GANGGUAN.includes(g.jenis)) return null;
    const kategori = KATEGORI_PENYEBAB.includes(g.kategoriPenyebab) ? g.kategoriPenyebab : "";
    const waktu = v => /^([01]\d|2[0-3]):[0-5]\d$/.test(String(v || "")) ? String(v) : "";
    const sp = ["Pending", "Disetujui", "Ditolak"].includes(g.statusPersetujuanCover) ? g.statusPersetujuanCover : "";
    return {
        id,
        armada,
        jenis: g.jenis,
        kategoriPenyebab: kategori,
        tanggal: tanggalIsoValid(g.tanggal) ? g.tanggal : "",
        waktuMulai: waktu(g.waktuMulai),
        waktuSelesai: waktu(g.waktuSelesai),
        lokasiKejadian: String(g.lokasiKejadian || "").trim(),
        titikTerdampak: Array.isArray(g.titikTerdampak) ? g.titikTerdampak.map(x => String(x)).filter(Boolean) : [],
        keterangan: String(g.keterangan || "").trim(),
        fotoBukti: String(g.fotoBukti || ""),
        status: g.status === "Selesai" ? "Selesai" : "Berlangsung",
        selesaiTanggal: tanggalIsoValid(g.selesaiTanggal) ? g.selesaiTanggal : "",
        statusPersetujuanCover: sp
    };
}

function normalisasiCover(c) {
    if (!c || typeof c !== "object") return null;
    const id = angkaPositif(c.id);
    const gangguanId = angkaPositif(c.gangguanId);
    const ruteId = angkaPositif(c.ruteId);
    const pengganti = String(c.pengganti || "").trim();
    if (!Number.isFinite(id) || !Number.isFinite(gangguanId) || !Number.isFinite(ruteId) || !pengganti) return null;
    return {
        id,
        gangguanId,
        ruteId,
        pengganti,
        catatan: String(c.catatan || "").trim(),
        tanggal: tanggalIsoValid(c.tanggal) ? c.tanggal : ""
    };
}

function bacaDaftarAman(key, normalisasi) {
    const data = bacaStorage(key, []);
    return data.map(normalisasi).filter(Boolean);
}

function bacaGangguan() {
    return bacaDaftarAman(KEY_GANGGUAN, normalisasiGangguan);
}

function bacaCover() {
    return bacaDaftarAman(KEY_COVER, normalisasiCover);
}

// Status sebuah rute berdasarkan gangguan armada & penugasan pengganti
function statusRute(rute, daftarGangguan, daftarCover) {
    const gangguan = daftarGangguan.find(g => g.status === "Berlangsung" && g.armada === rute.armadaAssigned);
    if (!gangguan) return { status: "aktif" };
    const cover = daftarCover.find(c => c.gangguanId === gangguan.id && c.ruteId === rute.id);
    return cover ? { status: "dicover", gangguan, cover } : { status: "nonaktif", gangguan };
}

// Rute milik sebuah armada yang punya jadwal (rute yang akan terdampak jika armada bermasalah)
function ruteTerdampakArmada(label, daftarRute) {
    return daftarRute.filter(r => r.armadaAssigned === label && slotJadwal(r.jadwal).size > 0);
}

// Nomor WhatsApp format internasional untuk tautan wa.me (kosong jika nomor tidak layak)
function nomorWhatsApp(teks) {
    let digit = String(teks || "").replace(/\D/g, "");
    if (!digit) return "";
    if (digit.startsWith("62")) { /* sudah format internasional */ }
    else if (digit.startsWith("0")) digit = "62" + digit.slice(1);
    else if (digit.startsWith("8")) digit = "62" + digit;
    return digit.length >= 10 && digit.length <= 15 ? digit : "";
}

// Daftar armada pengganti untuk sebuah rute, diurutkan dari yang paling cocok.
// data = { armada, rute, gangguan, cover } (armada: data Data Armada, lainnya sudah dinormalisasi)
// Hasil: [{ label, armada, nopol, namaSupir, jenisTruk, status: "tersedia" | "bentrok" | "gangguan", alasan, jenisSama, peringkat }]
function nopolDariLabelArmada(label) {
    return normalisasiCari(ambilPlat(label));
}

function hitungKandidatPengganti(rute, data) {
    const slotRute = slotJadwal(rute.jadwal);
    const gangguanAktif = data.gangguan.filter(g => g.status === "Berlangsung");
    const nopolAsal = nopolDariLabelArmada(rute.armadaAssigned);
    const asal = data.armada.find(a => normalisasiCari(a.noPolisi) === nopolAsal)
        || data.armada.find(a => labelArmada(a) === rute.armadaAssigned);
    const jenisAsal = asal && asal.jenisTruk ? asal.jenisTruk : "";

    // Label rute (nama supir - nopol) dipakai agar konsisten dengan penugasan yang sebenarnya.
    const labelUntukNopol = (nopolKey) => {
        const r = data.rute.find(x => nopolDariLabelArmada(x.armadaAssigned) === nopolKey);
        return r ? r.armadaAssigned : "";
    };

    const sudah = new Set();
    const hasil = data.armada.map(a => {
        const nopol = String(a.noPolisi || "").trim();
        const nopolKey = normalisasiCari(nopol);
        if (!nopolKey || nopolKey === nopolAsal || sudah.has(nopolKey)) return null;
        sudah.add(nopolKey);

        const label = labelUntukNopol(nopolKey) || labelArmada(a);
        const namaSopir = String(a.namaSopir || "").trim();
        const namaSupir = namaSopir && namaSopir !== "-" ? namaSopir : ambilNamaArmada(label);
        const jenisSama = !!jenisAsal && a.jenisTruk === jenisAsal;

        const g = gangguanAktif.find(x => nopolDariLabelArmada(x.armada) === nopolKey);
        if (g) {
            return { label, armada: a, nopol, namaSupir, jenisTruk: a.jenisTruk || "", status: "gangguan", alasan: `Sedang gangguan (${g.jenis})`, jenisSama, peringkat: 3 };
        }

        // Bentrok dengan rute miliknya sendiri (cocokkan lewat nomor polisi)
        const bentrok = [];
        data.rute.forEach(r => {
            if (r.id === rute.id || nopolDariLabelArmada(r.armadaAssigned) !== nopolKey) return;
            slotJadwal(r.jadwal).forEach(sl => {
                if (slotRute.has(sl)) bentrok.push(`${r.kodeRute} ${labelSlot(sl)}`);
            });
        });
        // Bentrok dengan tugas cover lain yang masih berjalan
        data.cover.forEach(c => {
            if (nopolDariLabelArmada(c.pengganti) !== nopolKey || c.ruteId === rute.id) return;
            if (!gangguanAktif.some(x => x.id === c.gangguanId)) return;
            const r2 = data.rute.find(x => x.id === c.ruteId);
            if (!r2) return;
            slotJadwal(r2.jadwal).forEach(sl => {
                if (slotRute.has(sl)) bentrok.push(`cover ${r2.kodeRute} ${labelSlot(sl)}`);
            });
        });

        if (bentrok.length > 0) {
            const ringkas = bentrok.slice(0, 2).join("; ") + (bentrok.length > 2 ? ", dst." : "");
            return { label, armada: a, nopol, namaSupir, jenisTruk: a.jenisTruk || "", status: "bentrok", alasan: `Bentrok jadwal: ${ringkas}`, jenisSama, peringkat: 2 };
        }
        return { label, armada: a, nopol, namaSupir, jenisTruk: a.jenisTruk || "", status: "tersedia", alasan: jenisSama ? "Tersedia, jenis truk sama" : "Tersedia", jenisSama, peringkat: jenisSama ? 0 : 1 };
    }).filter(Boolean);

    return hasil.sort((x, y) => x.peringkat - y.peringkat || x.label.localeCompare(y.label));
}