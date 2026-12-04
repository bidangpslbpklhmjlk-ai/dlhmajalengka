/**
 * Pengelolaan state (assets/js/state.js) yang tersinkron dengan database.
 * Menyimpan state periode/riwayat di memori dan menyinkronkannya lewat API.
 */

/** @type {Array<{name:string,priority_order:number,tonase_factor:number}>} Cache kategori master dari database. */
let masterCategoryTemplate = [];
/** @type {Promise<void>|null} Permintaan kategori master yang sedang berjalan. */
let masterCategoriesLoadPromise = null;
/** @type {object} Data periode yang sedang aktif/diedit. */
let currentPeriodData = loadFreshTemplate();
/** @type {Array<object>} Daftar riwayat periode yang diambil dari API. */
let savedPeriodsList = [];
/** @type {string|number|null} ID periode yang sedang diedit; null jika sedang input periode hari ini. */
let activeEditingPeriodId = null;
/** @type {boolean} Penanda apakah sinkronisasi data awal sudah selesai. */
let initialDataReady = false;

/**
 * Menandai data awal siap dan mengirim event kesiapan satu kali.
 */
function markInitialDataReady() {
    if (initialDataReady) return;
    initialDataReady = true;
    window.siperitInitialDataReady = true;
    window.dispatchEvent(new CustomEvent('siperit:data-ready'));
}

// Catatan: state ritasi TIDAK disimpan di LocalStorage; satu-satunya sumber data adalah DB MySQL.

/**
 * Ambil daftar kategori master dari cache, dengan fallback aman bila DB belum termuat.
 * @returns {Array<{name:string,priority_order:number,tonase_factor:number}>}
 */
function getMasterCategoryTemplate() {
    if (Array.isArray(masterCategoryTemplate) && masterCategoryTemplate.length > 0) {
        return masterCategoryTemplate.map(c => ({ ...c }));
    }
    // Fallback aman agar UI tetap bisa jalan bila data master DB belum tersedia.
    return [
        { name: "ARM ROLL", priority_order: 1, tonase_factor: 2.5 },
        { name: "D TRUCK", priority_order: 2, tonase_factor: 2.5 },
        { name: "APV", priority_order: 3, tonase_factor: 1.0 },
        { name: "BECAK MOTOR", priority_order: 4, tonase_factor: 0.5 },
        { name: "LAINNYA", priority_order: 5, tonase_factor: 2.5 }
    ];
}

/**
 * Simpan kategori master dari database ke cache frontend.
 * @param {Array<object>} categories - Daftar kategori dari API.
 */
function setMasterCategoryTemplate(categories) {
    if (!Array.isArray(categories) || categories.length === 0) return;
    masterCategoryTemplate = categories
        .filter(c => c && c.name)
        .map(c => ({
            name: String(c.name).toUpperCase().trim(),
            priority_order: Number(c.priority_order ?? 999),
            tonase_factor: Number(c.tonase_factor ?? 2.5),
        }))
        .sort((a, b) => a.priority_order - b.priority_order || a.name.localeCompare(b.name));
    window.siperitMasterCategories = getMasterCategoryTemplate();
}

/**
 * Membuat template periode kosong untuk tanggal tertentu.
 *
 * @param {string|null} dateKey - YYYY-MM-DD date key.
 * @param {string|null} titleStr - Judul periode yang mudah dibaca.
 * @returns {object} Struktur periode kosong.
 */
function loadFreshTemplate(dateKey = null, titleStr = null) {
    const todayDateKey = dateKey || getLocalDateKey();
    const todayStr = titleStr || getTodayFormattedDate();

    return {
        id: null,
        db_id: null,
        title: todayStr,
        dateKey: todayDateKey,
        is_closed: 0,
        categories: getMasterCategoryTemplate().map(cat => ({ name: cat.name, trucks: [] }))
    };
}

/**
 * Tampilkan notifikasi Indonesian bila pembacaan database gagal.
 * @param {string} message - Pesan yang ditampilkan.
 * @returns {void}
 */
function notifyDatabaseLoadError(message) {
    if (typeof showAppToast === 'function') {
        showAppToast({ title: 'Gagal Memuat Data', message, type: 'error' });
    } else if (typeof showToast === 'function') {
        showToast(message, 'error');
    }
}

/**
 * Menyinkronkan periode aktif dan riwayat dari API/database.
 *
 * @returns {Promise<void>}
 */
