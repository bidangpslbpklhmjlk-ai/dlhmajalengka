/**
 * Entry point aplikasi dan pengatur tab (assets/js/app.js).
 * Mengatur navigasi tab, modal peringatan, dan inisialisasi dashboard.
 */

/** @type {string|null} Tab tujuan yang tertunda saat keluar dari mode edit dicegah. */
let pendingTabTarget = null;

const TAB_BTN_ACTIVE_CLASS = "pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 border-blue-600 text-blue-600 flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap";
const TAB_BTN_IDLE_CLASS = "pb-3 pt-3 px-2 font-bold text-xs sm:text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center space-x-1.5 sm:space-x-2 transition-all cursor-pointer whitespace-nowrap";

/**
 * Arahkan browser ke path halaman User yang sesuai dengan nama tab.
 * @param {string} tabName - Nama tab User (analytics, form, history, monthly).
 * @param {object} [params] - Parameter tambahan, misalnya id edit.
 */
window.navigateToUserPage = function(tabName, params = {}) {
    const basePath = window.SIPERIT_USER_PAGES?.[tabName];
    if (!basePath) return;

    const editId = params.edit;
    const hasEdit = editId !== undefined && editId !== null && editId !== '';
    const separator = basePath.includes('?') ? '&' : '?';
    window.location.href = hasEdit ? `${basePath}${separator}edit=${encodeURIComponent(editId)}` : basePath;
};

/**
 * Jaga tautan nav User saat periode sedang diedit belum disimpan.
 * @param {MouseEvent} event - Peristiwa klik pada tautan.
 * @param {string} tabName - Nama tab tujuan.
 * @returns {boolean} True bila browser boleh mengikuti tautan.
 */
window.handleUserPageLink = function(event, tabName) {
    if (!event || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return true;
    }

    if (activeEditingPeriodId !== null) {
        event.preventDefault();
        pendingTabTarget = tabName;
        openUnsavedWarningModal();
        return false;
    }

    return true;
};

/**
 * Pindah halaman User, dengan penjagaan saat mode edit belum disimpan.
 * @param {string} tabName - Target tab name.
 */
window.switchTab = function(tabName) {
    if (activeEditingPeriodId !== null) {
        pendingTabTarget = tabName;
        openUnsavedWarningModal();
        return;
    }

    navigateToUserPage(tabName);
};

const TAB_CONFIG = [
    { name: 'analytics', btnId: 'tab-btn-analytics', secId: 'section-analytics', onShow: () => initAnalyticsView() },
    { name: 'form', btnId: 'tab-btn-form', secId: 'section-form', onShow: showFormTab },
    { name: 'history', btnId: 'tab-btn-history', secId: 'section-history', onShow: () => renderHistoryCards() },
    { name: 'monthly', btnId: 'tab-btn-monthly', secId: 'section-monthly', onShow: () => renderMonthlyTable() }
];

/** Durasi minimum overlay loading perpindahan tab dalam milidetik. */
const TAB_SWITCH_LOADING_MIN_MS = 250;

/** Teks status overlay loading perpindahan tab. */
const TAB_SWITCH_LOADING_STATUS = 'Memuat data terbaru...';

/** Apakah overlay loading perpindahan tab sedang tampil. */
let tabSwitchLoadingActive = false;

/** Timestamp mulai overlay loading perpindahan tab terakhir. */
let tabSwitchLoadingStartedAt = 0;

/** Timer untuk menutup overlay loading perpindahan tab. */
let tabSwitchLoadingHideTimer = null;

/**
 * Menjadwalkan penutupan overlay perpindahan tab setelah durasi minimum terpenuhi.
 * @param {number} startedAt - Waktu mulai overlay (performance.now()).
 */
function scheduleTabSwitchLoadingHide(startedAt) {
    if (tabSwitchLoadingHideTimer) window.clearTimeout(tabSwitchLoadingHideTimer);

    const elapsed = performance.now() - startedAt;
    const remaining = Math.max(0, TAB_SWITCH_LOADING_MIN_MS - elapsed);

    tabSwitchLoadingHideTimer = window.setTimeout(() => {
        tabSwitchLoadingHideTimer = null;
        tabSwitchLoadingActive = false;
        if (typeof hideAppLoadingState === 'function') hideAppLoadingState();
    }, remaining);
}

