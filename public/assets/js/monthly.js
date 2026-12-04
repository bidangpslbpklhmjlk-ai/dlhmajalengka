/**
 * TABEL AKUMULASI BULANAN - Sinkron penuh dengan database.
 * Merender matriks akumulasi ritase/tonase bulanan.
 */

/** @type {'rit'|'ton'} Mode tampilan tabel bulanan saat ini. */
let currentMonthlyMode = 'rit';

/**
 * Ganti mode sub-tab akumulasi bulanan lalu render ulang tabel.
 * @param {'rit'|'ton'} mode - Mode tampilan.
 */
function switchMonthlySubTab(mode) {
    currentMonthlyMode = mode;

    const btnRit = document.getElementById('sub-btn-monthly-rit');
    const btnTon = document.getElementById('sub-btn-monthly-ton');
    const titleEl = document.getElementById('monthly-view-title');

    if (mode === 'rit') {
        if (btnRit) btnRit.className = "w-full px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center space-x-2 bg-blue-600 text-white border border-blue-600 cursor-pointer";
        if (btnTon) btnTon.className = "w-full px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center space-x-2 bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 cursor-pointer";
        if (titleEl) titleEl.innerHTML = `<i data-lucide="truck" class="w-4 h-4 text-blue-600"></i><span>Akumulasi Ritasi Sampah (RIT)</span>`;
    } else {
        if (btnRit) btnRit.className = "w-full px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center space-x-2 bg-white text-slate-600 border border-slate-200 hover:bg-slate-100 cursor-pointer";
        if (btnTon) btnTon.className = "w-full px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-sm flex items-center justify-center space-x-2 bg-blue-600 text-white border border-blue-600 cursor-pointer";
        if (titleEl) titleEl.innerHTML = `<i data-lucide="scale" class="w-4 h-4 text-blue-600"></i><span>Akumulasi Tonase Sampah (TON)</span>`;
    }

    renderMonthlyTable();
    if (window.lucide) lucide.createIcons();
}

/**
 * Render tabel akumulasi bulanan untuk tahun yang dipilih.
 */
