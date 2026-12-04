/**
 * Manajemen modal tambah & edit armada (assets/js/armada.js) - terintegrasi penuh dengan database.
 * Menangani modal kedatangan, pemilihan master armada, dan aksi edit/hapus truk.
 */

/** @type {Array<object>} Cached master armada list from the last successful fetch. */
let cachedMasterArmadaList = [];

/**
 * Tampilkan notifikasi gagal memuat master armada sesuai isi cache.
 * @param {unknown} error - Kesalahan dari ApiService.
 */
function notifyMasterArmadaLoadFailure(error) {
    console.error('Gagal memuat master armada dari database:', error);
    if (typeof showAppToast !== 'function') return;

    const hasCachedList = Array.isArray(cachedMasterArmadaList) && cachedMasterArmadaList.length > 0;
    showAppToast({
        title: 'Gagal Memuat Armada',
        message: hasCachedList
            ? 'Daftar armada terakhir yang berhasil dimuat tetap digunakan.'
            : 'Daftar armada gagal dimuat. Silakan coba lagi.',
        type: 'warning'
    });
}

// =========================================================================
// 1. PENGELOLAAN MODAL CATAT KEDATANGAN ARMADA (+1 RIT)
// =========================================================================

/**
 * Sesuaikan field modal kedatangan berdasarkan kategori yang dipilih.
 * @param {string} categoryVal - Selected category name.
 */
function handleCategoryChange(categoryVal) {
    const catName = (categoryVal || 'ARM ROLL').toUpperCase().trim();
    
    const nopolInput = document.getElementById('armada-nopol');
    const nopolSelect = document.getElementById('armada-nopol-select');
    const nopolSelectContainer = document.getElementById('container-armada-nopol-select');
    const nopolInputContainer = document.getElementById('container-armada-nopol-input');
    
    const sopirInput = document.getElementById('armada-sopir');
    const tonaseInput = document.getElementById('armada-tonase');
    const jenisContainer = document.getElementById('container-jenis-armada');
    const jenisInput = document.getElementById('armada-jenis');

    const isBecakMotor = catName === 'BECAK MOTOR' || catName.includes('CATOR');
    const isLainnya = catName === 'LAINNYA';

    if (sopirInput) sopirInput.value = '';

    if (jenisContainer) {
        if (isLainnya) {
            jenisContainer.classList.remove('hidden');
            if (jenisInput) jenisInput.setAttribute('required', 'required');
        } else {
            jenisContainer.classList.add('hidden');
            if (jenisInput) {
                jenisInput.removeAttribute('required');
                jenisInput.value = '';
            }
        }
    }

    if (isBecakMotor || isLainnya) {
        if (nopolSelectContainer) nopolSelectContainer.classList.add('hidden');
        if (nopolSelect) nopolSelect.removeAttribute('required');

        if (nopolInputContainer) nopolInputContainer.classList.remove('hidden');

        if (nopolInput) {
            if (isBecakMotor) {
                nopolInput.value = 'BECAK MOTOR';
                nopolInput.removeAttribute('required');
            } else {
                nopolInput.value = '';
                nopolInput.setAttribute('required', 'required');
            }
        }

        if (sopirInput) {
            if (isBecakMotor) sopirInput.removeAttribute('required');
            else sopirInput.setAttribute('required', 'required');
        }
    } else {
        if (nopolInputContainer) nopolInputContainer.classList.add('hidden');
        if (nopolInput) {
            nopolInput.removeAttribute('required');
        }

        if (nopolSelectContainer) nopolSelectContainer.classList.remove('hidden');
        if (nopolSelect) {
            nopolSelect.setAttribute('required', 'required');
        }

        populateNopolDropdownForCategory(catName);

        if (sopirInput) sopirInput.setAttribute('required', 'required');
    }

    if (tonaseInput) {
        const factor = getTonaseFactor(catName);
        tonaseInput.value = factor;
    }
}

/**
 * Isi opsi dropdown nopol untuk kategori dari API master armada.
 * @param {string} catName - Nama kategori.
 * @returns {Promise<void>}
 */
