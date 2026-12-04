// File: public/js/api.js
// Lapisan data tunggal. Menggantikan localStorage: semua halaman memuat/menyimpan lewat /api/data.
// Dimuat paling awal di semua halaman.

(function () {
    const KUNCI = ["armada", "supir", "kendaraan", "lokasi", "rute", "gangguan", "cover"];

    const state = {
        data: { armada: [], supir: [], kendaraan: [], lokasi: [], rute: [], gangguan: [], cover: [], publik: {} }
    };

    let tandaiSelesai;
    const siap = new Promise((resolve) => { tandaiSelesai = resolve; });

    // Notifikasi pengganti alert(): satu toast untuk seluruh aplikasi.
    function notifikasi(pesan, tipe = "info") {
        let kotak = document.getElementById("dlh-toast");
        if (!kotak) {
            kotak = document.createElement("div");
            kotak.id = "dlh-toast";
            kotak.setAttribute("role", "status");
            kotak.setAttribute("aria-live", "polite");
            Object.assign(kotak.style, {
                position: "fixed", right: "20px", bottom: "20px", zIndex: "9999",
                display: "flex", flexDirection: "column", gap: "8px", maxWidth: "360px"
            });
            (document.body || document.documentElement).appendChild(kotak);
        }

        const item = document.createElement("div");
        const warna = { info: "#0ea5e9", sukses: "#069cf9", error: "#dc2626", peringatan: "#d97706" };
        Object.assign(item.style, {
            background: warna[tipe] || warna.info,
            color: "#fff", padding: "12px 16px", borderRadius: "8px",
            boxShadow: "0 6px 20px rgba(0,0,0,.18)", fontSize: "14px",
            lineHeight: "1.5", whiteSpace: "pre-line"
        });
        item.textContent = String(pesan);
        kotak.appendChild(item);
        window.setTimeout(() => item.remove(), tipe === "error" ? 7000 : 4000);
    }

    // Sanitasi teks sebelum masuk ke innerHTML.
    function escapeHTML(str) {
        return String(str === undefined || str === null ? "" : str).replace(/[&<>"']/g, (m) => ({
            "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
        }[m]));
    }

    async function muat() {
        try {
            const respons = await fetch("/api/data", {
                headers: { Accept: "application/json" },
                credentials: "same-origin"
            });
            if (!respons.ok) throw new Error("HTTP " + respons.status);

            const hasil = await respons.json();
            KUNCI.forEach((kunci) => {
                state.data[kunci] = Array.isArray(hasil[kunci]) ? hasil[kunci] : [];
            });
            state.data.publik = hasil.publik && typeof hasil.publik === "object" ? hasil.publik : {};
        } catch (err) {
            notifikasi("Gagal memuat data dari server. Periksa koneksi lalu muat ulang halaman.", "error");
        } finally {
            tandaiSelesai(state.data);
        }
    }

    // Simpan berurutan supaya perubahan cepat tidak saling menimpa.
    let antrean = Promise.resolve();
    function simpan() {
        antrean = antrean.then(async () => {
            const payload = {};
            KUNCI.forEach((kunci) => { payload[kunci] = state.data[kunci]; });

            try {
                const respons = await fetch("/api/data", {
                    method: "PUT",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json"
                    },
                    credentials: "same-origin",
                    body: JSON.stringify(payload)
                });

                if (!respons.ok) {
                    let pesan = "Data gagal disimpan ke server.";
                    try {
                        const badan = await respons.json();
                        if (badan.errors) pesan = Object.values(badan.errors).flat().join(" ");
                    } catch (_) { /* gunakan pesan default */ }
                    notifikasi(pesan, "error");
                    return false;
                }
                return true;
            } catch (err) {
                notifikasi("Data gagal disimpan. Periksa koneksi lalu coba lagi.", "error");
                return false;
            }
        });
        return antrean;
    }

    window.DataApp = {
        get data() { return state.data; },
        siap,
        muat,
        simpan,
        notifikasi
    };
    window.escapeHTML = escapeHTML;

    muat();
})();