/**
 * Menjalankan perubahan UI saat pindah tab dan memanggil handler tab terkait.
 *
 * Menampilkan overlay loading bergaya halaman admin selama minimal
 * TAB_SWITCH_LOADING_MIN_MS agar proses perpindahan tab terlihat jelas.
 *
 * @param {string} tabName - Target tab name.
 */
function executeTabSwitch(tabName) {
    const target = TAB_CONFIG.find(t => t.name === tabName);
    if (!target || !document.getElementById(target.secId)) return;

    const applyTabSwitch = () => {
        TAB_CONFIG.forEach(t => {
            const sec = document.getElementById(t.secId);
            const btn = document.getElementById(t.btnId);
            if (sec) sec.classList.toggle('hidden', t.name !== tabName);
            if (btn) {
                btn.className = (t.name === tabName) ? TAB_BTN_ACTIVE_CLASS : TAB_BTN_IDLE_CLASS;
                if (t.name === tabName) {
                    btn.setAttribute('aria-current', 'page');
                } else {
                    btn.removeAttribute('aria-current');
                }
            }
        });

        target.onShow();
    };

    // Saat inisialisasi awal, overlay skeleton halaman masih menutupi layar.
    // Perpindahan tab pertama tidak perlu (dan tidak boleh) menampilkan overlay.
    const canAnimate = dashboardInitialized && typeof showAppLoadingState === 'function';

    if (!canAnimate) {
        applyTabSwitch();
        return;
    }

    // Klik beruntun: overlay sudah tampil, cukup ganti konten di baliknya
    // lalu perpanjang durasi minimum agar animasi tidak berkedip.
    if (tabSwitchLoadingActive) {
        applyTabSwitch();
        scheduleTabSwitchLoadingHide(tabSwitchLoadingStartedAt);
        return;
    }

    tabSwitchLoadingActive = true;
    tabSwitchLoadingStartedAt = performance.now();
    showAppLoadingState(TAB_SWITCH_LOADING_STATUS);

    // Dua frame agar overlay sempat dirender sebelum render tab yang sinkron.
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (!tabSwitchLoadingActive) return;

        try {
            applyTabSwitch();
        } catch (error) {
            console.error('Gagal menampilkan tab:', error);
        } finally {
            scheduleTabSwitchLoadingHide(tabSwitchLoadingStartedAt);
        }
    }));
}

/**
 * Menampilkan tab form dan memastikan judul periode hari ini terisi.
 */
function showFormTab() {
    const periodeInput = document.getElementById('periode-input');
    if (periodeInput && (!periodeInput.value || periodeInput.value.trim() === '')) {
        const todayStr = getTodayFormattedDate();
        periodeInput.value = todayStr;
        currentPeriodData.title = todayStr;
    }

    renderTable();
}

const WARNING_MODAL_DEFAULT_TEXT = {
    title: 'PERINGATAN MODE EDIT',
    message: 'Anda sedang berada dalam Mode Edit Periode. Perubahan yang belum disimpan akan dibatalkan jika Anda berpindah menu. Yakin ingin beralih?',
    cancelLabel: 'Kembali ke Form',
    confirmLabel: 'Tinggalkan & Batalkan Edit'
};

let warningModalOnConfirm = null;
let warningModalOnCancel = null;

/**
 * Membuka modal peringatan/konfirmasi yang bisa dipakai ulang.
 * @param {object} [options] - Opsi modal.
 */
function openWarningModal({ title, message, cancelLabel, confirmLabel, onConfirm, onCancel, hideConfirm = false } = {}) {
    const modal = document.getElementById('modal-unsaved-warning');
    if (!modal) return;

    warningModalOnConfirm = typeof onConfirm === 'function' ? onConfirm : null;
    warningModalOnCancel = typeof onCancel === 'function' ? onCancel : null;

    setWarningModalText('unsaved-warning-title', title || WARNING_MODAL_DEFAULT_TEXT.title);
    setWarningModalText('unsaved-warning-message', message || WARNING_MODAL_DEFAULT_TEXT.message);
    setWarningModalText('unsaved-warning-cancel', cancelLabel || WARNING_MODAL_DEFAULT_TEXT.cancelLabel);
    setWarningModalText('unsaved-warning-confirm', confirmLabel || WARNING_MODAL_DEFAULT_TEXT.confirmLabel);

    const confirmButton = document.getElementById('unsaved-warning-confirm');
    if (confirmButton) confirmButton.classList.toggle('hidden', !!hideConfirm);

    modal.classList.remove('hidden');
}