async function populateNopolDropdownForCategory(catName) {
    const nopolSelect = document.getElementById('armada-nopol-select');
    const sopirInput = document.getElementById('armada-sopir');
    if (!nopolSelect) return;

    nopolSelect.innerHTML = '<option value="">-- MEMUAT DATA ARMADA... --</option>';

    let masterData = null;
    try {
        masterData = await ApiService.getMasterArmada();

        if (masterData && Array.isArray(masterData.raw_list)) {
            cachedMasterArmadaList = masterData.raw_list;
        }

        // Simpan template kategori dari DB agar form/template UI tidak bergantung hardcode.
        if (masterData && Array.isArray(masterData.categories) && typeof setMasterCategoryTemplate === 'function') {
            setMasterCategoryTemplate(masterData.categories);
            populateCategoryDropdown();
        }
    } catch (error) {
        notifyMasterArmadaLoadFailure(error);
    }

    // Data DB yang baru berhasil diambil lebih utama; bila gagal, pakai cache terakhir.
    let nopolList = [];
    if (masterData && masterData.grouped_by_category && masterData.grouped_by_category[catName]) {
        nopolList = masterData.grouped_by_category[catName];
    } else if (!masterData) {
        const expectedCategory = String(catName || '').toUpperCase();
        nopolList = (cachedMasterArmadaList || []).filter(item =>
            String(item.category_name || '').toUpperCase() === expectedCategory
        );
    }

    nopolSelect.innerHTML = '<option value="">-- PILIH NOMOR POLISI --</option>';
    nopolList.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item.nopol.toUpperCase();
        opt.dataset.sopir = item.sopir.toUpperCase();
        opt.textContent = `${item.nopol.toUpperCase()}`;
        nopolSelect.appendChild(opt);
    });

    const optManual = document.createElement('option');
    optManual.value = '__CUSTOM__';
    optManual.textContent = '+ INPUT NOPOL BARU (MANUAL)';
    nopolSelect.appendChild(optManual);

    if (sopirInput && nopolSelect.value === '') {
        sopirInput.value = '';
    }
}

/**
 * Tangani perubahan pilihan dropdown nopol, termasuk mode input manual.
 * @param {HTMLSelectElement} selectEl - Nopol select element.
 */
function handleNopolSelectChange(selectEl) {
    const val = selectEl.value;
    const nopolInput = document.getElementById('armada-nopol');
    const nopolInputContainer = document.getElementById('container-armada-nopol-input');
    const sopirInput = document.getElementById('armada-sopir');

    const selectedOption = selectEl.options[selectEl.selectedIndex];

    if (val === '__CUSTOM__') {
        if (nopolInputContainer) nopolInputContainer.classList.remove('hidden');
        if (nopolInput) {
            nopolInput.value = '';
            nopolInput.setAttribute('required', 'required');
            nopolInput.focus();
        }
        if (sopirInput) sopirInput.value = '';
    } else if (val) {
        if (nopolInputContainer) nopolInputContainer.classList.add('hidden');
        if (nopolInput) {
            nopolInput.value = val;
            nopolInput.removeAttribute('required');
        }
        if (selectedOption && selectedOption.dataset && selectedOption.dataset.sopir) {
            if (sopirInput) sopirInput.value = selectedOption.dataset.sopir;
        }
    } else {
        if (nopolInputContainer) nopolInputContainer.classList.add('hidden');
        if (nopolInput) {
            nopolInput.value = '';
            nopolInput.removeAttribute('required');
        }
        if (sopirInput) sopirInput.value = '';
    }
}

/**
 * Isi dropdown kategori armada dari template master database (dengan fallback aman).
 */
function populateCategoryDropdown() {
    const select = document.getElementById('armada-kategori');
    if (!select) return;

    const current = select.value;
    const categories = (typeof getMasterCategoryTemplate === 'function')
        ? getMasterCategoryTemplate()
        : (Array.isArray(window.siperitMasterCategories) ? window.siperitMasterCategories : []);

    if (!Array.isArray(categories) || categories.length === 0) return;

    select.innerHTML = '';
    categories.forEach(cat => {
        const opt = document.createElement('option');
        opt.value = cat.name;
        opt.textContent = cat.name;
        select.appendChild(opt);
    });

    // Pertahankan pilihan sebelumnya bila masih ada; jika tidak, pakai kategori pertama.
    const hasCurrent = categories.some(c => c.name === current);
    select.value = hasCurrent ? current : categories[0].name;
}

/**
 * Tampilkan atau sembunyikan modal tambah kedatangan dan set nilai default-nya.
 * @param {boolean} show - Apakah modal ditampilkan.
 */
