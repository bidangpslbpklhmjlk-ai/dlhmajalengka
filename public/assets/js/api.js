// =========================================================================
// Lokasi File : assets/js/api.js
// Deskripsi   : Frontend API Service dengan Path Dinamis & Pure Database Sync
// =========================================================================

/**
 * Mengubah nama endpoint lama menjadi rute API Laravel yang sesuai.
 *
 * @param {string} file - Nama file endpoint legacy, opsional dengan query string.
 * @returns {string} URL API hasil resolve.
 */
const getApiEndpoint = (file) => {
    // Base URL API dari rute Laravel yang diinjeksi Blade (window.SIPERIT_ROUTES.api).
    // Fallback lama dipertahankan bila injeksi tidak tersedia.
    const base = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.api)
        || `${window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'))}/api`;

    // ROUTE_MAP: nama file PHP native -> route Laravel (routes/api.php)
    const ROUTE_MAP = {
        'master_armada.php':      '/armada',
        'simpan_kedatangan.php':  '/kedatangan',
        'get_periode.php':        '/periode',
        'get_riwayat.php':        '/riwayat',
        'close_periode.php':      '/periode/close',
        'save_periode_data.php':  '/periode',
        'delete_periode.php':     '/periode/delete',
        'logout.php':             '/logout'
    };

    // Pecah query string jika ada (mis. get_periode.php?date_key=..)
    const qPos = file.indexOf('?');
    const baseFile = qPos === -1 ? file : file.substring(0, qPos);
    const query = qPos === -1 ? '' : file.substring(qPos);

    const route = ROUTE_MAP[baseFile];
    if (!route) {
        console.error(`Endpoint tidak dikenal di ROUTE_MAP: ${baseFile}`);
        return `${base}/${file}`;
    }
    return `${base}${route}${query}`;
};


/**
 * Mengambil token CSRF dari meta tag atau cookie XSRF-TOKEN sebagai cadangan.
 *
 * @returns {string} Token CSRF atau string kosong.
 */
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) return meta.getAttribute('content');

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

/** @type {string} Pesan tunggal untuk seluruh kegagalan pembacaan data. */
const GET_DATA_FAILURE_MESSAGE = 'Gagal memuat data dari database. Silakan coba lagi.';

/**
 * Pembungkus fetch yang otomatis menyertakan sesi dan header CSRF.
 *
 * @param {string} url - URL request.
 * @param {RequestInit} [options={}] - Opsi fetch.
 * @returns {Promise<Response>}
 */
async function apiFetch(url, options = {}) {
    const opts = Object.assign({}, options);
    const headers = Object.assign({}, opts.headers || {});
    headers['Accept'] = headers['Accept'] || 'application/json';

    const token = getCsrfToken();
    if (token) headers['X-CSRF-TOKEN'] = token;
    opts.headers = headers;
    opts.credentials = 'same-origin';

    const response = await fetch(url, opts);
    if ((response.status === 401 || response.status === 419) && typeof handleSessionExpired === 'function') {
        handleSessionExpired();
    }
    return response;
}

