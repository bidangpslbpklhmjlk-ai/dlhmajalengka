/**
 * Manajemen periode & riwayat (assets/js/periode.js) - terintegrasi penuh dengan database.
 * Menangani alur simpan/tutup/edit/hapus periode dan render daftar riwayat.
 */

/** @type {number} Current history pagination page. */
let currentHistoryPage = 1;
/** @type {number} History items per page. */
let historyPerPage = 12;
/** @type {object|null} Draft of today's period when entering edit mode. */
let todayDraftData = null;

/**
 * Parse string tanggal ke timestamp milidetik secara aman.
 * @param {string} dateStr - Date string.
 * @returns {number}
 */
function getSafeTime(dateStr) {
    if (!dateStr) return 0;
    const t = new Date(dateStr).getTime();
    return isNaN(t) ? 0 : t;
}

/**
 * Simpan periode saat ini atau perbarui periode yang sedang diedit, lengkap dengan validasi/konfirmasi.
 * @returns {Promise<void>}
 */
async function saveCurrentPeriod() {
    const titleInput = document.getElementById('periode-input');
    const titleVal = titleInput ? titleInput.value.trim().toUpperCase() : '';

    // Validasi ini memastikan judul periode terisi sebelum data disimpan.
    if (!titleVal) {
        alert("SILAKAN ISI NAMA / PERIODE LAPORAN TERLEBIH DAHULU SEBELUM MENYIMPAN!");
        if (titleInput) titleInput.focus();
        return;
    }

    currentPeriodData.title = titleVal;

    // Cabang logika: jika sedang edit periode lama, simpan perubahan lalu keluar mode edit.
    if (activeEditingPeriodId) {
        // Batalkan autosave debounce agar update eksplisit tidak ditimpa payload lama.
        cancelPeriodSync();

        // SINKRONISASI UPDATE PERIODE KE MYSQL DATABASE
        const res = await enqueuePeriodWrite(() => ApiService.savePeriodeData(currentPeriodData));
        if (!res?.success) {
            alert("Gagal memperbarui periode di database: " + (res?.message || "Kesalahan server"));
            return;
        }

        // Keluar dari mode edit sebelum sinkron agar data hari ini ikut dimuat.
        // Draft pra-edit harus dibuang: restoreToday() akan menimpanya dengan draft
        // lama dan membuat autosave berikutnya mengirim data basi ke database.
        activeEditingPeriodId = null;
        todayDraftData = null;
        await syncStateWithDatabase();

        const refreshedInput = document.getElementById('periode-input');
        if (refreshedInput) {
            refreshedInput.value = currentPeriodData?.title || getTodayFormattedDate();
        }
        renderTable();
        calculateStatistics();

        showToast(`PERIODE "${titleVal}" BERHASIL DIPERBARUI DI DATABASE!`);
        return;
    }

    // Hitung rekap; jika belum ada ritasi, tampilkan peringatan dan hentikan proses simpan.
    const totals = calculatePeriodTotals(currentPeriodData.categories);

    if (totals.totalRit === 0) {
        openWarningModal({
            title: 'PERINGATAN DATA RITASI',
            message: 'Belum ada data ritasi kedatangan armada untuk disimpan hari ini.',
            cancelLabel: 'Mengerti',
            hideConfirm: true
        });
        return;
    }

    const elTitle = document.getElementById('close-summary-title');
    const elRit = document.getElementById('close-summary-rit');
    const elTonase = document.getElementById('close-summary-tonase');
    const elTrucks = document.getElementById('close-summary-trucks');

    if (elTitle) elTitle.innerText = titleVal;
    if (elRit) elRit.innerText = `${totals.totalRit} RIT`;
    if (elTonase) elTonase.innerText = `${totals.totalTonase.toFixed(1)} TON`;
    if (elTrucks) elTrucks.innerText = `${totals.activeTrucks} Unit`;

    const modalConfirm = document.getElementById('modal-confirm-close-period');
    if (modalConfirm) modalConfirm.classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
}

/**
 * Jalankan alur tutup periode ke backend lalu tampilkan modal ringkasan.
 * @returns {Promise<void>}
 */