function toggleModalAddArmada(show) {
    const modal = document.getElementById('modal-armada');
    if (!modal) return;

    if (show) {
        const form = document.getElementById('form-armada');
        if (form) form.reset();
        
        const armadaIdInput = document.getElementById('armada-id');
        if (armadaIdInput) armadaIdInput.value = '';

        const tglInput = document.getElementById('armada-tanggal');
        if (tglInput) {
            const todayStr = getLocalDateKey();
            tglInput.value = todayStr;
            tglInput.setAttribute('max', todayStr);
        }

        // Isi kategori dari DB/template master sebelum menentukan default.
        populateCategoryDropdown();
        const katInput = document.getElementById('armada-kategori');
        const defaultCat = katInput ? katInput.value : 'ARM ROLL';
        handleCategoryChange(defaultCat);

        modal.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    } else {
        modal.classList.add('hidden');
    }
}

/**
 * Validasi dan kirim data kedatangan baru dari form modal.
 * @param {Event} event - Submit event.
 * @returns {Promise<void>}
 */
async function handleSaveArmada(event) {
    event.preventDefault();

    const inputDateVal = document.getElementById('armada-tanggal')?.value;
    const todayDateKey = getLocalDateKey();

    if (inputDateVal && inputDateVal > todayDateKey) {
        alert("TANGGAL INPUT TIDAK BOLEH MELEBIHI HARI INI (MASA DEPAN)!");
        return;
    }

    const categoryName = (document.getElementById('armada-kategori')?.value || 'ARM ROLL').toUpperCase();
    const nopolSelectVal = document.getElementById('armada-nopol-select')?.value || '';
    let nopol = (document.getElementById('armada-nopol')?.value || '').toUpperCase().trim();

    if (nopolSelectVal && nopolSelectVal !== '__CUSTOM__' && (!nopol || nopolSelectVal !== nopol)) {
        nopol = nopolSelectVal.toUpperCase().trim();
    }

    let sopir = (document.getElementById('armada-sopir')?.value || '').toUpperCase().trim();
    let sumber = (document.getElementById('armada-sumber')?.value || '').toUpperCase().trim();
    let jenisArmada = (document.getElementById('armada-jenis')?.value || '').toUpperCase().trim();
    let inputTonase = parseFloat(document.getElementById('armada-tonase')?.value);

    const isBecakMotor = categoryName === 'BECAK MOTOR' || categoryName.includes('CATOR');
    const isLainnya = categoryName === 'LAINNYA';

    if (isBecakMotor) {
        if (!nopol) nopol = 'BECAK MOTOR';
        if (!sopir) sopir = '-';
    } else {
        if (!nopol || !sopir) {
            alert("NOMOR POLISI DAN NAMA SOPIR WAJIB DIISI!");
            return;
        }
    }

    if (isLainnya && jenisArmada && !sopir.includes(jenisArmada)) {
        sopir = `${sopir} (${jenisArmada})`;
    }

    const defaultTonFactor = getTonaseFactor(categoryName);
    const addedTonase = isNaN(inputTonase) ? defaultTonFactor : inputTonase;
    const periodTitle = formatPeriodTitleFromDate(inputDateVal) || `PERIODE ${inputDateVal}`;

    // Batalkan autosave debounce yang tertunda supaya payload lama tidak
    // menimpa kedatangan yang baru saja disimpan ke database.
    cancelPeriodSync();

    let saveRes = null;
    try {
        const payload = {
            tanggal: inputDateVal,
            kategori: categoryName,
            nopol: nopol,
            sopir: sopir,
            sumber: sumber || 'KEDATANGAN TPA',
            tonase: addedTonase,
            period_title: periodTitle
        };

        const res = await enqueuePeriodWrite(() => ApiService.saveKedatangan(payload));
        saveRes = res;
        if (!res.success) {
            alert("Gagal menyimpan ke database: " + res.message);
            return;
        }
    } catch (err) {
        console.error("Gagal terhubung ke API Simpan Kedatangan:", err);
        alert("Terjadi kesalahan jaringan saat menyimpan ke database.");
        return;
    }

    toggleModalAddArmada(false);

    // TANGGAL LAMPAU: data sudah tersimpan sebagai periode (tertutup) di database dan hanya tampil
    // di tab Riwayat Periode. Tab Input Periode (khusus hari ini) TIDAK disentuh sama sekali.
    // Berlaku juga bila periode hari ini SUDAH DITUTUP: ritasi baru ditambahkan ke kartu Riwayat-nya.
    const periodAlreadyClosed = !!(saveRes && saveRes.data && Number(saveRes.data.is_closed) === 1);
    if ((inputDateVal && inputDateVal < todayDateKey) || periodAlreadyClosed) {
        await refreshHistoryFromDatabase();
        showToast(`RITASI ${nopol} TERSIMPAN KE RIWAYAT PERIODE: ${periodTitle}`);
        return;
    }

    // TANGGAL HARI INI: sinkronkan seluruh state langsung dari database MySQL
    await syncStateWithDatabase();

    showToast(`KEDATANGAN ARMADA ${nopol} BERHASIL TERSIMPAN DI DATABASE!`);
}

