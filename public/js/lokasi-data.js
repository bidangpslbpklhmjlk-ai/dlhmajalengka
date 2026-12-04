// File: public/js/lokasi-data.js
// Data & pembaca "Lokasi Angkut" yang dipakai bersama oleh halaman Lokasi Angkut dan halaman Rute.

const KEY_LOKASI = "dlh_lokasi_angkut";
const TIPE_LOKASI = ["POOL", "TPS", "TPA"];

function angkaAtauNaN(v) {
    if (v === null || v === undefined || String(v).trim() === "") return NaN;
    return Number(v);
}

// Rapikan satu data lokasi; kembalikan null jika datanya tidak layak dipakai
function normalisasiLokasi(item) {
    if (!item || typeof item !== "object") return null;

    const lat = angkaAtauNaN(Array.isArray(item.coords) ? item.coords[0] : undefined);
    const lng = angkaAtauNaN(Array.isArray(item.coords) ? item.coords[1] : undefined);
    const id = String(item.id || "").trim();
    const nama = String(item.nama || "").trim();

    if (!id || !nama || !TIPE_LOKASI.includes(item.tipe) || !Number.isFinite(lat) || !Number.isFinite(lng)) return null;

    return {
        id,
        nama,
        kec: String(item.kec || "").trim(),
        desa: String(item.desa || "").trim(),
        tipe: item.tipe,
        coords: [lat, lng],
        alamat: String(item.alamat || "").trim()
    };
}

// Data awal ada di seeder MongoDB. Tidak ada fallback hard-code di sini.
function bacaLokasiAngkut() {
    const data = DataApp.data.lokasi;
    return Array.isArray(data) ? data.map(normalisasiLokasi).filter(Boolean) : [];
}