const ApiService = {
    /**
     * Mengambil data master armada dari API.
     * @returns {Promise<object|null>}
     */
    async getMasterArmada() {
        const url = getApiEndpoint('master_armada.php');
        try {
            const response = await apiFetch(url);
            if (!response.ok) throw new Error(GET_DATA_FAILURE_MESSAGE);
            const result = await response.json();
            if (result.success === false) throw new Error(GET_DATA_FAILURE_MESSAGE);
            return result.data;
        } catch (error) {
            console.error("Gagal terhubung ke API Master Armada:", error);
            throw new Error(GET_DATA_FAILURE_MESSAGE);
        }
    },

    /**
     * Mengirim data kedatangan armada.
     * @param {object} payload - Payload kedatangan.
     * @returns {Promise<object>}
     */
    async saveKedatangan(payload) {
        const url = getApiEndpoint('simpan_kedatangan.php');
        try {
            const response = await apiFetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            return await response.json();
        } catch (error) {
            console.error("Gagal mengirim transaksi kedatangan:", error);
            return { success: false, message: 'Gagal terhubung ke server PHP database.' };
        }
    },

    /**
     * Memuat satu periode berdasarkan tanggal atau ID periode.
     * @param {string} [dateKey] - Date key YYYY-MM-DD.
     * @param {string|number} [periodId] - ID periode.
     * @returns {Promise<object|null>}
     */
    async getPeriodeData(dateKey, periodId) {
        let queryStr = '';
        if (periodId) {
            queryStr = `period_id=${encodeURIComponent(periodId)}`;
        } else {
            queryStr = `date_key=${encodeURIComponent(dateKey || '')}`;
        }
        const url = getApiEndpoint(`get_periode.php?${queryStr}`);
        try {
            const response = await apiFetch(url);
            if (!response.ok) throw new Error(GET_DATA_FAILURE_MESSAGE);
            const result = await response.json();
            if (result.success === false) throw new Error(GET_DATA_FAILURE_MESSAGE);
            return result.data;
        } catch (error) {
            console.error("Gagal memuat data periode dari DB:", error);
            throw new Error(GET_DATA_FAILURE_MESSAGE);
        }
    },

    /**
     * Memuat semua data riwayat periode.
     * @returns {Promise<Array<object>>}
     */
    async getRiwayatData() {
        const url = getApiEndpoint('get_riwayat.php');
        try {
            const response = await apiFetch(url);
            if (!response.ok) throw new Error(GET_DATA_FAILURE_MESSAGE);
            const result = await response.json();
            if (result.success === false) throw new Error(GET_DATA_FAILURE_MESSAGE);
            return result.data;
        } catch (error) {
            console.error("Gagal memuat daftar riwayat dari DB:", error);
            throw new Error(GET_DATA_FAILURE_MESSAGE);
        }
    },

    /**
     * Menutup periode harian dan memindahkannya ke riwayat resmi.
     * @param {object} payload - Payload tutup periode.
     * @returns {Promise<object>}
     */
    async closePeriode(payload) {
        const url = getApiEndpoint('close_periode.php');
        try {
            const response = await apiFetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            return await response.json();
        } catch (error) {
            console.error("Gagal menutup periode di DB:", error);
            return { success: false, message: 'Gagal terhubung ke server PHP database.' };
        }
    },

    /**
     * Menyinkronkan seluruh data periode ke database.
     * @param {object} payload - Payload periode.
     * @returns {Promise<object>}
     */
    async savePeriodeData(payload) {
        const url = getApiEndpoint('save_periode_data.php');
        try {
            const response = await apiFetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            return await response.json();
        } catch (error) {
            console.error("Gagal menyinkronkan data periode ke DB:", error);
            return { success: false, message: 'Gagal terhubung ke server PHP database.' };
        }
    },

    /**
     * Menghapus periode dari database.
     * @param {string|number} periodId - ID periode.
     * @param {string} dateKey - Period date key.
     * @returns {Promise<object>}
     */
    async deletePeriod(periodId, dateKey) {
        const url = getApiEndpoint('delete_periode.php');
        try {
            const response = await apiFetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ period_id: periodId, date_key: dateKey })
            });
            return await response.json();
        } catch (error) {
            console.error("Gagal menghapus periode dari DB:", error);
            return { success: false, message: 'Gagal terhubung ke server PHP database.' };
        }
    },

    /**
     * Mengakhiri sesi di server saat logout.
     * @returns {Promise<object>}
     */
    async logout() {
        const url = getApiEndpoint('logout.php');
        try {
            const response = await apiFetch(url, { method: 'POST' });
            return await response.json().catch(() => ({ success: false }));
        } catch (error) {
            console.error("Gagal mencabut sesi di server:", error);
            return { success: false };
        }
    }
};

// PENTING: 'const' pada script klasik TIDAK otomatis menjadi properti window.
// Banyak file (state.js, table.js, armada.js, periode.js, export.js) memeriksa `window.ApiService`,
// sehingga tanpa baris ini semua pengecekan tersebut bernilai false dan sinkronisasi ke database dilewati.
window.ApiService = ApiService;