async function executeClosePeriod() {
    const modalConfirm = document.getElementById('modal-confirm-close-period');
    if (modalConfirm) modalConfirm.classList.add('hidden');

    const dateKey = currentPeriodData.dateKey || getLocalDateKey();
    const titleVal = currentPeriodData.title || `PERIODE ${dateKey}`;
    const totals = calculatePeriodTotals(currentPeriodData.categories);

    // Batalkan autosave debounce: penutupan adalah penulisan eksplisit terakhir,
    // jadi payload lama tidak boleh terkirim setelah periode ditutup.
    if (typeof cancelPeriodSync === 'function') {
        cancelPeriodSync();
    }

    // Langkah 1: simpan data periode sebagai tertutup ke backend.
    try {
        const saveRes = await enqueuePeriodWrite(() => ApiService.savePeriodeData({ ...currentPeriodData, is_closed: 1 }));
        if (!saveRes || !saveRes.success) {
            alert("Gagal menyimpan periode ke database: " + ((saveRes && saveRes.message) || "Kesalahan server"));
            return;
        }
        // Langkah 2: panggil endpoint close untuk memastikan status penutupan tercatat resmi.
        const closeRes = await enqueuePeriodWrite(() => ApiService.closePeriode({ period_id: saveRes.period_id, date_key: dateKey, title: titleVal }));
        if (!closeRes || !closeRes.success) {
            alert("Gagal menutup periode di database: " + ((closeRes && closeRes.message) || "Kesalahan server"));
            return;
        }
    } catch (err) {
        console.error("Gagal menutup periode di server backend:", err);
        alert("Terjadi kesalahan saat menutup periode. Periode belum tertutup.");
        return;
    }

    // Langkah 3: tarik ulang state dari database agar UI memakai data resmi terbaru.
    await syncStateWithDatabase();

    const elTyTitle = document.getElementById('thankyou-summary-title');
    const elTyRit = document.getElementById('thankyou-summary-rit');
    const elTyTon = document.getElementById('thankyou-summary-tonase');

    if (elTyTitle) elTyTitle.innerText = titleVal;
    if (elTyRit) elTyRit.innerText = `${totals.totalRit} RIT`;
    if (elTyTon) elTyTon.innerText = `${totals.totalTonase.toFixed(1)} TON`;

    const modalThankYou = document.getElementById('modal-thankyou-period');
    if (modalThankYou) modalThankYou.classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
}

/**
 * Selesaikan alur penutupan, reset filter, dan pindah ke tab riwayat.
 */
function finishPeriodAndReset() {
    const modalThankYou = document.getElementById('modal-thankyou-period');
    if (modalThankYou) modalThankYou.classList.add('hidden');

    const searchInput = document.getElementById('history-search-input');
    const monthSelect = document.getElementById('history-filter-month');
    const yearSelect = document.getElementById('history-filter-year');
    
    if (searchInput) searchInput.value = '';
    if (monthSelect) monthSelect.value = '';
    if (yearSelect) yearSelect.value = '';

    // Urutkan TERBARU -> TERLAMA & mulai dari halaman 1 agar card periode yang baru ditutup langsung tampil
    const sortSelect = document.getElementById('history-sort-by');
    if (sortSelect) sortSelect.value = 'period_desc';
    currentHistoryPage = 1;

    createNewPeriod();

    switchTab('history'); // sudah memanggil renderHistoryCards() secara internal
}

/** Tutup modal konfirmasi tutup periode tanpa menyimpan. */
function cancelClosePeriod() {
    const modalConfirm = document.getElementById('modal-confirm-close-period');
    if (modalConfirm) modalConfirm.classList.add('hidden');
}

/** Reset state ke template periode hari ini yang baru. */
function createNewPeriod() {
    activeEditingPeriodId = null;
    currentPeriodData = loadFreshTemplate();

    const todayStr = getTodayFormattedDate();
    const inputPeriode = document.getElementById('periode-input');

    if (inputPeriode) {
        inputPeriode.value = todayStr;
        currentPeriodData.title = todayStr;
    }

    renderTable();
    calculateStatistics();
}