/**
 * Mengisi teks pada modal peringatan berdasarkan ID elemen.
 * @param {string} elementId - ID elemen target.
 * @param {string} text - Konten teks.
 */
function setWarningModalText(elementId, text) {
    const el = document.getElementById(elementId);
    if (el) el.textContent = text;
}

/** Menutup modal peringatan dan membersihkan callback. */
function closeWarningModal() {
    warningModalOnConfirm = null;
    warningModalOnCancel = null;
    const modal = document.getElementById('modal-unsaved-warning');
    if (modal) modal.classList.add('hidden');
}

/** Menjalankan aksi batal (jika ada) lalu menutup modal peringatan. */
function cancelWarningModalAction() {
    const action = warningModalOnCancel;
    closeWarningModal();
    if (action) action();
}

/** Menjalankan aksi konfirmasi (jika ada) lalu menutup modal peringatan. */
function confirmUnsavedWarningAction() {
    const action = warningModalOnConfirm;
    closeWarningModal();
    if (action) action();
}

/** Membuka peringatan saat edit belum disimpan dengan aksi bawaan. */
function openUnsavedWarningModal() {
    openWarningModal({
        ...WARNING_MODAL_DEFAULT_TEXT,
        onConfirm: confirmLeaveUnsavedForm,
        onCancel: closeUnsavedWarningModal
    });
}

/** Menutup peringatan edit belum disimpan dan membersihkan target tab tertunda. */
function closeUnsavedWarningModal() {
    pendingTabTarget = null;
    closeWarningModal();
}

/**
 * Konfirmasi keluar mode edit: batalkan autosave tertunda, buang draft, pulihkan data hari ini, lalu pindah tab.
 * @returns {Promise<void>}
 */
async function confirmLeaveUnsavedForm() {
    const target = pendingTabTarget || 'analytics';
    closeUnsavedWarningModal();

    // Batalkan penyimpanan otomatis (debounce) yang masih tertunda agar
    // perubahan terbaru yang belum tersimpan TIDAK terkirim ke database.
    if (typeof cancelPeriodSync === 'function') {
        cancelPeriodSync();
    } else if (typeof syncDbDebounceTimer !== 'undefined' && syncDbDebounceTimer) {
        clearTimeout(syncDbDebounceTimer);
        syncDbDebounceTimer = null;
    }

    // Buang draft sementara agar data form hari ini dimuat ulang langsung dari
    // kondisi terakhir yang tersimpan di database (bukan draft pra-edit).
    todayDraftData = null;

    // Keluar dari Mode Edit (activeEditingPeriodId = null) lalu pulihkan data
    // hari ini dari database — tanpa menyimpan perubahan apa pun. Navigasi
    // ditunda sampai pemulihan selesai agar tabel tidak dirender setelah pindah
    // halaman. Setelah ini popup peringatan tidak akan muncul lagi karena mode
    // edit sudah bersih.
    await exitEditModeAndRestoreToday();

    // Lanjutkan perpindahan ke halaman tujuan yang dipilih user.
    window.navigateToUserPage(target);
}

/** Membuka modal tambah armada dari tombol cepat. */
window.quickStartTodayPeriod = function() {
    toggleModalAddArmada(true);
};

window.addEventListener('beforeunload', (event) => {
    if (activeEditingPeriodId !== null) {
        event.preventDefault();
        event.returnValue = 'Perubahan mode edit belum disimpan!';
    }
});

let dashboardInitialized = false;

/**
 * Menyiapkan tampilan dashboard setelah data dan sesi siap.
 * @returns {Promise<void>}
 */