async function syncStateWithDatabase() {
    try {
        if (!window.ApiService) return;

        const todayDateKey = getLocalDateKey();
        const shouldLoadToday = activeEditingPeriodId === null;

        // Ambil dua sumber data utama secara paralel. allSettled memastikan data
        // yang sudah tampil tidak hilang bila salah satu request gagal.
        const [periodResult, historyResult] = await Promise.allSettled([
            shouldLoadToday ? ApiService.getPeriodeData(todayDateKey) : Promise.resolve(null),
            ApiService.getRiwayatData(),
        ]);

        // 1. Sync Data Harian Aktif dari DB (hanya jika pengguna sedang TIDAK dalam Mode Edit periode)
        // Tab Input Periode HANYA boleh berisi periode HARI INI. Periode tanggal lampau hanya ada di Riwayat.
        if (shouldLoadToday) {
            if (periodResult.status === 'fulfilled') {
                const dbPeriodData = periodResult.value;
                const isTodayData = dbPeriodData && dbPeriodData.dateKey === todayDateKey && !Number(dbPeriodData.is_closed);
                const hasTodayRows = isTodayData && (dbPeriodData.db_id || (dbPeriodData.categories && dbPeriodData.categories.some(c => c.trucks && c.trucks.length > 0)));

                if (hasTodayRows) {
                    currentPeriodData = dbPeriodData;
                } else if (!currentPeriodData || currentPeriodData.dateKey !== todayDateKey) {
                    // Data di memori bukan milik hari ini (mis. halaman dibiarkan terbuka lewat tengah malam) -> kosongkan
                    currentPeriodData = loadFreshTemplate(todayDateKey);
                    const periodeInput = document.getElementById('periode-input');
                    if (periodeInput) periodeInput.value = currentPeriodData.title;
                }
            } else {
                console.error('Gagal memuat periode harian dari database:', periodResult.reason);
                notifyDatabaseLoadError('Gagal memuat data periode harian. Data yang sudah tampil tetap disimpan.');
            }
            renderTable();
            calculateStatistics();
        }

        // 2. Sync Seluruh Daftar Riwayat Periode dari DB MySQL
        if (historyResult.status === 'fulfilled') {
            const dbHistoryList = historyResult.value;
            savedPeriodsList = Array.isArray(dbHistoryList) ? dbHistoryList : (savedPeriodsList || []);
        } else {
            console.error('Gagal memuat riwayat dari database:', historyResult.reason);
            notifyDatabaseLoadError('Gagal memuat riwayat periode. Data yang sudah tampil tetap disimpan.');
        }

        updateHistoryCountBadge();
        renderHistoryCards();
        updateAnalyticsView();
        updateDynamicYearDropdowns();
    } catch (err) {
        console.error("Gagal sinkronisasi data dengan database:", err);
        notifyDatabaseLoadError('Gagal menyinkronkan data dengan database. Silakan coba lagi.');
    } finally {
        markInitialDataReady();
    }
}

/**
 * Memuat ulang hanya riwayat periode tanpa mengganggu data input hari ini.
 *
 * @returns {Promise<void>}
 */
async function refreshHistoryFromDatabase() {
    if (!window.ApiService) return;

    try {
        const dbHistoryList = await ApiService.getRiwayatData();
        savedPeriodsList = Array.isArray(dbHistoryList) ? dbHistoryList : [];

        updateHistoryCountBadge();
        renderHistoryCards(false);
        updateAnalyticsView();
        updateDynamicYearDropdowns();
    } catch (err) {
        console.error("Gagal memuat ulang riwayat dari database:", err);
        notifyDatabaseLoadError('Gagal memuat ulang riwayat. Data yang sudah tampil tetap disimpan.');
    }
}

/**
 * Muat kategori master dari database agar template/faktor/prioritas mengikuti DB.
 * @returns {Promise<void>}
 */
async function refreshMasterCategories() {
    if (!window.ApiService || typeof ApiService.getMasterArmada !== 'function') return;
    if (masterCategoriesLoadPromise) return masterCategoriesLoadPromise;

    masterCategoriesLoadPromise = (async () => {
        try {
            const masterData = await ApiService.getMasterArmada();
            if (masterData && Array.isArray(masterData.categories)) {
                setMasterCategoryTemplate(masterData.categories);
                if (typeof populateCategoryDropdown === 'function') populateCategoryDropdown();
            }
        } catch (err) {
            console.error('Gagal memuat kategori master dari database:', err);
            notifyDatabaseLoadError('Gagal memuat kategori armada. Kategori terakhir tetap digunakan.');
        }
    })();

    try {
        await masterCategoriesLoadPromise;
    } finally {
        masterCategoriesLoadPromise = null;
    }
}

// Mulai sinkronisasi DB awal saat DOM siap.
document.addEventListener('DOMContentLoaded', () => {
    refreshMasterCategories();
    syncStateWithDatabase();
});