/**
 * Muat periode ke mode edit.
 * @param {string|number} periodId - Period id to edit.
 * @param {object} [options] - Opsi navigasi setelah mode edit aktif.
 * @param {boolean} [options.navigate] - Apakah harus menuju halaman form.
 * @returns {Promise<boolean>} True bila mode edit berhasil dipulihkan.
 */
async function loadPeriodForEdit(periodId, { navigate = true } = {}) {
    // Pastikan tidak ada notifikasi lain (mis. konfirmasi hapus) yang masih aktif
    // saat masuk ke Mode Edit, agar callback lamanya tidak ikut tereksekusi.
    closeWarningModal();

    let target = (savedPeriodsList || []).find(p => p.id === periodId || p.db_id == periodId);

    // Jika tidak ditemukan di memori lokal, ambil langsung dari database
    if (!target && window.ApiService) {
        try {
            const dbTarget = await ApiService.getPeriodeData(null, periodId);
            if (dbTarget) target = dbTarget;
        } catch (error) {
            console.error('Gagal memuat periode untuk diedit:', error);
            notifyDatabaseLoadError('Gagal memuat periode yang akan diedit. Silakan coba lagi.');
            return false;
        }
    }

    if (!target) {
        alert("Data periode tidak ditemukan.");
        return false;
    }

    if (!activeEditingPeriodId && currentPeriodData) {
        todayDraftData = JSON.parse(JSON.stringify(currentPeriodData));
    }

    // Batalkan autosave harian yang masih tertunda agar tidak terkirim ke
    // periode yang sedang dibuka untuk diedit.
    if (typeof syncDbDebounceTimer !== 'undefined' && syncDbDebounceTimer) {
        clearTimeout(syncDbDebounceTimer);
        syncDbDebounceTimer = null;
    }

    activeEditingPeriodId = target.id || ('period_' + target.db_id);
    currentPeriodData = JSON.parse(JSON.stringify(target));

    const inputPeriode = document.getElementById('periode-input');
    if (inputPeriode) inputPeriode.value = (currentPeriodData.title || '').toUpperCase();

    renderTable();
    calculateStatistics();

    if (navigate) {
        navigateToUserPage('form', { edit: activeEditingPeriodId });
    }

    showToast(`MENGEDIT PERIODE "${currentPeriodData.title}"`);

    return true;
}

/**
 * Keluar dari mode edit dan kembalikan data periode hari ini dari draft atau database.
 * @returns {Promise<void>}
 */
async function exitEditModeAndRestoreToday() {
    activeEditingPeriodId = null;

    if (todayDraftData) {
        currentPeriodData = JSON.parse(JSON.stringify(todayDraftData));
        todayDraftData = null;
    } else {
        const todayDateKey = getLocalDateKey();
        if (window.ApiService) {
            try {
                const dbToday = await ApiService.getPeriodeData(todayDateKey);
                if (dbToday && (dbToday.db_id || (dbToday.categories && dbToday.categories.some(c => c.trucks && c.trucks.length > 0)))) {
                    currentPeriodData = dbToday;
                } else {
                    createNewPeriod();
                }
            } catch (error) {
                console.error('Gagal memuat periode hari ini:', error);
                notifyDatabaseLoadError('Gagal memuat periode hari ini. Form kosong dibuat sementara.');
                createNewPeriod();
            }
        } else {
            createNewPeriod();
        }
    }

    const todayStr = getTodayFormattedDate();
    const inputPeriode = document.getElementById('periode-input');
    if (inputPeriode) inputPeriode.value = todayStr;
    currentPeriodData.title = todayStr;

    renderTable();
    calculateStatistics();

}

/**
 * Konfirmasi lalu hapus data periode dari database.
 * @param {string|number} periodId - ID periode yang akan dihapus.
 */
