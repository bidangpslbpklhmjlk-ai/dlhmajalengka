/**
 * Render tabel dinamis & penanganan input (assets/js/table.js) - terintegrasi penuh dengan DB.
 * Merender tabel input harian dan menangani edit baris/sumber/rit/tonase.
 */

/** @type {ReturnType<typeof setTimeout>|null} Debounce timer for daily autosync. */
let syncDbDebounceTimer = null;

/** @type {Promise<unknown>} Antrean penulisan periode agar tidak saling menimpa. */
let periodWriteQueue = Promise.resolve();

/**
 * Batalkan autosave debounce yang masih tertunda.
 * Dipakai sebelum penulisan eksplisit supaya payload lama tidak menghapus
 * kedatangan yang baru disimpan.
 * @returns {void}
 */
function cancelPeriodSync() {
    if (syncDbDebounceTimer) clearTimeout(syncDbDebounceTimer);
    syncDbDebounceTimer = null;
}

/**
 * Jalankan penulisan periode satu per satu sesuai urutan pemanggilan.
 * Kegagalan satu penulisan diteruskan ke pemanggilnya, tetapi tidak memutus
 * antrean untuk penulisan berikutnya.
 * @template T
 * @param {() => Promise<T>} fn - Penulisan yang akan dijalankan.
 * @returns {Promise<T>}
 */
function enqueuePeriodWrite(fn) {
    const result = periodWriteQueue.then(fn, fn);
    periodWriteQueue = result.catch(() => undefined);
    return result;
}

/**
 * Tunda sebentar (debounce) lalu sinkronkan data periode saat ini ke database (khusus mode input).
 * @returns {void}
 */
function triggerDatabaseSync() {
    if (activeEditingPeriodId !== null) return;

    if (syncDbDebounceTimer) clearTimeout(syncDbDebounceTimer);
    syncDbDebounceTimer = setTimeout(async () => {
        syncDbDebounceTimer = null;
        try {
            const res = await enqueuePeriodWrite(() => ApiService.savePeriodeData(currentPeriodData));
            if (res && res.success && res.period_id) {
                currentPeriodData.db_id = res.period_id;
                currentPeriodData.id = 'period_' + res.period_id;

                if (activeEditingPeriodId) {
                    const idx = savedPeriodsList.findIndex(p => p.id === activeEditingPeriodId || p.db_id == activeEditingPeriodId);
                    if (idx !== -1) {
                        savedPeriodsList[idx] = JSON.parse(JSON.stringify(currentPeriodData));
                    }
                }
            } else if (res && !res.success) {
                console.error("Gagal sinkronisasi MySQL DB:", res.message);
                showToast("GAGAL SIMPAN KE DB: " + (res.message || "Koneksi Terputus"));
            }
        } catch (err) {
            console.error("Gagal sinkronisasi MySQL DB:", err);
            showToast("GAGAL SIMPAN KE DB: Koneksi Terputus");
        }
    }, 400);
}

/**
 * Render tabel utama input/edit periode beserta kontrolnya.
 */
