// File: public/js/rute-data.js
// Data & pembantu bersama untuk ARMADA dan RUTE + JADWAL, dipakai halaman Data Armada, Rute, dan Rute Tambahan.
// Urutan muat: rute-data.js -> gangguan-data.js -> skrip halaman.
// (File ini tidak boleh mendeklarasikan let/const bernama listRute, listArmada, dll. karena dipakai skrip halaman.)

const STORAGE_KEY = "dlh_rute_ritasi_v3"; // harus sama dengan KEY_RUTE di lokasi.js
const KEY_ARMADA = "dlh_armada_data";

const HARI = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];
const MINGGU_VALID = ["1", "2", "semua"];
const WARNA_JALUR_PETA = "#069cf9";

// Data awal tidak disimpan lagi di JS. Sumbernya: seeder MongoDB (database/seeders/DataAwalSeeder.php).

// ===== Penyimpanan =====
// Baca dari state DataApp yang sudah dimuat dari /api/data. Salinan dibuat agar caller bebas mengubahnya.
function bacaStorage(key, cadangan) {
    const peta = {
        dlh_armada_data: "armada",
        dlh_rute_ritasi_v3: "rute",
        dlh_gangguan_armada: "gangguan",
        dlh_cover_rute: "cover",
    };
    const kunci = peta[key];
    if (kunci && Array.isArray(DataApp.data[kunci])) {
        return DataApp.data[kunci].map((item) => ({ ...item }));
    }
    return Array.isArray(cadangan) ? cadangan.map((item) => ({ ...item })) : [];
}

// ===== Armada =====
// Label armada = acuan armada pada rute, gangguan, dan cover: "<nama> - <no. polisi>"
function labelArmada(a) {
    return `${a.namaArmada} - ${a.noPolisi}`;
}

const PEMISAH_LABEL = " - ";

function ambilPlat(label) {
    const teks = String(label || "");
    const i = teks.lastIndexOf(PEMISAH_LABEL);
    return i === -1 ? "" : teks.slice(i + PEMISAH_LABEL.length).trim();
}

function ambilNamaArmada(label) {
    const teks = String(label || "");
    const i = teks.lastIndexOf(PEMISAH_LABEL);
    return (i === -1 ? teks : teks.slice(0, i)).trim();
}

// Armada terdaftar (tanpa foto, agar ringan); data rusak atau tanpa nama/plat dibuang
function bacaArmadaTerdaftar() {
    return bacaStorage(KEY_ARMADA, [])
        .filter(a => a && typeof a === "object" && String(a.namaArmada || "").trim() && String(a.noPolisi || "").trim())
        .map(a => ({
            id: a.id,
            namaArmada: String(a.namaArmada).trim(),
            noPolisi: String(a.noPolisi).trim(),
            jenisTruk: String(a.jenisTruk || "").trim(),
            namaSopir: String(a.namaSopir || "").trim(),
            kontakSopir: String(a.kontakSopir || "").trim()
        }));
}

// ===== Pencarian =====
// Huruf kecil tanpa spasi/tanda baca, supaya "E 8102 V", "e8102v", dan "rt-mjl 01" tetap cocok
function normalisasiCari(teks) {
    return String(teks === undefined || teks === null ? "" : teks).toLowerCase().replace(/[^a-z0-9]/g, "");
}

// ===== Jadwal rotasi 2 minggu =====
// Format kanonik: [{ mingguKe: "1" | "2" | "semua", hari: "Senin".."Minggu" }]
// Kompatibilitas: masih menerima format lama { minggu, hari }.
function normalisasiMingguKe(nilai) {
    const raw = String(nilai ?? "").trim().toLowerCase();
    if (raw === "semua" || raw === "all") return "semua";
    if (raw === "1" || raw === "2") return raw;
    return "";
}