function renderMonthlyTable() {
    const container = document.getElementById('monthly-table-container');
    const yearSelect = document.getElementById('monthly-filter-year');
    const yearBadge = document.getElementById('monthly-year-badge');
    if (!container) return;

    const selectedYear = yearSelect ? parseInt(yearSelect.value) : new Date().getFullYear();
    if (yearBadge) yearBadge.innerText = `TAHUN ${selectedYear}`;

    let pList = savedPeriodsList || [];

    // Saring sumber data berdasarkan tahun terpilih SEBELUM menyusun master armada.
    // Kriteria pencatatan aktual sama dengan export: rit > 0 atau sumber sampah hadir.
    const yearlyPeriods = pList.filter(p => getPeriodYear(p) === selectedYear);
    const hasRitasiInPeriod = (period, mt) => (period.categories || []).some(cat =>
        cat.name === mt.category &&
        (cat.trucks || []).some(t =>
            t.nopol === mt.nopol &&
            t.sopir === mt.sopir &&
            ((parseInt(t.rit || 0) || 0) > 0 ||
             (t.sources || []).some(s => s && String(s).trim() !== ''))
        )
    );

    const masterTrucks = getDynamicMasterTrucks(yearlyPeriods)
        .filter(mt => yearlyPeriods.some(p => hasRitasiInPeriod(p, mt)));

    const monthlyMatrix = masterTrucks.map(mt => ({
        ...mt,
        monthsRit: new Array(12).fill(0),
        monthsTonase: new Array(12).fill(0),
        totalYearRit: 0,
        totalYearTonase: 0
    }));

    pList.forEach(period => {
        if (getPeriodYear(period) !== selectedYear) return;

        // Indeks bulan dari judul periode; cadangan: tanggal simpan.
        // Jika keduanya tidak ada, periode dilewati (tidak dipetakan ke bulan apa pun).
        const titleHasMonth = MONTHS_FULL.some(m => (period.title || '').toUpperCase().includes(m));
        const mIndex = (titleHasMonth || period.savedAt) ? getPeriodMonthIndex(period) : -1;

        if (mIndex >= 0 && mIndex < 12 && period.categories) {
            period.categories.forEach(cat => {
                const tonFactor = getTonaseFactor(cat.name);

                cat.trucks?.forEach(truck => {
                    const { rit: r, ton } = computeTruckTotals(truck, tonFactor);
                    const uniqueKey = `${cat.name}|${truck.nopol}|${truck.sopir}`;

                    const target = monthlyMatrix.find(m => m.key === uniqueKey);
                    if (target) {
                        target.monthsRit[mIndex] += r;
                        target.monthsTonase[mIndex] += ton;
                        target.totalYearRit += r;
                        target.totalYearTonase += ton;
                    }
                });
            });
        }
    });

    // Armada sudah disaring dari sumber data; tidak ada baris 0/0 yang disembunyikan CSS.
    const activeMonthlyMatrix = monthlyMatrix;
    activeMonthlyMatrix.sort((a, b) => {
        const prioA = getCategoryPriority(a.category);
        const prioB = getCategoryPriority(b.category);
        if (prioA !== prioB) return prioA - prioB;
        return a.nopol.localeCompare(b.nopol);
    });

    if (activeMonthlyMatrix.length === 0) {
        container.innerHTML = `
            <div class="text-center py-10 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                <i data-lucide="truck" class="w-10 h-10 text-slate-300 mx-auto mb-2"></i>
                <h4 class="font-bold text-slate-600 text-sm">Tidak Ada Data Armada Beroperasi</h4>
                <p class="text-xs text-slate-400 mt-1">Tidak ditemukan transaksi pengangkutan sampah untuk Armada pada Tahun ${selectedYear}.</p>
            </div>
        `;
        if (window.lucide) lucide.createIcons();
        return;
    }

    const isRitMode = (currentMonthlyMode === 'rit');
    const unitLabel = isRitMode ? 'RIT' : 'TON';

    let html = `
        <div class="w-max min-w-full bg-white rounded-2xl border border-slate-300 overflow-clip shadow-sm">
            <table class="w-full min-w-max text-center border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold uppercase tracking-wider border-b border-slate-300">
                        <th class="py-3 px-2 border-r border-slate-700 w-10">NO</th>
                        <th class="py-3 px-3 border-r border-slate-700 text-left min-w-[150px]">ARMADA & SOPIR</th>
                        <th class="py-3 px-2 border-r border-slate-700 min-w-[90px]">KATEGORI</th>
    `;

    MONTHS_FULL.forEach(m => {
        html += `<th class="py-3 px-2 border-r border-slate-700 bg-slate-800 text-blue-400 font-extrabold text-[11px]">${m.substring(0, 3)}</th>`;
    });

    html += `
                        <th class="py-3 px-3 bg-blue-600 text-white font-black">TOTAL</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
    `;

    const grandMonthlyTotals = new Array(12).fill(0);
    let grandYearTotal = 0;

    activeMonthlyMatrix.forEach((row, idx) => {
        html += `<tr class="hover:bg-slate-50 transition-colors">
            <td class="py-2.5 px-2 border-r border-slate-200 font-mono text-slate-400">${idx + 1}</td>
            <td class="py-2.5 px-3 border-r border-slate-200 text-left font-bold text-slate-800">
                <div>${escapeHtml(row.nopol)}</div>
                <div class="text-[10px] text-slate-500 uppercase font-medium">${escapeHtml(row.sopir)}</div>
            </td>
            <td class="py-2.5 px-2 border-r border-slate-200 font-semibold text-slate-600">${escapeHtml(row.category)}</td>
        `;

        const targetArray = isRitMode ? row.monthsRit : row.monthsTonase;
        const rowYearTotal = isRitMode ? row.totalYearRit : row.totalYearTonase;

        targetArray.forEach((val, mIdx) => {
            grandMonthlyTotals[mIdx] += val;
            const displayVal = isRitMode ? val : (val > 0 ? val.toFixed(1) : 0);
            html += `<td class="py-2.5 px-2 border-r border-slate-200 font-bold ${val > 0 ? 'text-blue-600 bg-blue-50/40' : 'text-slate-300'}">${displayVal}</td>`;
        });

        grandYearTotal += rowYearTotal;
        const displayRowTotal = isRitMode ? `${rowYearTotal} RIT` : `${rowYearTotal.toFixed(1)} TON`;

        html += `<td class="py-2.5 px-3 font-black text-slate-900 bg-slate-100">${displayRowTotal}</td></tr>`;
    });

    html += `
                </tbody>
                <tfoot>
                    <tr class="bg-slate-900 text-white font-bold text-xs uppercase border-t-2 border-slate-900">
                        <td colspan="3" class="py-3 px-3 text-right tracking-wider">TOTAL PER BULAN (${unitLabel}):</td>
    `;

    grandMonthlyTotals.forEach(mTot => {
        const displayMTot = isRitMode ? `${mTot} RIT` : `${mTot.toFixed(1)} TON`;
        html += `<td class="py-3 px-2 text-center text-blue-400 font-extrabold border-r border-slate-800">${displayMTot}</td>`;
    });

    const displayGrandTotal = isRitMode ? `${grandYearTotal} RIT` : `${grandYearTotal.toFixed(1)} TON`;

    html += `
                        <td class="py-3 px-3 text-center text-sm font-black text-blue-300 bg-slate-950">${displayGrandTotal}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    `;

    container.innerHTML = html;
}