// =========================================================================
// 2. FITUR EDIT ARMADA - POPUP FORM KHUSUS HANYA NOPOL DAN NAMA SOPIR
// =========================================================================

/**
 * Buka modal edit armada untuk baris truk yang dipilih.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @returns {Promise<void>}
 */
async function openEditArmada(catIdx, truckIdx) {
    // Hanya dapat dijalankan melalui Mode Edit Periode
    if (activeEditingPeriodId === null) return;

    if (!currentPeriodData || !currentPeriodData.categories[catIdx]) return;
    
    const truck = currentPeriodData.categories[catIdx].trucks[truckIdx];
    if (!truck) return;

    const modal = document.getElementById('modal-edit-armada');
    if (!modal) return;

    const catIdxInput = document.getElementById('edit-armada-cat-idx');
    const truckIdxInput = document.getElementById('edit-armada-truck-idx');
    const nopolSelect = document.getElementById('edit-armada-nopol-select');
    const sopirInput = document.getElementById('edit-armada-sopir');

    if (catIdxInput) catIdxInput.value = catIdx;
    if (truckIdxInput) truckIdxInput.value = truckIdx;

    const currentNopol = (truck.nopol || '').toUpperCase().trim();
    const currentSopir = (truck.sopir || '').toUpperCase().trim();

    if (sopirInput) sopirInput.value = currentSopir;

    // Muat data master armada untuk dropdown NOPOL
    if (nopolSelect) {
        nopolSelect.innerHTML = '<option value="">-- MEMUAT PILIHAN NOPOL... --</option>';

        let masterData = null;
        try {
            masterData = await ApiService.getMasterArmada();
        } catch (error) {
            notifyMasterArmadaLoadFailure(error);
        }

        let masterList = [];
        if (masterData && Array.isArray(masterData.raw_list)) {
            masterList = masterData.raw_list;
            cachedMasterArmadaList = masterList;
        } else {
            // API gagal (mis. koneksi terputus): pakai cache terakhir yang berhasil dimuat
            masterList = cachedMasterArmadaList || [];
        }

        nopolSelect.innerHTML = '<option value="">-- PILIH NOMOR POLISI --</option>';

        let isCurrentNopolInList = false;

        masterList.forEach(item => {
            const opt = document.createElement('option');
            opt.value = item.nopol.toUpperCase();
            opt.dataset.sopir = item.sopir.toUpperCase();
            opt.dataset.category = item.category_name ? item.category_name.toUpperCase() : '';
            opt.textContent = `${item.nopol.toUpperCase()} - ${item.sopir.toUpperCase()}${item.category_name ? ` (${item.category_name})` : ''}`;
            
            if (item.nopol.toUpperCase() === currentNopol) {
                opt.selected = true;
                isCurrentNopolInList = true;
            }
            nopolSelect.appendChild(opt);
        });

        // Jika armada yang sedang diedit belum ada di daftar master, tambahkan opsi tersebut
        if (currentNopol && !isCurrentNopolInList) {
            const optCurrent = document.createElement('option');
            optCurrent.value = currentNopol;
            optCurrent.dataset.sopir = currentSopir;
            optCurrent.textContent = `${currentNopol} - ${currentSopir} (Saat Ini)`;
            optCurrent.selected = true;
            nopolSelect.insertBefore(optCurrent, nopolSelect.firstChild.nextSibling);
        }
    }

    modal.classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
}

/**
 * Sinkronkan field sopir saat pilihan nopol di modal edit armada berubah.
 * @param {HTMLSelectElement} selectEl - Nopol select element.
 */