function normalisasiJadwal(daftar) {
    if (!Array.isArray(daftar)) return [];
    return daftar
        .map(j => {
            if (!j || typeof j !== "object") return null;
            const mingguKe = normalisasiMingguKe(j.mingguKe ?? j.minggu);
            const hari = HARI.includes(j.hari) ? j.hari : "";
            if (!mingguKe || !hari) return null;
            return { mingguKe, hari };
        })
        .filter(Boolean);
}

// Kumpulan slot "<mingguKe>|<hari>" (mingguKe "semua" dibuka menjadi minggu 1 dan 2)
function slotJadwal(jadwal) {
    const hasil = new Set();
    normalisasiJadwal(jadwal).forEach(j => {
        (j.mingguKe === "semua" ? ["1", "2"] : [j.mingguKe]).forEach(m => hasil.add(`${m}|${j.hari}`));
    });
    return hasil;
}

// "1|Senin" -> "Senin Minggu 1"
function labelSlot(slot) {
    const [mingguKe, hari] = String(slot).split("|");
    return `${hari} Minggu ${mingguKe}`;
}

// Ringkasan jadwal untuk kartu rute & pesan, mis. "Setiap minggu: Senin, Kamis"
function ringkasJadwal(jadwal) {
    const slot = slotJadwal(jadwal);
    if (slot.size === 0) return "Belum dijadwalkan";

    const hariPada = m => HARI.filter(h => slot.has(`${m}|${h}`));
    const m1 = hariPada("1");
    const m2 = hariPada("2");

    if (m1.length > 0 && m1.join() === m2.join()) {
        return m1.length === HARI.length ? "Setiap hari" : `Setiap minggu: ${m1.join(", ")}`;
    }
    const bagian = [];
    if (m1.length) bagian.push(`Minggu 1: ${m1.join(", ")}`);
    if (m2.length) bagian.push(`Minggu 2: ${m2.join(", ")}`);
    return bagian.join("; ");
}

// ===== Rute =====
function adalahPatokanRitasi(titik) {
    if (!titik || typeof titik !== "object") return false;
    if (String(titik.tipe || "").toUpperCase() !== "TPA") return false;
    const identitas = `${String(titik.id || "")} ${String(titik.nama || "")}`.toLowerCase();
    return identitas.includes("heuleut");
}

function hitungRitasi(tpsIds, daftarLokasi) {
    const ids = Array.isArray(tpsIds) ? tpsIds : [];
    const lokasi = Array.isArray(daftarLokasi) ? daftarLokasi : [];
    return ids.reduce((total, id) => {
        const titik = lokasi.find(l => String(l.id) === String(id));
        return total + (adalahPatokanRitasi(titik) ? 1 : 0);
    }, 0);
}

// Rapikan satu rute; kembalikan null jika datanya tidak layak dipakai
function normalisasiRute(r) {
    if (!r || typeof r !== "object") return null;
    const id = Number(r.id);
    const kodeRute = String(r.kodeRute || "").trim();
    if (!Number.isFinite(id) || id <= 0 || !kodeRute) return null;

    const jarak = Number(r.estimasiJarak);
    const menit = Number(r.estimasiMenit);
    const ritasi = Number(r.ritasi);
    return {
        id,
        kodeRute,
        namaRute: String(r.namaRute || "").trim(),
        armadaAssigned: String(r.armadaAssigned || "").trim(),
        jadwal: normalisasiJadwal(r.jadwal),
        estimasiJarak: Number.isFinite(jarak) && jarak >= 0 ? jarak : 0,
        estimasiMenit: Number.isFinite(menit) && menit >= 0 ? menit : 0,
        ritasi: Number.isFinite(ritasi) && ritasi >= 0 ? Math.floor(ritasi) : 0,
        warnaJalur: WARNA_JALUR_PETA,
        tpsIds: Array.isArray(r.tpsIds) ? r.tpsIds.map(x => String(x)).filter(Boolean) : []
    };
}

// Daftar rute tersimpan. Rute dimulai kosong; admin menambahkannya lewat halaman Rute Pengangkutan.
function bacaRuteTersimpan() {
    return bacaStorage(STORAGE_KEY, []).map(normalisasiRute).filter(Boolean);
}