function deletePeriodRecord(periodId) {
    const target = (savedPeriodsList || []).find(p => p.id === periodId || p.db_id == periodId);
    const targetTitle = target ? target.title : 'Periode ini';

    openWarningModal({
        title: 'KONFIRMASI HAPUS PERIODE',
        message: `Apakah Anda yakin ingin menghapus data periode "${targetTitle}"? Tindakan ini tidak dapat dibatalkan.`,
        cancelLabel: 'Batal',
        confirmLabel: 'Ya, Hapus',
        onConfirm: async () => {
            const deleteId = target ? (target.db_id || target.id) : periodId;
            const deleteDateKey = target ? target.dateKey : '';

            try {
                // HAPUS LANGSUNG DARI MYSQL DATABASE
                const res = await ApiService.deletePeriod(deleteId, deleteDateKey);
                if (!res?.success) {
                    alert("Gagal menghapus periode dari database: " + (res?.message || "Kesalahan server"));
                    return;
                }

                // Ambil riwayat terbaru; bila gagal, daftar lama sengaja dipertahankan.
                try {
                    const dbHistory = await ApiService.getRiwayatData();
                    if (Array.isArray(dbHistory)) {
                        savedPeriodsList = dbHistory;
                    }
                } catch (historyError) {
                    console.error('Gagal memuat ulang riwayat setelah hapus:', historyError);
                    notifyDatabaseLoadError('Periode dihapus, tetapi riwayat gagal dimuat ulang. Data lama tetap ditampilkan.');
                }

                updateHistoryCountBadge();
                renderHistoryCards(true);
                updateAnalyticsView();

                showToast("PERIODE BERHASIL DIHAPUS DARI DATABASE.");
            } catch (error) {
                console.error('Gagal menghapus periode dari database:', error);
                notifyDatabaseLoadError('Gagal menghapus periode dari database. Silakan coba lagi.');
            }
        }
    });
}

/** Reset/batalkan form saat ini dengan konfirmasi sesuai mode. */
function resetCurrentFormWithConfirmation() {
    if (activeEditingPeriodId) {
        if (confirm("Membatalkan edit periode ini dan kembali ke form input harian?")) {
            exitEditModeAndRestoreToday();
        }
    } else {
        if (confirm("Apakah Anda yakin ingin mereset formulir harian ini? Isian harian akan dikosongkan.")) {
            createNewPeriod();
        }
    }
}

/** Perbarui badge jumlah riwayat di UI. */
function updateHistoryCountBadge() {
    const el = document.getElementById('history-count');
    if (el) {
        el.innerText = savedPeriodsList ? savedPeriodsList.length : 0;
    }
}

/**
 * Ubah jumlah item per halaman riwayat lalu render ulang daftar.
 * @param {string|number} val - Nilai item per halaman terpilih.
 */
function changeHistoryPerPage(val) {
    historyPerPage = parseInt(val, 10) || 12;
    currentHistoryPage = 1;
    renderHistoryCards(true);
}

/**
 * Ubah halaman riwayat aktif lalu render ulang kartu.
 * @param {number} newPage - Nomor halaman tujuan.
 */
