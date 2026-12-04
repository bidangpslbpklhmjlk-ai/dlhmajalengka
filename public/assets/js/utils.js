/**
 * Fungsi utilitas bersama (assets/js/utils.js) untuk format data dan perhitungan.
 * Kumpulan helper untuk format tanggal, konstanta, dan hitung ritase/tonase.
 */

/**
 * Mengamankan teks agar karakter HTML tidak dirender apa adanya.
 *
 * @param {string} str - Nilai string mentah.
 * @returns {string} String yang sudah di-escape agar aman untuk HTML.
 */
function escapeHtml(str) {
    if (!str) return '';
    return str
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Konstanta nama hari & bulan (Indonesia) dipakai lintas modul
const DAYS_ID = ['MINGGU', 'SENIN', 'SELASA', 'RABU', 'KAMIS', 'JUMAT', 'SABTU'];
const MONTHS_FULL = [
    "JANUARI", "FEBRUARI", "MARET", "APRIL", "MEI", "JUNI",
    "JULI", "AGUSTUS", "SEPTEMBER", "OKTOBER", "NOVEMBER", "DESEMBER"
];

/**
 * Mengambil tanggal lokal perangkat dalam format YYYY-MM-DD.
 *
 * @param {Date} [dateObj=new Date()] - Objek tanggal yang akan diformat.
 * @returns {string} Date key lokal.
 */
function getLocalDateKey(dateObj = new Date()) {
    // Format YYYY-MM-DD berdasarkan zona waktu LOKAL perangkat (bukan UTC),
    // agar sama dengan tanggal yang dipakai form "Catat Kedatangan Armada".
    const y = dateObj.getFullYear();
    const m = String(dateObj.getMonth() + 1).padStart(2, '0');
    const d = String(dateObj.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

/**
 * Mengubah tanggal YYYY-MM-DD menjadi judul periode bahasa Indonesia.
 *
 * @param {string} dateStr - String tanggal format YYYY-MM-DD.
 * @returns {string} Judul terformat atau nilai asli/fallback.
 */
function formatPeriodTitleFromDate(dateStr) {
    if (!dateStr) return '';
    const dateParts = String(dateStr).split('-');
    if (dateParts.length !== 3) return dateStr;

    const dateObj = new Date(parseInt(dateParts[0], 10), parseInt(dateParts[1], 10) - 1, parseInt(dateParts[2], 10));
    if (isNaN(dateObj.getTime())) return dateStr;

    const dayName = DAYS_ID[dateObj.getDay()];
    const dateNum = String(dateObj.getDate()).padStart(2, '0');
    const monthName = MONTHS_FULL[dateObj.getMonth()];
    const yearNum = dateObj.getFullYear();

    return `${dayName}, ${dateNum} ${monthName} ${yearNum}`;
}

/**
 * Mengambil judul periode hari ini dalam format bahasa Indonesia.
 *
 * @returns {string}
 */
function getTodayFormattedDate() {
    return formatPeriodTitleFromDate(getLocalDateKey());
}

/**
 * Menentukan faktor tonase berdasarkan nama kategori.
 * Prioritas sumber: template kategori dari database (jika sudah dimuat), lalu fallback aman.
 *
 * @param {string} categoryName - Nama kategori.
 * @returns {number} Faktor tonase.
 */
function getTonaseFactor(categoryName) {
    if (!categoryName) return 2.5;
    const cat = String(categoryName).toUpperCase().trim();
    const master = Array.isArray(window.siperitMasterCategories) ? window.siperitMasterCategories : [];
    const match = master.find(item => String(item.name || '').toUpperCase().trim() === cat);
    if (match && Number.isFinite(Number(match.tonase_factor))) return Number(match.tonase_factor);

    // Fallback aman bila data master DB belum tersedia.
    if (cat.includes('BECAK MOTOR') || cat.includes('CATOR')) return 0.5;
    if (cat.includes('APV')) return 1.0;
    return 2.5;
}

/**
 * Menentukan urutan prioritas kategori.
 * Prioritas sumber: template kategori dari database (jika sudah dimuat), lalu fallback aman.
 *
 * @param {string} categoryName - Nama kategori.
 * @returns {number} Peringkat prioritas (lebih kecil lebih awal).
 */
function getCategoryPriority(categoryName) {
    const name = (categoryName || '').toUpperCase().trim();
    const master = Array.isArray(window.siperitMasterCategories) ? window.siperitMasterCategories : [];
    const match = master.find(item => String(item.name || '').toUpperCase().trim() === name);
    if (match && Number.isFinite(Number(match.priority_order))) return Number(match.priority_order);

    // Fallback aman bila data master DB belum tersedia.
    if (name.includes('ARM ROLL')) return 1;
    if (name.includes('D TRUCK') || name.includes('D.TRUCK') || name.includes('D-TRUCK')) return 2;
    if (name.includes('APV')) return 3;
    if (name.includes('BECAK MOTOR') || name.includes('CATOR')) return 4;
    return 5;
}

/**
 * Menghitung total rit dan tonase efektif untuk satu baris armada.
 *
 * @param {object} truck - Objek data truk.
 * @param {number} tonFactor - Faktor tonase kategori sebagai fallback.
 * @returns {{rit: number, ton: number}}
 */
function computeTruckTotals(truck, tonFactor) {
    const rit = parseInt(truck.rit || 0) || 0;
    const ton = parseFloat(truck.tonase !== undefined ? truck.tonase : (rit * tonFactor)) || 0;
    return { rit, ton };
}

/**
 * Menghitung total keseluruhan dari daftar kategori periode.
 *
 * @param {Array<object>} categories - Daftar kategori periode.
 * @returns {{totalRit: number, totalTonase: number, activeTrucks: number}}
 */
function calculatePeriodTotals(categories) {
    let totalRit = 0;
    let totalTonase = 0;
    let activeTrucks = 0;

    (categories || []).forEach(cat => {
        const tonFactor = getTonaseFactor(cat.name);
        (cat.trucks || []).forEach(truck => {
            const { rit, ton } = computeTruckTotals(truck, tonFactor);
            totalRit += rit;
            totalTonase += ton;
            if (rit > 0 || (truck.sources && truck.sources.some(s => s && s.trim() !== ""))) {
                activeTrucks++;
            }
        });
    });

    return { totalRit, totalTonase, activeTrucks };
}

/**
 * Menentukan tahun periode dari judul, waktu simpan, atau fallback.
 *
 * @param {object} period - Objek periode.
 * @returns {number}
 */
function getPeriodYear(period) {
    if (!period) return new Date().getFullYear();
    const yearMatch = (period.title || '').toUpperCase().match(/\b(20\d{2})\b/);
    if (yearMatch) return parseInt(yearMatch[1]);
    if (period.savedAt) return new Date(period.savedAt).getFullYear();
    return new Date().getFullYear();
}

/**
 * Menentukan indeks bulan (0-11) periode dari judul, waktu simpan, atau fallback.
 *
 * @param {object} period - Objek periode.
 * @returns {number}
 */
function getPeriodMonthIndex(period) {
    if (!period) return 0;
    const title = (period.title || '').toUpperCase();
    for (let i = 0; i < MONTHS_FULL.length; i++) {
        if (title.includes(MONTHS_FULL[i])) return i;
    }
    if (period.savedAt) return new Date(period.savedAt).getMonth();
    return 0;
}

const MONTH_MAP = {
    'JANUARI': 0, 'JAN': 0,
    'FEBRUARI': 1, 'FEB': 1,
    'MARET': 2, 'MAR': 2,
    'APRIL': 3, 'APR': 3,
    'MEI': 4,
    'JUNI': 5, 'JUN': 5,
    'JULI': 6, 'JUL': 6,
    'AGUSTUS': 7, 'AGU': 7, 'AGS': 7,
    'SEPTEMBER': 8, 'SEP': 8,
    'OKTOBER': 9, 'OKT': 9,
    'NOVEMBER': 10, 'NOV': 10,
    'DESEMBER': 11, 'DES': 11
};

/**
 * Mengubah data periode menjadi timestamp agar bisa diurutkan.
 *
 * @param {object} period - Objek periode.
 * @returns {number} Timestamp dalam milidetik, atau 0 jika tidak tersedia.
 */
function parsePeriodDate(period) {
    if (!period) return 0;

    // PRIORITAS 1: dateKey (YYYY-MM-DD) dari database -> paling akurat untuk pengurutan
    if (period.dateKey) {
        const parts = String(period.dateKey).split('-');
        if (parts.length === 3) {
            const t = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10)).getTime();
            if (!isNaN(t)) return t;
        }
    }

    // PRIORITAS 2 (cadangan): baca dari teks judul periode
    const title = (period.title || '').toUpperCase();

    const yearMatch = title.match(/\b(20\d{2})\b/);
    const year = yearMatch ? parseInt(yearMatch[1]) : null;

    let month = null;
    for (const [mName, mIdx] of Object.entries(MONTH_MAP)) {
        if (title.includes(mName)) {
            month = mIdx;
            break;
        }
    }

    const dayMatch = title.match(/\b([0-2]?\d|3[01])\b/);
    const day = dayMatch ? parseInt(dayMatch[1]) : 1;

    if (year !== null && month !== null) {
        return new Date(year, month, day).getTime();
    }

    if (period.dateKey) {
        const d = new Date(period.dateKey).getTime();
        if (!isNaN(d)) return d;
    }

    if (period.savedAt || period.updatedAt) {
        return new Date(period.savedAt || period.updatedAt).getTime();
    }

    return 0;
}

/** Template markup overlay loading agar bisa ditampilkan ulang setelah dihapus. */
let appLoadingSkeletonTemplate = null;

/** Timer penundaan penghapusan overlay loading yang sedang berjalan. */
let appLoadingHideTimer = null;

/**
 * Menyimpan template overlay loading dari elemen yang sedang tampil.
 * @param {HTMLElement|null} skeleton - Elemen overlay loading.
 */
function rememberAppLoadingSkeleton(skeleton) {
    if (appLoadingSkeletonTemplate || !skeleton) return;

    const clone = skeleton.cloneNode(true);
    clone.classList.remove('opacity-0', 'pointer-events-none');
    clone.setAttribute('aria-busy', 'true');
    appLoadingSkeletonTemplate = clone.outerHTML;
}

/**
 * Menampilkan kembali overlay loading (sama seperti overlay saat halaman dibuka).
 *
 * Dipakai untuk animasi perpindahan tab agar tampil konsisten dengan
 * navigasi halaman admin. Aman dipanggil berulang: bila overlay sudah
 * dihapus, elemen dibangun ulang dari template.
 *
 * @param {string} [statusText] - Teks status yang ditampilkan pada overlay.
 */
function showAppLoadingState(statusText) {
    if (appLoadingHideTimer) {
        window.clearTimeout(appLoadingHideTimer);
        appLoadingHideTimer = null;
    }

    let skeleton = document.getElementById('app-loading-skeleton');
    rememberAppLoadingSkeleton(skeleton);

    if (!skeleton && appLoadingSkeletonTemplate) {
        const holder = document.createElement('div');
        holder.innerHTML = appLoadingSkeletonTemplate;
        skeleton = holder.firstElementChild;
        if (skeleton) document.body.appendChild(skeleton);
    }

    if (!skeleton) return;

    skeleton.classList.remove('opacity-0', 'pointer-events-none');
    skeleton.setAttribute('aria-busy', 'true');

    const status = skeleton.querySelector('[data-loading-status]');
    if (status && statusText) status.textContent = statusText;

    // Paksa reflow agar transisi opacity dari state tersembunyi tetap berjalan.
    void skeleton.offsetWidth;
}

/**
 * Menyembunyikan dan menghapus overlay loading aplikasi.
 */
function hideAppLoadingState() {
    const skeleton = document.getElementById('app-loading-skeleton');
    if (!skeleton) return;

    rememberAppLoadingSkeleton(skeleton);

    skeleton.classList.add('opacity-0', 'pointer-events-none');
    skeleton.setAttribute('aria-busy', 'false');
    appLoadingHideTimer = window.setTimeout(() => {
        appLoadingHideTimer = null;
        const current = document.getElementById('app-loading-skeleton');
        if (current) current.remove();
    }, 300);
}

/**
 * Mengisi pilihan tahun pada filter/dropdown berdasarkan data periode yang ada.
 */
function updateDynamicYearDropdowns() {
    let pList = Array.isArray(savedPeriodsList) ? savedPeriodsList : [];
    const yearsSet = new Set();
    for (let y = 2021; y <= 2030; y++) {
        yearsSet.add(y);
    }

    if (Array.isArray(pList)) {
        pList.forEach(period => {
            yearsSet.add(getPeriodYear(period));
        });
    }

    const sortedYears = Array.from(yearsSet).sort((a, b) => a - b);

    const dropdowns = [
        { id: 'analytics-filter-year', hasAll: false },
        { id: 'monthly-filter-year', hasAll: false },
        { id: 'export-year-select', hasAll: false, prefix: 'TAHUN ' },
        { id: 'history-filter-year', hasAll: true }
    ];

    dropdowns.forEach(cfg => {
        const selectEl = document.getElementById(cfg.id);
        if (!selectEl) return;

        const currentVal = selectEl.value;
        selectEl.innerHTML = '';

        if (cfg.hasAll) {
            const optAll = document.createElement('option');
            optAll.value = '';
            optAll.textContent = '-- SEMUA TAHUN --';
            selectEl.appendChild(optAll);
        }

        sortedYears.forEach(y => {
            const opt = document.createElement('option');
            opt.value = y;
            opt.textContent = cfg.prefix ? `${cfg.prefix}${y}` : y;
            selectEl.appendChild(opt);
        });

        if (currentVal && Array.from(selectEl.options).some(o => o.value == currentVal)) {
            selectEl.value = currentVal;
        } else if (!cfg.hasAll) {
            selectEl.value = new Date().getFullYear();
        }
    });
}

/**
 * Menyusun daftar master armada unik dan terurut dari data periode.
 *
 * @param {Array<object>} periodsList - Daftar periode yang akan dipindai.
 * @returns {Array<object>} Entri master truk yang sudah diurutkan.
 */
function getDynamicMasterTrucks(periodsList) {
    const truckMap = new Map();

    if (Array.isArray(periodsList)) {
        periodsList.forEach(p => {
            if (p.categories) {
                p.categories.forEach(cat => {
                    cat.trucks?.forEach(t => {
                        if (!t.nopol) return;
                        const uniqueKey = `${cat.name}|${t.nopol}|${t.sopir}`;
                        if (!truckMap.has(uniqueKey)) {
                            truckMap.set(uniqueKey, { category: cat.name, nopol: t.nopol, sopir: t.sopir, key: uniqueKey });
                        }
                    });
                });
            }
        });
    }

    return Array.from(truckMap.values()).sort((a, b) => {
        const priorityA = getCategoryPriority(a.category);
        const priorityB = getCategoryPriority(b.category);

        if (priorityA !== priorityB) {
            return priorityA - priorityB;
        }
        return (a.nopol || '').localeCompare(b.nopol || '');
    });
}