function handleEditNopolChange(selectEl) {
    const selectedOption = selectEl.options[selectEl.selectedIndex];
    const sopirInput = document.getElementById('edit-armada-sopir');

    if (selectedOption && selectedOption.dataset && selectedOption.dataset.sopir) {
        if (sopirInput) {
            sopirInput.value = selectedOption.dataset.sopir;
        }
    }
}

/** Tutup modal edit armada. */
function closeEditArmadaModal() {
    const modal = document.getElementById('modal-edit-armada');
    if (modal) modal.classList.add('hidden');
}

/**
 * Simpan perubahan identitas armada (nopol/sopir) ke state periode saat ini.
 * @param {Event} event - Submit event.
 * @returns {Promise<void>}
 */
async function handleSaveEditArmada(event) {
    event.preventDefault();

    const catIdxVal = document.getElementById('edit-armada-cat-idx')?.value;
    const truckIdxVal = document.getElementById('edit-armada-truck-idx')?.value;

    if (catIdxVal === '' || truckIdxVal === '') return;

    const catIdx = parseInt(catIdxVal, 10);
    const truckIdx = parseInt(truckIdxVal, 10);

    const nopolSelect = document.getElementById('edit-armada-nopol-select');
    const newNopol = (nopolSelect?.value || '').toUpperCase().trim();
    const newSopir = (document.getElementById('edit-armada-sopir')?.value || '').toUpperCase().trim();

    if (!newNopol || !newSopir) {
        alert("Nomor Polisi dan Nama Sopir wajib diisi!");
        return;
    }

    if (currentPeriodData && currentPeriodData.categories[catIdx] && currentPeriodData.categories[catIdx].trucks[truckIdx]) {
        const targetTruck = currentPeriodData.categories[catIdx].trucks[truckIdx];
        
        // HANYA UPDATE NOPOL DAN SOPIR, TIDAK MENGUBAH RITASI MAUPUN MENAMBAH BARIS BARU (+0 RIT)
        targetTruck.nopol = newNopol;
        targetTruck.sopir = newSopir;

        renderTable();
        calculateStatistics();

        // Mode Edit Periode: perubahan ditahan di frontend sampai tombol Simpan
        // (tidak ada pengiriman ke database di sini, agar bisa dibatalkan).

        updateAnalyticsView();
        showToast(`DATA ARMADA DIPERBARUI MENJADI ${newNopol} - ${newSopir} (BELUM DISIMPAN - TEKAN SIMPAN)`);
    }

    closeEditArmadaModal();
}

// =========================================================================
// 3. FITUR HAPUS ARMADA (TERHUBUNG KE DATABASE MYSQL)
// =========================================================================

/**
 * Hapus truk dari periode saat ini, langsung simpan ke DB saat mode input.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @returns {Promise<void>}
 */
async function deleteTruck(catIdx, truckIdx) {
    if (!currentPeriodData || !currentPeriodData.categories[catIdx]) return;
    
    const truck = currentPeriodData.categories[catIdx].trucks[truckIdx];
    if (truck && confirm(`Apakah Anda yakin ingin menghapus armada ${truck.nopol} - ${truck.sopir} dari periode ini?`)) {
        currentPeriodData.categories[catIdx].trucks.splice(truckIdx, 1);

        renderTable();
        calculateStatistics();
        updateAnalyticsView();

        // Mode Input Harian: simpan langsung ke database (perilaku autosave).
        // Mode Edit Periode: perubahan ditahan di frontend sampai tombol Simpan,
        // sehingga dapat dibatalkan tanpa memengaruhi database.
        const isDailyInput = activeEditingPeriodId === null;
        if (isDailyInput) {
            cancelPeriodSync();
            const res = await enqueuePeriodWrite(() => ApiService.savePeriodeData(currentPeriodData));
            if (res && res.success && res.period_id) {
                currentPeriodData.db_id = res.period_id;
                currentPeriodData.id = 'period_' + res.period_id;
            }
        }

        showToast(isDailyInput
            ? 'ARMADA BERHASIL DIHAPUS DAN TERSIMPAN DI DATABASE.'
            : 'ARMADA DIHAPUS DARI FORM. TEKAN SIMPAN PERIODE UNTUK MENYIMPAN PERUBAHAN.');
    }
}