function changeHistoryPage(newPage) {
    currentHistoryPage = newPage;
    renderHistoryCards(false);
    
    const section = document.getElementById('section-history');
    if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

/**
 * Render kartu riwayat periode yang sudah difilter, diurutkan, dan dipaginasi.
 * @param {boolean} [resetPage=true] - Apakah reset ke halaman pertama.
 */
function renderHistoryCards(resetPage = true) {
    const container = document.getElementById('history-container');
    if (!container) return;

    if (resetPage) currentHistoryPage = 1;

    const searchVal = (document.getElementById('history-search-input')?.value || '').trim().toUpperCase();
    const filterMonth = (document.getElementById('history-filter-month')?.value || '').toUpperCase();
    const filterYear = (document.getElementById('history-filter-year')?.value || '').toUpperCase();
    const sortBy = document.getElementById('history-sort-by')?.value || 'period_asc';
    
    const perPageSelect = document.getElementById('history-per-page');
    if (perPageSelect) {
        historyPerPage = parseInt(perPageSelect.value, 10) || 12;
    }

    let filteredList = (savedPeriodsList || []).filter(period => {
        if (!period) return false;
        const title = (period.title || '').toUpperCase();
        const dateKey = (period.dateKey || '').toUpperCase();

        const matchesSearch = !searchVal || title.includes(searchVal) || dateKey.includes(searchVal);

        let matchesMonth = true;
        if (filterMonth) {
            const monthIdx = MONTHS_FULL.indexOf(filterMonth) + 1;
            const monthNumStr = monthIdx < 10 ? `0${monthIdx}` : `${monthIdx}`;

            matchesMonth = title.includes(filterMonth) || dateKey.includes(`-${monthNumStr}-`);
        }

        let matchesYear = true;
        if (filterYear) {
            matchesYear = title.includes(filterYear) || dateKey.includes(filterYear);
        }

        return matchesSearch && matchesMonth && matchesYear;
    });

    filteredList.sort((a, b) => {
        const timePeriodA = parsePeriodDate(a);
        const timePeriodB = parsePeriodDate(b);

        const timeCreatedA = getSafeTime(a.savedAt) || getSafeTime(a.updatedAt) || 0;
        const timeCreatedB = getSafeTime(b.savedAt) || getSafeTime(b.updatedAt) || 0;
        const timeUpdatedA = getSafeTime(a.updatedAt) || getSafeTime(a.savedAt) || 0;
        const timeUpdatedB = getSafeTime(b.updatedAt) || getSafeTime(b.savedAt) || 0;

        switch (sortBy) {
            case 'period_asc': return timePeriodA - timePeriodB;
            case 'period_desc': return timePeriodB - timePeriodA;
            case 'created_asc': return timeCreatedA - timeCreatedB;
            case 'created_desc': return timeCreatedB - timeCreatedA;
            case 'updated_desc': return timeUpdatedB - timeUpdatedA;
            default: return timePeriodB - timePeriodA;
        }
    });

    const totalItems = filteredList.length;
    const totalPages = Math.ceil(totalItems / historyPerPage) || 1;

    if (currentHistoryPage > totalPages) currentHistoryPage = totalPages;
    if (currentHistoryPage < 1) currentHistoryPage = 1;

    const startIndex = (currentHistoryPage - 1) * historyPerPage;
    const endIndex = startIndex + historyPerPage;
    const paginatedList = filteredList.slice(startIndex, endIndex);

    container.innerHTML = '';

    if (totalItems === 0) {
        container.innerHTML = `
            <div class="col-span-full text-center py-12 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                <i data-lucide="folder-search" class="w-12 h-12 text-slate-300 mx-auto mb-3"></i>
                <h3 class="font-bold text-slate-600 text-sm">Data Periode Tidak Ditemukan di Database</h3>
                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau filter Anda.</p>
            </div>
        `;
        renderPaginationBar(0, 1, 0, 0);
        if (window.lucide) lucide.createIcons();
        return;
    }

    paginatedList.forEach(period => {
        const periodTotals = calculatePeriodTotals(period.categories);
        const periodTotalRit = periodTotals.totalRit;
        const periodTotalTonase = periodTotals.totalTonase;
        const activeTruckCount = periodTotals.activeTrucks;

        const dateCreatedStr = period.savedAt ? new Date(period.savedAt).toLocaleDateString('id-ID') : '-';
        const dateUpdatedStr = period.updatedAt ? new Date(period.updatedAt).toLocaleDateString('id-ID') : dateCreatedStr;

        const card = document.createElement('div');
        card.className = "bg-slate-50 rounded-2xl p-5 border border-slate-200 hover:border-blue-500/50 hover:shadow-md transition-all flex flex-col justify-between";
        card.innerHTML = `
            <div>
                <div class="flex justify-between items-start mb-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 bg-blue-100 text-blue-800 rounded-md">Periode</span>
                    <div class="text-right text-[10px] text-slate-400">
                        <div>Dibuat: ${dateCreatedStr}</div>
                        <div>Edit: ${dateUpdatedStr}</div>
                    </div>
                </div>
                <h3 class="font-bold text-slate-900 text-base mb-3">${escapeHtml(period.title)}</h3>
                
                <div class="grid grid-cols-3 gap-1.5 my-3 p-2.5 bg-white rounded-xl border border-slate-100 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[9px]">TOTAL RIT</span>
                        <span class="font-black text-blue-600 text-xs">${periodTotalRit} RIT</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[9px]">TONASE</span>
                        <span class="font-black text-emerald-600 text-xs">${periodTotalTonase.toFixed(1)} TON</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[9px]">ARMADA</span>
                        <span class="font-bold text-slate-800 text-xs">${activeTruckCount} Unit</span>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200/60 flex items-center justify-between space-x-2 mt-2">
                <button onclick="exportSinglePeriodExcel('${period.id}')" class="flex-1 px-2.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg transition-all flex items-center justify-center space-x-1 cursor-pointer">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                    <span>Excel</span>
                </button>
                <button onclick="loadPeriodForEdit('${period.id}')" class="px-2.5 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 rounded-lg transition-all flex items-center space-x-1 cursor-pointer">
                    <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                    <span>Edit</span>
                </button>
                <button onclick="deletePeriodRecord('${period.id}')" class="px-2 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 rounded-lg transition-all cursor-pointer" title="Hapus Periode dari Database">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        `;
        container.appendChild(card);
    });

    renderPaginationBar(totalItems, totalPages, startIndex + 1, Math.min(endIndex, totalItems));
    if (window.lucide) lucide.createIcons();
}

/**
 * Render kontrol paginasi riwayat dan teks ringkasan.
 *
 * @param {number} totalItems - Total item hasil filter.
 * @param {number} totalPages - Total halaman.
 * @param {number} startNum - Nomor item pertama di halaman.
 * @param {number} endNum - Nomor item terakhir di halaman.
 */
function renderPaginationBar(totalItems, totalPages, startNum, endNum) {
    let paginationContainer = document.getElementById('history-pagination-bar');
    
    if (!paginationContainer) {
        const historySection = document.getElementById('history-container');
        if (!historySection) return;

        paginationContainer = document.createElement('div');
        paginationContainer.id = 'history-pagination-bar';
        historySection.parentNode.insertBefore(paginationContainer, historySection.nextSibling);
    }

    if (totalItems === 0) {
        paginationContainer.innerHTML = '';
        return;
    }

    let startPage = 1;
    let endPage = totalPages;

    if (totalPages > 5) {
        startPage = Math.max(1, currentHistoryPage - 2);
        endPage = Math.min(totalPages, startPage + 4);

        if (endPage - startPage < 4) {
            startPage = Math.max(1, endPage - 4);
        }
    }

    let pageButtonsHtml = '';
    for (let i = startPage; i <= endPage; i++) {
        if (i === currentHistoryPage) {
            pageButtonsHtml += `
                <button class="px-3 py-1.5 text-xs font-bold text-white bg-blue-600 rounded-lg shadow-sm">
                    ${i}
                </button>
            `;
        } else {
            pageButtonsHtml += `
                <button onclick="changeHistoryPage(${i})" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-blue-600 rounded-lg transition-all cursor-pointer">
                    ${i}
                </button>
            `;
        }
    }

    paginationContainer.innerHTML = `
        <div class="mt-6 pt-4 border-t border-slate-200/80 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-xs text-slate-500 font-medium">
                Menampilkan <span class="font-bold text-slate-800">${startNum}</span> - <span class="font-bold text-slate-800">${endNum}</span> dari <span class="font-bold text-slate-800">${totalItems}</span> Total Periode
            </div>

            <div class="flex items-center space-x-1.5">
                <button 
                    onclick="changeHistoryPage(${currentHistoryPage - 1})" 
                    ${currentHistoryPage === 1 ? 'disabled class="px-3 py-1.5 text-xs font-medium text-slate-300 bg-slate-100 rounded-lg cursor-not-allowed flex items-center space-x-1"' : 'class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-blue-600 rounded-lg transition-all cursor-pointer flex items-center space-x-1"'}
                >
                    <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                    <span>Prev</span>
                </button>

                <div class="flex items-center space-x-1">
                    ${pageButtonsHtml}
                </div>

                <button 
                    onclick="changeHistoryPage(${currentHistoryPage + 1})" 
                    ${currentHistoryPage === totalPages ? 'disabled class="px-3 py-1.5 text-xs font-medium text-slate-300 bg-slate-100 rounded-lg cursor-not-allowed flex items-center space-x-1"' : 'class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-blue-600 rounded-lg transition-all cursor-pointer flex items-center space-x-1"'}
                >
                    <span>Next</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        </div>
    `;
}