function renderTable() {
    const tbody = document.getElementById('table-body');
    if (!tbody) return;
    tbody.innerHTML = '';

    // Tentukan apakah tabel sedang dalam mode edit periode lama atau input harian.
    const isEditMode = (activeEditingPeriodId !== null);

    // Perbarui indikator mode agar user tahu sedang mengedit periode atau input hari ini.
    const indicator = document.getElementById('editing-indicator');
    if (indicator) {
        if (isEditMode) {
            indicator.innerHTML = `
                <div class="flex items-center space-x-2">
                    <span class="text-xs text-amber-700 font-bold bg-amber-100 px-2.5 py-1 rounded-lg border border-amber-300 flex items-center space-x-1">
                        <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                        <span>Mode Edit Periode</span>
                    </span>
                    <button onclick="exitEditModeAndRestoreToday()" class="text-xs font-bold text-slate-600 hover:text-red-600 underline cursor-pointer">
                        Batal
                    </button>
                </div>
            `;
        } else {
            indicator.innerHTML = `<span class="text-xs text-blue-600 font-bold bg-blue-50 px-2 py-0.5 rounded border border-blue-200">Penginputan Aktif Hari Ini</span>`;
        }
    }

    // Atur field judul periode: bisa diedit saat mode edit, terkunci saat input hari ini.
    const periodeInput = document.getElementById('periode-input');
    if (periodeInput) {
        if (isEditMode) {
            periodeInput.removeAttribute('disabled');
            periodeInput.classList.remove('bg-slate-100', 'cursor-not-allowed', 'opacity-70');
            periodeInput.classList.add('bg-slate-50');
            periodeInput.value = (currentPeriodData.title || '').toUpperCase();
        } else {
            const todayStr = getTodayFormattedDate();
            if (!periodeInput.value || periodeInput.value.trim() === '') {
                periodeInput.value = todayStr;
                currentPeriodData.title = todayStr;
            }
            periodeInput.setAttribute('disabled', 'disabled');
            periodeInput.classList.add('bg-slate-100', 'cursor-not-allowed', 'opacity-70');
            periodeInput.classList.remove('bg-slate-50');
        }
    }

    // Siapkan tombol catat kedatangan; hanya tampil pada mode input harian.
    let addArrivalBtnContainer = document.getElementById('btn-catat-kedatangan-container');
    if (!addArrivalBtnContainer && periodeInput && periodeInput.parentNode) {
        addArrivalBtnContainer = document.createElement('div');
        addArrivalBtnContainer.id = 'btn-catat-kedatangan-container';
        addArrivalBtnContainer.className = 'mt-3 pt-3 border-t border-slate-200/80';
        periodeInput.parentNode.appendChild(addArrivalBtnContainer);
    }

    if (addArrivalBtnContainer) {
        if (isEditMode) {
            addArrivalBtnContainer.innerHTML = '';
            addArrivalBtnContainer.classList.add('hidden');
        } else {
            addArrivalBtnContainer.classList.remove('hidden');
            addArrivalBtnContainer.innerHTML = `
                <button type="button" onclick="toggleModalAddArmada(true)" class="w-full px-4 py-2.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 active:scale-95 rounded-xl shadow-md transition-all flex items-center justify-center space-x-2 cursor-pointer">
                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                    <span>CATAT KEDATANGAN ARMADA (+1 RIT)</span>
                </button>
            `;
        }
    }

    const btnSaveContainer = document.querySelectorAll('.action-save-period-btn');
    const btnResetContainer = document.querySelectorAll('.action-reset-period-btn');

    btnSaveContainer.forEach(btn => {
        btn.classList.remove('hidden');
        const textSpan = btn.querySelector('span');
        if (textSpan) {
            textSpan.textContent = isEditMode ? "Simpan Perubahan Periode" : "SIMPAN PERIODE HARI INI";
        }
    });

    btnResetContainer.forEach(btn => {
        if (isEditMode) btn.classList.remove('hidden');
        else btn.classList.add('hidden');
    });

    let activeTruckCountOverall = 0;

    const sortedCategories = [...currentPeriodData.categories].sort((a, b) => {
        return getCategoryPriority(a.name) - getCategoryPriority(b.name);
    });

    sortedCategories.forEach((cat) => {
        const catIndex = currentPeriodData.categories.findIndex(c => c.name === cat.name);
        const tonFactor = getTonaseFactor(cat.name);

        const activeTrucks = cat.trucks.filter(truck => {
            const hasRit = parseInt(truck.rit || 0) > 0;
            const hasSources = truck.sources && truck.sources.some(s => s && s.trim() !== "");
            return hasRit || hasSources;
        });

        // Kategori dengan armada ber-identitas (nopol terisi) tetap dirender
        // meski seluruh isianya kosong, agar hasil "Kosongkan Data" tidak
        // terlihat seperti armada terhapus.
        const hasIdentifiedTrucks = cat.trucks.some(t => (t.nopol || '').trim() !== '');
        if (activeTrucks.length === 0 && !hasIdentifiedTrucks) return;
        activeTruckCountOverall += activeTrucks.length;

        const catHeaderTr = document.createElement('tr');
        catHeaderTr.className = 'bg-slate-200/80 font-bold text-slate-800 text-xs tracking-wider uppercase border-y border-slate-300';
        catHeaderTr.innerHTML = `
            <td colspan="5" class="py-2.5 px-4 bg-slate-200">
                <div class="flex items-center space-x-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                    <span>${escapeHtml(cat.name)}</span>
                    <span class="text-slate-500 font-normal">(${activeTrucks.length} Armada Tiba - Standard: ${tonFactor} TON/RIT)</span>
                </div>
            </td>
        `;
        tbody.appendChild(catHeaderTr);

        cat.trucks.forEach((truck, truckIndex) => {
            const hasRit = parseInt(truck.rit || 0) > 0;
            const hasSourcesArray = Array.isArray(truck.sources) && truck.sources.length > 0;
            const hasFilledSources = truck.sources && truck.sources.some(s => s && s.trim() !== "");
            const hasIdentity = (truck.nopol || '').trim() !== '';

            // Baris armada ber-identitas tetap dirender meski isian kosong
            if (!hasRit && !hasFilledSources && !hasSourcesArray && !hasIdentity) return;

            if (truck.tonase === undefined || truck.tonase === null) {
                truck.tonase = (parseInt(truck.rit || 0) * tonFactor);
            }

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50/80 transition-colors border-b border-slate-200';
            tr.dataset.nopol = (truck.nopol || '').toLowerCase();
            tr.dataset.sopir = (truck.sopir || '').toLowerCase();

            const tdArmada = document.createElement('td');
            tdArmada.className = 'py-3 px-4 font-medium text-slate-800 align-top border-r border-slate-200 bg-slate-50/30';
            tdArmada.innerHTML = `
                <div class="flex flex-col justify-between h-full">
                    <div>
                        <div class="font-bold text-slate-900 tracking-wide">${escapeHtml(truck.nopol)}</div>
                        <div class="text-xs text-slate-600 font-semibold uppercase mt-0.5">${escapeHtml(truck.sopir)}</div>
                    </div>
                    <div class="mt-2 pt-2 border-t border-slate-100 flex items-center space-x-1">
                        ${isEditMode ? `
                        <button type="button" onclick="openEditArmada(${catIndex}, ${truckIndex})" aria-label="Edit armada dan sopir" class="text-blue-600 hover:text-blue-700 text-xs p-1 rounded transition-colors cursor-pointer" title="Edit Armada & Sopir">
                            <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                        </button>
                        ` : ''}
                        <button type="button" onclick="deleteTruck(${catIndex}, ${truckIndex})" aria-label="Hapus armada" class="text-red-600 hover:text-red-700 text-xs p-1 rounded transition-colors cursor-pointer" title="Hapus Armada">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                </div>
            `;

            const tdSources = document.createElement('td');
            tdSources.className = 'py-2 px-3 align-top border-r border-slate-200';
            
            let sourcesHtml = `<div class="space-y-1.5" id="sources-container-${truck.id || truckIndex}">`;
            (truck.sources || []).forEach((src, srcIndex) => {
                sourcesHtml += `
                    <div class="flex items-center space-x-1.5">
                        <span class="text-[10px] text-slate-400 font-mono w-4 text-right">${srcIndex + 1}.</span>
                        <input type="text" 
                            id="source-input-${catIndex}-${truckIndex}-${srcIndex}"
                            aria-label="Sumber sampah baris ${srcIndex + 1} untuk ${escapeHtml(truck.nopol || 'armada')}"
                            value="${escapeHtml(src)}" 
                            placeholder="INPUT SUMBER SAMPAH" 
                            oninput="handleSourceInput(this, ${catIndex}, ${truckIndex}, ${srcIndex})"
                            onkeydown="handleSourceKeyDown(event, ${catIndex}, ${truckIndex}, ${srcIndex})"
                            class="w-full px-2.5 py-1 text-xs uppercase bg-white border border-slate-200 rounded-lg focus:ring-1 focus:ring-blue-500 focus:border-blue-500 focus:outline-none transition-all">
                        <button type="button" onclick="removeSourceRow(${catIndex}, ${truckIndex}, ${srcIndex})" aria-label="Hapus baris sumber sampah ${srcIndex + 1}" class="text-slate-500 hover:text-red-500 p-1 cursor-pointer transition-colors" title="Hapus Baris Ini">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                `;
            });
            sourcesHtml += `</div>`;

            // Tombol Tambah Baris Sumber hanya tersedia pada Mode Edit Periode
            sourcesHtml += isEditMode ? `
                <button type="button" onclick="addSourceRow(${catIndex}, ${truckIndex})" class="mt-2 text-[11px] font-semibold text-blue-500 hover:text-blue-700 hover:bg-blue-50 px-2 py-1 rounded-md transition-all flex items-center space-x-1 cursor-pointer">
                    <i data-lucide="plus-circle" class="w-3 h-3"></i>
                    <span>TAMBAH BARIS SUMBER</span>
                </button>
            ` : '';

            tdSources.innerHTML = sourcesHtml;

            const tdRit = document.createElement('td');
            tdRit.className = 'py-3 px-4 align-top text-center border-r border-slate-200 bg-blue-50/20';
            tdRit.innerHTML = `
                <div class="flex flex-col items-center justify-center">
                    <input type="number" 
                        id="rit-input-${catIndex}-${truckIndex}"
                        aria-label="Jumlah ritasi ${escapeHtml(truck.nopol || 'armada')}"
                        min="0" 
                        step="1" 
                        value="${truck.rit || 0}" 
                        onchange="updateRitManual(${catIndex}, ${truckIndex}, this.value)"
                        class="w-20 text-center px-2 py-1.5 font-bold text-slate-900 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none transition-all shadow-sm">
                    <span class="text-[10px] text-slate-400 uppercase font-semibold mt-1">RIT</span>
                </div>
            `;

            const tdTonase = document.createElement('td');
            tdTonase.className = 'py-3 px-4 align-top text-center border-r border-slate-200 bg-emerald-50/20';
            tdTonase.innerHTML = `
                <div class="flex flex-col items-center justify-center">
                    <input type="number" 
                        id="tonase-input-${catIndex}-${truckIndex}"
                        aria-label="Tonase sampah ${escapeHtml(truck.nopol || 'armada')} dalam ton"
                        min="0" 
                        step="0.1" 
                        value="${truck.tonase !== undefined ? truck.tonase : (truck.rit * tonFactor)}" 
                        onchange="updateTonaseManual(${catIndex}, ${truckIndex}, this.value)"
                        class="w-24 text-center px-2 py-1.5 font-bold text-emerald-700 bg-white border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-none transition-all shadow-sm">
                    <span class="text-[10px] text-emerald-600 uppercase font-semibold mt-1">TON</span>
                </div>
            `;

            const tdAction = document.createElement('td');
            tdAction.className = 'py-3 px-2 text-center align-middle';
            // Tombol Kosongkan Data hanya tersedia pada Mode Edit Periode
            tdAction.innerHTML = isEditMode ? `
                <button type="button" onclick="clearTruckInputs(${catIndex}, ${truckIndex})" aria-label="Kosongkan data armada ini" class="text-slate-600 hover:text-red-600 hover:bg-red-50 p-1.5 rounded-lg text-xs font-medium transition-all cursor-pointer" title="Kosongkan data armada ini">
                    <i data-lucide="eraser" class="w-4 h-4"></i>
                </button>
            ` : '';

            tr.append(tdArmada, tdSources, tdRit, tdTonase, tdAction);
            tbody.appendChild(tr);
        });
    });

    if (activeTruckCountOverall === 0) {
        const emptyTr = document.createElement('tr');
        emptyTr.innerHTML = `
            <td colspan="5" class="py-12 text-center bg-slate-50">
                <div class="max-w-sm mx-auto flex flex-col items-center">
                    <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center mb-3">
                        <i data-lucide="truck" class="w-6 h-6"></i>
                    </div>
                    <h4 class="font-bold text-slate-700 text-sm">Belum Ada Kedatangan Armada Hari Ini</h4>
                    <p class="text-xs text-slate-400 mt-1 mb-4">Silakan klik tombol di bawah ini atau tombol di Dashboard untuk mencatat kedatangan mobil sampah TPA.</p>
                    <button onclick="toggleModalAddArmada(true)" class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-500 rounded-xl shadow-md transition-all flex items-center space-x-1.5 cursor-pointer">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>CATAT KEDATANGAN ARMADA</span>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(emptyTr);
    }

    renderFooterTotal();
    calculateStatistics();
    if (window.lucide) lucide.createIcons();
}

/**
 * Tangani navigasi keyboard/perilaku pembuatan baris input sumber.
 * @param {KeyboardEvent} event - Event keyboard.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @param {number} srcIdx - Indeks sumber.
 */
function handleSourceKeyDown(event, catIdx, truckIdx, srcIdx) {
    if (event.key === 'Enter') {
        event.preventDefault();
        const nextSrcIdx = srcIdx + 1;
        const nextInputSameTruck = document.getElementById(`source-input-${catIdx}-${truckIdx}-${nextSrcIdx}`);

        if (nextInputSameTruck) {
            nextInputSameTruck.focus();
            nextInputSameTruck.select();
            return;
        }

        if (event.target.value.trim() !== '') {
            addSourceRow(catIdx, truckIdx);
            setTimeout(() => {
                const newCreatedInput = document.getElementById(`source-input-${catIdx}-${truckIdx}-${nextSrcIdx}`);
                if (newCreatedInput) {
                    newCreatedInput.focus();
                    newCreatedInput.select();
                }
            }, 50);
        }
    }
}

/** Render baris total di footer tabel. */
function renderFooterTotal() {
    const tfoot = document.getElementById('table-foot');
    if (!tfoot) return;

    const totals = calculatePeriodTotals(currentPeriodData.categories);

    tfoot.innerHTML = `
        <tr>
            <td colspan="2" class="py-3 px-4 text-right uppercase tracking-wider font-bold">TOTAL SAMPAH HARIAN:</td>
            <td class="py-3 px-4 text-center text-lg font-black text-blue-400 border-x border-slate-800">${totals.totalRit} RIT</td>
            <td class="py-3 px-4 text-center text-lg font-black text-emerald-400 border-r border-slate-800">${totals.totalTonase.toFixed(1)} TON</td>
            <td></td>
        </tr>
    `;
}

/** Hitung ulang dan render statistik ringkasan periode saat ini. */
function calculateStatistics() {
    const catBreakdown = {};
    let totalRit = 0;
    let totalTonase = 0;
    let activeTrucksCount = 0;

    if (currentPeriodData && currentPeriodData.categories) {
        currentPeriodData.categories.forEach(cat => {
            const tonFactor = getTonaseFactor(cat.name);
            let catRitSum = 0;
            let catTonSum = 0;

            (cat.trucks || []).forEach(truck => {
                const { rit, ton } = computeTruckTotals(truck, tonFactor);

                totalRit += rit;
                totalTonase += ton;

                if (rit > 0 || (truck.sources && truck.sources.some(s => s && s.trim() !== ""))) {
                    activeTrucksCount++;
                    catRitSum += rit;
                    catTonSum += ton;
                }
            });

            catBreakdown[cat.name] = { rit: catRitSum, ton: catTonSum };
        });
    }

    const ritEl = document.getElementById('stat-total-rit');
    const tonaseEl = document.getElementById('stat-total-tonase');
    const activeEl = document.getElementById('stat-active-trucks');
    const breakdownEl = document.getElementById('stat-category-breakdown');

    if (ritEl) ritEl.innerHTML = `${totalRit} <span class="text-base font-normal text-blue-100">RIT</span>`;
    if (tonaseEl) tonaseEl.innerHTML = `${totalTonase.toFixed(1)} <span class="text-base font-black text-blue-700">TON</span>`;
    if (activeEl) activeEl.innerText = `${activeTrucksCount} Armada`;

    if (breakdownEl) {
        let bHtml = '';
        Object.keys(catBreakdown).forEach(cName => {
            bHtml += `
                <div class="flex justify-between items-center text-[11px] py-0.5 border-b border-slate-100 last:border-0">
                    <span class="font-semibold text-slate-600">${escapeHtml(cName)}:</span>
                    <span class="font-bold text-blue-600">${catBreakdown[cName].rit} RIT (${catBreakdown[cName].ton.toFixed(1)} TON)</span>
                </div>
            `;
        });
        breakdownEl.innerHTML = bHtml;
    }
}

/**
 * Perbarui judul periode saat ini dari elemen input atau nilai string.
 * @param {HTMLInputElement|string} inputEl - Input element or title string.
 */
function updatePeriodeTitle(inputEl) {
    if (typeof inputEl === 'string') {
        currentPeriodData.title = inputEl.toUpperCase();
        return;
    }
    const start = inputEl.selectionStart;
    const end = inputEl.selectionEnd;
    const upperVal = inputEl.value.toUpperCase();
    inputEl.value = upperVal;
    inputEl.setSelectionRange(start, end);
    currentPeriodData.title = upperVal;
    
    triggerDatabaseSync();
}

/**
 * Normalisasi input sumber ke huruf kapital lalu simpan ke state.
 * @param {HTMLInputElement} inputEl - Elemen input sumber.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @param {number} srcIdx - Indeks sumber.
 */
function handleSourceInput(inputEl, catIdx, truckIdx, srcIdx) {
    const start = inputEl.selectionStart;
    const end = inputEl.selectionEnd;
    const upperVal = inputEl.value.toUpperCase();
    inputEl.value = upperVal;
    inputEl.setSelectionRange(start, end);
    updateSource(catIdx, truckIdx, srcIdx, upperVal);
}

/**
 * Perbarui nilai sumber lalu hitung ulang rit/tonase truk.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @param {number} srcIdx - Indeks sumber.
 * @param {string} val - Nilai sumber.
 */
function updateSource(catIdx, truckIdx, srcIdx, val) {
    const cat = currentPeriodData.categories[catIdx];
    const truck = cat.trucks[truckIdx];
    const tonFactor = getTonaseFactor(cat.name);

    truck.sources[srcIdx] = val;

    const filledSourcesCount = truck.sources.filter(s => s && s.trim() !== "").length;
    truck.rit = filledSourcesCount;
    truck.tonase = filledSourcesCount * tonFactor;

    const ritInput = document.getElementById(`rit-input-${catIdx}-${truckIdx}`);
    if (ritInput) ritInput.value = truck.rit;

    const tonaseInput = document.getElementById(`tonase-input-${catIdx}-${truckIdx}`);
    if (tonaseInput) tonaseInput.value = truck.tonase;

    triggerDatabaseSync();

    renderFooterTotal();
    calculateStatistics();
}

/**
 * Perbarui nilai rit secara manual dan tonase turunannya.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @param {string|number} val - Rit value.
 */
function updateRitManual(catIdx, truckIdx, val) {
    const num = parseInt(val) || 0;
    const cat = currentPeriodData.categories[catIdx];
    const truck = cat.trucks[truckIdx];
    const tonFactor = getTonaseFactor(cat.name);

    truck.rit = num >= 0 ? num : 0;
    truck.tonase = truck.rit * tonFactor;

    const tonaseInput = document.getElementById(`tonase-input-${catIdx}-${truckIdx}`);
    if (tonaseInput) tonaseInput.value = truck.tonase;

    triggerDatabaseSync();

    renderFooterTotal();
    calculateStatistics();
}

/**
 * Perbarui nilai tonase secara manual.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @param {string|number} val - Tonnage value.
 */
function updateTonaseManual(catIdx, truckIdx, val) {
    const num = parseFloat(val) || 0;
    const truck = currentPeriodData.categories[catIdx].trucks[truckIdx];
    truck.tonase = num >= 0 ? num : 0;

    triggerDatabaseSync();

    renderFooterTotal();
    calculateStatistics();
}

/**
 * Tambah baris sumber kosong untuk truk saat mode edit.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 */
function addSourceRow(catIdx, truckIdx) {
    // Hanya dapat dijalankan melalui Mode Edit Periode
    if (activeEditingPeriodId === null) return;

    if (!currentPeriodData.categories[catIdx].trucks[truckIdx].sources) {
        currentPeriodData.categories[catIdx].trucks[truckIdx].sources = [];
    }
    currentPeriodData.categories[catIdx].trucks[truckIdx].sources.push("");
    
    renderTable();
    triggerDatabaseSync();
}

/**
 * Hapus atau kosongkan baris sumber lalu hitung ulang total.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 * @param {number} srcIdx - Indeks sumber.
 */
function removeSourceRow(catIdx, truckIdx, srcIdx) {
    if (!currentPeriodData || !currentPeriodData.categories[catIdx]) return;
    
    const cat = currentPeriodData.categories[catIdx];
    const truck = cat.trucks[truckIdx];
    if (!truck || !truck.sources) return;

    const tonFactor = getTonaseFactor(cat.name);

    if (truck.sources.length > 1) {
        truck.sources.splice(srcIdx, 1);
    } else {
        truck.sources[0] = "";
    }

    truck.rit = truck.sources.filter(s => s && s.trim() !== "").length;
    truck.tonase = truck.rit * tonFactor;

    renderTable();
    triggerDatabaseSync();
}

/**
 * Kosongkan data input truk tapi pertahankan identitasnya saat mode edit.
 * @param {number} catIdx - Indeks kategori.
 * @param {number} truckIdx - Indeks truk.
 */
function clearTruckInputs(catIdx, truckIdx) {
    // Hanya dapat dijalankan melalui Mode Edit Periode
    if (activeEditingPeriodId === null) return;

    if (!currentPeriodData || !currentPeriodData.categories[catIdx]) return;

    const truck = currentPeriodData.categories[catIdx].trucks[truckIdx];
    if (!truck) return;

    // Konfirmasi sebelum mengosongkan (mekanisme sama dengan Hapus Armada)
    if (!confirm(`Kosongkan seluruh isian data armada ${truck.nopol} - ${truck.sopir}? Identitas armada tetap dipertahankan.`)) {
        return;
    }

    // Hanya mengosongkan isian baris sumber sampah armada ini;
    // identitas (nopol & sopir) dan struktur baris tetap dipertahankan,
    // data armada lain tidak tersentuh.
    truck.sources = [""];
    truck.rit = 0;
    truck.tonase = 0;

    renderTable();
    triggerDatabaseSync();

    showToast("ISIAN DATA ARMADA BERHASIL DIKOSONGKAN.");
}

/** Filter baris tabel berdasarkan input pencarian nopol/sopir. */
function filterTable() {
    const input = document.getElementById('search-input').value.toLowerCase();
    const rows = document.querySelectorAll('#table-body tr');

    rows.forEach(row => {
        const nopol = row.dataset.nopol;
        const sopir = row.dataset.sopir;

        if (!nopol && !sopir) {
            row.style.display = '';
        } else if (nopol.includes(input) || sopir.includes(input)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
