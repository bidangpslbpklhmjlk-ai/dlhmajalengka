/**
 * Helper runtime startup (assets/js/startup-runtime.js).
 * Memuat library berat saat dibutuhkan dan menjaga inisialisasi dashboard hanya sekali.
 */

/** @type {Record<string, string>} Daftar URL script berat yang dimuat sesuai kebutuhan. */
const SIPERIT_HEAVY_SCRIPTS = {
    spreadsheet: 'https://cdn.jsdelivr.net/npm/xlsx-js-style@1.2.0/dist/xlsx.bundle.js',
    chart: 'https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.js',
};

/** @type {Map<string, Promise<void>>} Penyimpanan promise pemuatan script yang sedang berjalan. */
const siperitPendingScripts = new Map();

/**
 * Mengecek apakah library global sudah tersedia.
 *
 * @param {string} globalName - Global variable name (e.g. XLSX, Chart).
 * @returns {boolean}
 */
function siperitLibraryIsReady(globalName) {
    if (typeof window !== 'undefined' && window[globalName]) return true;
    return typeof globalThis !== 'undefined' && Boolean(globalThis[globalName]);
}

/**
 * Memuat script berat sekali saja dan memakai ulang promise yang sama.
 *
 * @param {string} scriptKey - Key pada SIPERIT_HEAVY_SCRIPTS.
 * @param {string} globalName - Nama global yang diekspos oleh script.
 * @returns {Promise<void>}
 */
function loadSiperitScriptOnce(scriptKey, globalName) {
    if (siperitLibraryIsReady(globalName)) return Promise.resolve();
    if (siperitPendingScripts.has(scriptKey)) return siperitPendingScripts.get(scriptKey);

    const loadPromise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = SIPERIT_HEAVY_SCRIPTS[scriptKey];
        script.async = true;
        script.onload = () => resolve();
        script.onerror = () => reject(new Error(`Gagal memuat pustaka ${scriptKey}`));
        document.head.appendChild(script);
    }).finally(() => {
        siperitPendingScripts.delete(scriptKey);
    });

    siperitPendingScripts.set(scriptKey, loadPromise);

    return loadPromise;
}

/**
 * Memuat library ekspor spreadsheet hanya saat dibutuhkan.
 * @returns {Promise<void>}
 */
function loadSpreadsheetLibraryOnDemand() {
    return loadSiperitScriptOnce('spreadsheet', 'XLSX');
}

/**
 * Memuat library Chart.js hanya saat dibutuhkan.
 * @returns {Promise<void>}
 */
function loadChartLibraryOnDemand() {
    return loadSiperitScriptOnce('chart', 'Chart');
}

/**
 * Membuat inisialisasi dashboard sekali jalan yang bisa mencoba lagi saat gagal.
 *
 * @param {Function} renderDashboard - Fungsi inisialisasi dashboard.
 * @returns {Function} Fungsi inisialisasi yang sudah dibungkus.
 */
function initializeDashboardOnce(renderDashboard) {
    let initialized = false;

    return function runDashboardInitialization(...args) {
        if (initialized) return;
        initialized = true;

        try {
            const result = renderDashboard(...args);
            if (result && typeof result.then === 'function') {
                return Promise.resolve(result).catch((error) => {
                    initialized = false;
                    throw error;
                });
            }

            return result;
        } catch (error) {
            initialized = false;
            throw error;
        }
    };
}

/**
 * Menentukan apakah ikon Lucide perlu diperbarui setelah DOM berubah.
 *
 * @param {boolean} domChanged - Apakah DOM berubah.
 * @returns {boolean}
 */
function shouldRefreshIcons(domChanged) {
    return Boolean(domChanged) && typeof window !== 'undefined'
        && Boolean(window.lucide) && typeof window.lucide.createIcons === 'function';
}

/**
 * Memperbarui ikon Lucide saat DOM berubah dan Lucide tersedia.
 *
 * @param {boolean} [domChanged=true] - Apakah DOM berubah.
 */
function refreshIconsAfterDomChange(domChanged = true) {
    if (!shouldRefreshIcons(domChanged)) return;
    window.lucide.createIcons();
}