async function initializeDashboardView() {
    try {
        // Chart.js tidak lagi mem-blok parsing head; dimuat tepat sebelum grafik
        // pertama dibutuhkan. Kegagalan jaringan tidak boleh mengunci skeleton.
        try {
            if (typeof loadChartLibraryOnDemand === 'function') {
                await loadChartLibraryOnDemand();
            }
        } catch (error) {
            console.error('Gagal memuat Chart.js:', error);
            if (typeof showChartLoadError === 'function') {
                showChartLoadError();
            }
        }

        updateDynamicYearDropdowns();
        initAnalyticsView();
        renderTable();
        calculateStatistics();
        updateHistoryCountBadge();

        const activePage = window.SIPERIT_ACTIVE_PAGE;
        const allowedTabs = ['analytics', 'form', 'history', 'monthly'];
        if (allowedTabs.includes(activePage)) {
            executeTabSwitch(activePage);

            // Alur edit dari Riwayat membuka /user/form?edit=<id>. Setelah data
            // siap, pulihkan mode edit tanpa menambah navigasi berulang.
            if (activePage === 'form' && typeof loadPeriodForEdit === 'function') {
                const editId = new URLSearchParams(window.location.search).get('edit');
                if (editId) {
                    const editRestored = await loadPeriodForEdit(editId, { navigate: false });
                    // Query hanya dibersihkan setelah mode edit benar-benar
                    // dipulihkan. Jika gagal, refresh tetap bisa mencoba ulang.
                    if (editRestored && window.history && typeof window.history.replaceState === 'function') {
                        const cleanUrl = new URL(window.location.href);
                        cleanUrl.searchParams.delete('edit');
                        window.history.replaceState(null, '', cleanUrl.pathname + cleanUrl.search + cleanUrl.hash);
                    }
                }
            }
        }

        if (typeof refreshIconsAfterDomChange === 'function') {
            refreshIconsAfterDomChange(true);
        } else if (window.lucide) {
            lucide.createIcons();
        }

        dashboardInitialized = true;
        hideAppLoadingState();
    } catch (error) {
        console.error('Gagal menginisialisasi dashboard:', error);
        const status = document.querySelector('#app-loading-skeleton [data-loading-status]');
        if (status) status.textContent = 'Gagal memuat dashboard. Silakan muat ulang halaman.';
        throw error;
    }
}

// Dua sinyal readiness (data & sesi) memakai runner yang sama, sehingga render
// tidak pernah dobel walaupun keduanya bersamaan.
const createDashboardInitializer = typeof initializeDashboardOnce === 'function'
    ? initializeDashboardOnce
    : (renderDashboard) => {
        let initialized = false;
        return () => {
            if (initialized) return;
            initialized = true;
            return renderDashboard();
        };
    };
const runDashboardInitialization = createDashboardInitializer(initializeDashboardView);

/**
 * Mengecek apakah sesi sudah siap sebelum dashboard diinisialisasi.
 * @returns {boolean}
 */
function sessionReadyForDashboard() {
    return typeof checkAuthSession !== 'function' || window.siperitSessionReady === true;
}

/** Menginisialisasi dashboard saat sinyal data dan sesi sama-sama siap. */
function maybeInitializeDashboardView() {
    if (!window.siperitInitialDataReady || !sessionReadyForDashboard()) return;
    runDashboardInitialization();
}

document.addEventListener('DOMContentLoaded', () => {
    // Muat kategori master dari DB agar template/faktor/prioritas tidak bergantung hardcode.
    if (typeof refreshMasterCategories === 'function') {
        refreshMasterCategories();
    }

    window.addEventListener('siperit:session-ready', maybeInitializeDashboardView);

    if (window.siperitInitialDataReady && sessionReadyForDashboard()) {
        runDashboardInitialization();
    } else {
        window.addEventListener('siperit:data-ready', maybeInitializeDashboardView, { once: true });
    }

    // Jika permintaan benar-benar tidak pernah selesai, jangan pernah
    // membuka dashboard dengan data kosong/default. Loader tetap menutupi
    // halaman dan memberi petunjuk untuk memuat ulang.
    window.setTimeout(() => {
        if (dashboardInitialized) return;
        const status = document.querySelector('#app-loading-skeleton [data-loading-status]');
        if (status) status.textContent = 'Koneksi data lambat. Silakan muat ulang halaman.';
    }, 30000);
});
