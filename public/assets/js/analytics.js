/**
 * Analitik & render chart (assets/js/analytics.js) - sinkron penuh dengan DB.
 * Menyusun analitik dashboard, render chart, dan tabel analitik terfilter.
 */

let driverBarChartInstance = null;
let categoryPieChartInstance = null;
let monthlyTonaseChartInstance = null;
let dailyTonaseChartInstance = null;

let currentAnalyticsSortState = 0;

// Driver yang aktif berdasarkan tahun dan bulan saat ini (untuk sinkronisasi filter)
let activeDriversForCurrentPeriod = [];

let chartLibraryLoadFailed = false;

/**
 * Buat atau perbarui instance Chart.js langsung di tempat.
 *
 * @param {Chart|null} chartInstance - Instance chart yang sudah ada.
 * @param {HTMLCanvasElement} canvasElement - Elemen canvas target.
 * @param {object} config - Konfigurasi Chart.js.
 * @returns {Chart|null} Instance chart.
 */
function applyChartUpdate(chartInstance, canvasElement, config) {
    if (typeof Chart === 'undefined') return chartInstance;

    if (chartInstance) {
        chartInstance.data = config.data;
        chartInstance.options = config.options;
        chartInstance.update();
        return chartInstance;
    }

    return new Chart(canvasElement, config);
}

/**
 * Tampilkan UI fallback saat Chart.js tidak bisa dimuat.
 */
function showChartLoadError() {
    chartLibraryLoadFailed = true;
    ['chart-driver-bar', 'chart-category-pie', 'chart-monthly-tonase-bar', 'chart-daily-tonase-bar'].forEach((id) => {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        const container = canvas.parentElement;
        if (!container || container.querySelector('[data-chart-load-error]')) return;

        canvas.style.display = 'none';
        const message = document.createElement('div');
        message.setAttribute('data-chart-load-error', '1');
        message.className = 'absolute inset-0 flex flex-col items-center justify-center text-center text-xs text-slate-500 gap-2 p-4';
        message.innerHTML = '<span>Grafik gagal dimuat.</span><button type="button" class="px-3 py-1.5 rounded-lg bg-blue-600 text-white font-semibold" data-retry-chart>Muat ulang grafik</button>';
        container.appendChild(message);

        const retryButton = message.querySelector('[data-retry-chart]');
        if (retryButton) {
            retryButton.addEventListener('click', async () => {
                retryButton.disabled = true;
                try {
                    if (typeof loadChartLibraryOnDemand === 'function') {
                        await loadChartLibraryOnDemand();
                    }
                    if (typeof Chart === 'undefined') throw new Error('Chart.js masih belum tersedia');

                    chartLibraryLoadFailed = false;
                    document.querySelectorAll('[data-chart-load-error]').forEach((element) => element.remove());
                    document.querySelectorAll('#chart-driver-bar, #chart-category-pie, #chart-monthly-tonase-bar, #chart-daily-tonase-bar').forEach((chartCanvas) => {
                        chartCanvas.style.display = '';
                    });
                    updateAnalyticsView();
                } catch (error) {
                    console.error('Gagal memuat ulang Chart.js:', error);
                    retryButton.disabled = false;
                }
            });
        }
    });
}

/**
 * Inisialisasi tampilan analitik dan refresh data analitik.
 */
function initAnalyticsView() {
    updateAnalyticsView();
}

/**
 * Ambil daftar sopir unik yang punya data pada filter tahun/bulan tertentu.
 *
 * @param {number} year - Tahun target.
 * @param {string} month - Nama bulan target atau string kosong.
 * @returns {Array<object>}
 */
function getDriversForYearMonth(year, month) {
    // Saring periode berdasarkan tahun dan (opsional) bulan yang dipilih user.
    const filteredPeriods = savedPeriodsList.filter(p => {
        const title = p.title ? p.title.toUpperCase() : '';
        // Lewati periode yang tidak cocok dengan filter tahun/bulan.
        if (!title.includes(String(year))) return false;
        if (month && !title.includes(month)) return false;
        return true;
    });

    const driversMap = new Map();

    if (!Array.isArray(filteredPeriods) || filteredPeriods.length === 0) {
        return [];
    }

    // Kumpulkan semua driver unik dari periode yang dipilih
    filteredPeriods.forEach(p => {
        p.categories?.forEach(cat => {
            cat.trucks?.forEach(t => {
                if (t.nopol && !driversMap.has(t.nopol.toUpperCase())) {
                    driversMap.set(t.nopol.toUpperCase(), {
                        nopol: t.nopol.toUpperCase(),
                        sopir: t.sopir ? t.sopir.toUpperCase() : '-',
                        category: cat.name,
                        key: t.nopol.toUpperCase()
                    });
                }
            });
        });
    });

    // Urutkan berdasarkan kategori priority dan nopol
    return Array.from(driversMap.values()).sort((a, b) => {
        const priorityA = getCategoryPriority(a.category);
        const priorityB = getCategoryPriority(b.category);
        
        if (priorityA !== priorityB) {
            return priorityA - priorityB; // ARM ROLL (1) > D TRUCK (2) > APV (3) > BECAK MOTOR (4) > LAINNYA (5)
        }
        return a.nopol.localeCompare(b.nopol);
    });
}

/**
 * Isi dropdown sopir analitik berdasarkan filter tahun/bulan aktif.
 */
function populateDriverDropdown() {
    const driverSelect = document.getElementById('analytics-filter-driver');
    if (!driverSelect) return;

    const currentVal = driverSelect.value;
    
    // Reset dropdown
    driverSelect.innerHTML = '<option value="">-- SEMUA MOBIL --</option>';

    // Filter armada berdasarkan tahun dan bulan saat ini dari data periode yang tersimpan
    const yearVal = parseInt(document.getElementById('analytics-filter-year')?.value || new Date().getFullYear());
    const monthVal = (document.getElementById('analytics-filter-month')?.value || '').toUpperCase().trim();

    activeDriversForCurrentPeriod = getDriversForYearMonth(yearVal, monthVal);

    // Isi dropdown Nopol dengan driver yang valid untuk periode saat ini
    const uniqueNopolList = [...new Set(activeDriversForCurrentPeriod.map(d => d.nopol))];

    // Urutkan dari kategori prioritas tinggi dulu (ARM ROLL > D TRUCK > APV > BECAK MOTOR > LAINNYA)
    uniqueNopolList.sort((a, b) => {
        let priorityA = getCategoryPriority('LAINNYA');
        let priorityB = getCategoryPriority('LAINNYA');

        if (a.includes('ARM ROLL')) priorityA = 1;
        else if (a.includes('D TRUCK') || a.includes('D.TRUCK')) priorityA = 2;
        else if (a.includes('APV')) priorityA = 3;
        else if (a.includes('BECAK MOTOR') || a.includes('CATOR')) priorityA = 4;
        else priorityA = 5;

        if (b.includes('ARM ROLL')) priorityB = 1;
        else if (b.includes('D TRUCK') || b.includes('D.TRUCK')) priorityB = 2;
        else if (b.includes('APV')) priorityB = 3;
        else if (b.includes('BECAK MOTOR') || b.includes('CATOR')) priorityB = 4;
        else priorityB = 5;

        return priorityA - priorityB;
    });

    uniqueNopolList.forEach(nopol => {
        const opt = document.createElement('option');
        opt.value = nopol;
        opt.textContent = nopol.toUpperCase();
        driverSelect.appendChild(opt);
    });

    // Kembalikan ke value yang dipilih sebelumnya (jika ada)
    if (currentVal !== '' && currentVal !== null) {
        const selectedIndex = uniqueNopolList.indexOf(currentVal);
        if (selectedIndex !== -1) {
            driverSelect.value = currentVal;
        } else {
            // Jika Nopol yang dipilih tidak ada di filter baru, reset ke default
            driverSelect.value = '';
        }
    } else {
        driverSelect.value = '';
    }
}

/** Reset filter analitik ke nilai default. */
function resetAnalyticsFilters() {
    const y = document.getElementById('analytics-filter-year');
    const m = document.getElementById('analytics-filter-month');
    const dr = document.getElementById('analytics-filter-driver');

    if (y) y.value = String(new Date().getFullYear());
    if (m) m.value = "";
    if (dr) dr.value = "";

    currentAnalyticsSortState = 0;
    updateAnalyticsView();
}

/** Ganti mode urut tabel analitik lalu refresh tampilan. */
function toggleAnalyticsTableSort() {
    currentAnalyticsSortState = (currentAnalyticsSortState + 1) % 4;
    updateAnalyticsView();
}

/**
 * Ambil nomor hari dari judul periode atau dateKey.
 * @param {object} period - Objek periode.
 * @returns {number|null}
 */
function extractDayFromPeriod(period) {
    const title = period.title || '';
    
    // Try to extract day from title like "PERIODE 5 JANUARI" or "TGL 10 MARET"
    const dayMatch = title.match(/\b([0-2]?\d|3[01])\b/i);
    if (dayMatch) {
        const d = parseInt(dayMatch[1], 10);
        if (d >= 1 && d <= 31) return d;
    }

    // Fallback: extract from dateKey
    if (period.dateKey) {
        const d = new Date(period.dateKey).getDate();
        if (d >= 1 && d <= 31) return d;
    }

    return null;
}

/**
 * Cek apakah periode punya data ritasi untuk sopir/nopol yang dipilih.
 *
 * @param {object} period - Objek periode.
 * @param {string} driverVal - Nilai filter nopol terpilih.
 * @returns {boolean}
 */
function periodHasDriverData(period, driverVal) {
    const target = (driverVal || '').toUpperCase().trim();
    if (!target) return true;

    return (period.categories || []).some(cat => {
        const tonFactor = getTonaseFactor(cat.name);
        return (cat.trucks || []).some(t => {
            const nopol = (t.nopol || '').toUpperCase().trim();
            if (nopol !== target) return false;
            const { rit, ton } = computeTruckTotals(t, tonFactor);
            return rit > 0 || ton > 0;
        });
    });
}

/**
 * Hitung ulang metrik analitik, chart, dan tabel berdasarkan filter aktif.
 */
function updateAnalyticsView() {
    let pList = savedPeriodsList || [];

    const yearVal = parseInt(document.getElementById('analytics-filter-year')?.value || new Date().getFullYear());
    let monthVal = (document.getElementById('analytics-filter-month')?.value || '').toUpperCase().trim();

    // Sinkronisasi dropdown Nopol dengan tahun & bulan aktif:
    // daftar opsi diisi ulang dari riwayat pencatatan periode terpilih,
    // pilihan Nopol lama dipertahankan bila masih tersedia pada periode baru,
    // otomatis direset ke default ("-- SEMUA MOBIL --") bila tidak tersedia.
    populateDriverDropdown();

    // driverVal dibaca SETELAH dropdown tersinkronisasi agar tidak ada
    // ketidaksesuaian antara nilai filter dan data yang ditampilkan.
    const driverVal = (document.getElementById('analytics-filter-driver')?.value || '').toUpperCase().trim();

    let filteredPeriods = pList.filter(period => {
        const title = (period.title || '').toUpperCase();
        if (getPeriodYear(period) !== yearVal) return false;
        if (monthVal && !title.includes(monthVal)) return false;

        return true;
    });

    // Rincian Periode Tersaring: saat Nopol dipilih, hanya periode yang benar-benar
    // memiliki pencatatan ritasi Nopol tersebut yang ditampilkan. Periode kosong
    // (tidak berisi data Nopol aktif) tidak ditampilkan, meskipun tersedia di kalender
    // atau hanya berisi data Nopol lain.
    const displayedPeriods = driverVal
        ? filteredPeriods.filter(period => periodHasDriverData(period, driverVal))
        : filteredPeriods;

    const dynamicMaster = getDynamicMasterTrucks(pList);

    const nopolMap = new Map();
    dynamicMaster.forEach(t => {
        const n = (t.nopol || '').toUpperCase().trim();
        if (n && !nopolMap.has(n)) {
            nopolMap.set(n, { nopol: n, rit: 0, tonase: 0 });
        }
    });

    const categoryRitMap = { "ARM ROLL": 0, "D TRUCK": 0, "APV": 0 };
    let totalFilteredRit = 0;
    let totalFilteredTonase = 0;

    const monthlyTonaseArray = new Array(12).fill(0);
    const dailyTonaseMap = {};
    for (let i = 1; i <= 31; i++) dailyTonaseMap[i] = 0;

    pList.forEach(period => {
        const title = (period.title || '').toUpperCase();

        if (getPeriodYear(period) !== yearVal) return;

        let mIndex = -1;
        MONTHS_FULL.forEach((mName, idx) => {
            if (title.includes(mName)) mIndex = idx;
        });

        const dayNum = extractDayFromPeriod(period);
        const isPeriodInFilter = filteredPeriods.some(p => p.id === period.id);

        if (period.categories) {
            period.categories.forEach(cat => {
                const tonFactor = getTonaseFactor(cat.name);

                cat.trucks?.forEach(t => {
                    const nopol = (t.nopol || '').toUpperCase().trim();
                    if (!nopol) return;

                    const { rit: r, ton } = computeTruckTotals(t, tonFactor);

                    if (mIndex !== -1 && (!driverVal || driverVal === nopol)) {
                        monthlyTonaseArray[mIndex] += ton;
                    }

                    if (monthVal && title.includes(monthVal) && dayNum && (!driverVal || driverVal === nopol)) {
                        dailyTonaseMap[dayNum] += ton;
                    }

                    if (isPeriodInFilter && (!driverVal || driverVal === nopol)) {
                        if (nopolMap.has(nopol)) {
                            const item = nopolMap.get(nopol);
                            item.rit += r;
                            item.tonase += ton;
                        } else {
                            nopolMap.set(nopol, { nopol: nopol, rit: r, tonase: ton });
                        }

                        if (categoryRitMap[cat.name] !== undefined) {
                            categoryRitMap[cat.name] += r;
                        } else {
                            categoryRitMap[cat.name] = r;
                        }

                        totalFilteredRit += r;
                        totalFilteredTonase += ton;
                    }
                });
            });
        }
    });

    const totalRitEl = document.getElementById('analytics-total-rit');
    const totalTonaseEl = document.getElementById('analytics-total-tonase');
    const periodCountEl = document.getElementById('analytics-period-count');
    const topDriverEl = document.getElementById('analytics-top-driver');
    const topDriverRitEl = document.getElementById('analytics-top-driver-rit');
    const avgRitEl = document.getElementById('analytics-avg-rit');

    if (totalRitEl) totalRitEl.innerText = `${totalFilteredRit} RIT`;
    if (totalTonaseEl) totalTonaseEl.innerText = `${totalFilteredTonase.toFixed(1)} TON`;
    if (periodCountEl) periodCountEl.innerText = `Berdasarkan ${displayedPeriods.length} Laporan Periode`;

    const nopolList = Array.from(nopolMap.values());
    const sortedNopolList = [...nopolList].sort((a, b) => b.rit - a.rit);
    const topTruck = sortedNopolList[0];

    if (topDriverEl && topDriverRitEl) {
        if (topTruck && topTruck.rit > 0) {
            topDriverEl.innerText = topTruck.nopol; 
            topDriverRitEl.innerText = `${topTruck.rit} RITASI (${topTruck.tonase.toFixed(1)} TON)`;
        } else {
            topDriverEl.innerText = "-";
            topDriverRitEl.innerText = "0 RITASI";
        }
    }

    if (avgRitEl) {
        const avg = displayedPeriods.length > 0 ? (totalFilteredRit / displayedPeriods.length).toFixed(1) : 0;
        avgRitEl.innerText = `${avg} RIT`;
    }

    let activeTrucksOnly = nopolList.filter(t => t.rit > 0);
    if (driverVal) {
        activeTrucksOnly = nopolList.filter(t => t.nopol === driverVal && t.rit > 0);
    }

    if (typeof Chart === 'undefined') {
        showChartLoadError();
    } else if (chartLibraryLoadFailed) {
        chartLibraryLoadFailed = false;
        document.querySelectorAll('[data-chart-load-error]').forEach((element) => element.remove());
        document.querySelectorAll('#chart-driver-bar, #chart-category-pie, #chart-monthly-tonase-bar, #chart-daily-tonase-bar').forEach((chartCanvas) => {
            chartCanvas.style.display = '';
        });
    }

    renderBarChartVehicle(activeTrucksOnly, yearVal, monthVal);
    renderPieChart(categoryRitMap);
    renderMonthlyTonaseChart(monthlyTonaseArray, yearVal);
    renderDailyTonaseChart(dailyTonaseMap, monthVal, yearVal);
    renderAnalyticsTable(displayedPeriods, driverVal, monthVal);
}

/**
 * Render chart batang ritasi kendaraan.
 * @param {Array<object>} truckData - Data truk teragregasi.
 * @param {number} yearVal - Tahun terpilih.
 * @param {string} monthVal - Nama bulan terpilih.
 */
function renderBarChartVehicle(truckData, yearVal, monthVal) {
    const ctx = document.getElementById('chart-driver-bar');
    if (!ctx) return;

    const selectedYear = yearVal || new Date().getFullYear();

    // Elemen pesan pengganti grafik (dibuat sekali di dalam kartu grafik)
    let msgEl = document.getElementById('chart-driver-bar-empty');
    if (!msgEl && ctx.parentNode) {
        msgEl = document.createElement('div');
        msgEl.id = 'chart-driver-bar-empty';
        msgEl.className = 'absolute inset-0 hidden items-center justify-center text-center text-xs font-semibold text-slate-400 px-4';
        ctx.parentNode.appendChild(msgEl);
    }

    // Periode terpilih tidak memiliki pencatatan ritasi sama sekali:
    // tampilkan pesan informatif sebagai pengganti grafik (bukan grafik kosong).
    if (!truckData || truckData.length === 0) {
        const message = monthVal
            ? `Tidak Ada Data Mobil pada bulan ${monthVal} di tahun ${selectedYear}.`
            : `Tidak Ada Data Mobil di tahun ${selectedYear}.`;
        if (msgEl) {
            msgEl.textContent = message;
            msgEl.classList.remove('hidden');
            msgEl.classList.add('flex');
        }
        if (ctx.style) ctx.style.display = 'none';
        return;
    }

    // Periode memiliki data: sembunyikan pesan, tampilkan kembali grafik normal
    if (msgEl) {
        msgEl.classList.add('hidden');
        msgEl.classList.remove('flex');
    }
    if (ctx.style) ctx.style.display = '';

    driverBarChartInstance = applyChartUpdate(driverBarChartInstance, ctx, {
        type: 'bar',
        data: {
            labels: truckData.map(t => t.nopol),
            datasets: [{
                label: 'Jumlah Ritasi (RIT)',
                data: truckData.map(t => t.rit),
                backgroundColor: 'rgba(37, 99, 235, 0.85)',
                borderColor: 'rgba(29, 78, 216, 1)',
                borderWidth: 1.5,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => `Ritasi: ${truckData[ctx.dataIndex].rit} RIT (${truckData[ctx.dataIndex].tonase.toFixed(1)} TON)` } }
            },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { ticks: { font: { size: 10, weight: 'bold' } } } }
        }
    });
}

/**
 * Render chart pie distribusi kategori.
 * @param {Record<string, number>} catMap - Total rit per kategori.
 */
function renderPieChart(catMap) {
    const ctx = document.getElementById('chart-category-pie');
    if (!ctx) return;

    categoryPieChartInstance = applyChartUpdate(categoryPieChartInstance, ctx, {
        type: 'doughnut',
        data: {
            labels: Object.keys(catMap),
            datasets: [{
                data: Object.values(catMap),
                backgroundColor: ['#2563eb', '#0284c7', '#38bdf8', '#818cf8'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { font: { size: 11, weight: 'bold' } } } },
            cutout: '65%'
        }
    });
}

/**
 * Render chart batang tonase bulanan.
 * @param {number[]} monthlyData - Total tonase 12 bulan.
 * @param {number} yearVal - Tahun terpilih.
 */
function renderMonthlyTonaseChart(monthlyData, yearVal) {
    const ctx = document.getElementById('chart-monthly-tonase-bar');
    if (!ctx) return;

    monthlyTonaseChartInstance = applyChartUpdate(monthlyTonaseChartInstance, ctx, {
        type: 'bar',
        data: {
            labels: MONTHS_FULL.map(m => m.substring(0, 3)),
            datasets: [{
                label: `Tonase Sampah ${yearVal} (TON)`,
                data: monthlyData.map(v => parseFloat(v.toFixed(1))),
                backgroundColor: 'rgba(16, 185, 129, 0.85)',
                borderColor: 'rgba(5, 150, 105, 1)',
                borderWidth: 1.5,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => `Tonase: ${ctx.raw} TON` } } },
            scales: { y: { beginAtZero: true }, x: { ticks: { font: { size: 10, weight: 'bold' } } } }
        }
    });
}

/**
 * Render chart garis tonase harian untuk konteks bulan/tahun terpilih.
 * @param {Record<number, number>} dailyMap - Peta hari ke tonase.
 * @param {string} monthVal - Nama bulan terpilih.
 * @param {number} yearVal - Tahun terpilih.
 */
function renderDailyTonaseChart(dailyMap, monthVal, yearVal) {
    const ctx = document.getElementById('chart-daily-tonase-bar');
    const titleEl = document.getElementById('daily-tonase-title');
    const subtitleEl = document.getElementById('daily-tonase-subtitle');

    if (!ctx) return;

    if (titleEl) titleEl.innerText = monthVal ? `Tonase Sampah Harian - Bulan ${monthVal} ${yearVal}` : `Tonase Sampah Harian - Tahun ${yearVal}`;
    if (subtitleEl) subtitleEl.innerText = monthVal ? `Rincian tonase harian pada bulan - ${monthVal}` : `Silahkan pilih bulan untuk melihat rincian tonase harian.`;

    const daysLabels = Array.from({ length: 31 }, (_, i) => `Tgl ${i + 1}`);
    const daysData = Array.from({ length: 31 }, (_, i) => parseFloat((dailyMap[i + 1] || 0).toFixed(1)));

    dailyTonaseChartInstance = applyChartUpdate(dailyTonaseChartInstance, ctx, {
        type: 'line',
        data: {
            labels: daysLabels,
            datasets: [{
                label: 'Tonase Harian (TON)',
                data: daysData,
                backgroundColor: 'rgba(147, 51, 234, 0.15)',
                borderColor: 'rgba(147, 51, 234, 1)',
                borderWidth: 2,
                pointBackgroundColor: 'rgba(147, 51, 234, 1)',
                pointRadius: 3,
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (ctx) => `Tonase: ${ctx.raw} TON` } } },
            scales: { y: { beginAtZero: true }, x: { ticks: { font: { size: 9 } } } }
        }
    });
}

/**
 * Render tabel periode analitik terfilter beserta totalnya.
 *
 * @param {Array<object>} filteredPeriods - Daftar periode yang ditampilkan.
 * @param {string} driverVal - Filter sopir/nopol terpilih.
 * @param {string} monthVal - Nama bulan terpilih.
 */
function renderAnalyticsTable(filteredPeriods, driverVal, monthVal) {
    const emptyState = document.getElementById('analytics-empty-state');
    const tableEl = document.getElementById('analytics-table');
    const tbody = document.getElementById('analytics-tbody');
    const footRit = document.getElementById('analytics-foot-rit');
    const footTonase = document.getElementById('analytics-foot-tonase');
    const sortIconEl = document.getElementById('analytics-sort-icon');
    const sortBtnEl = document.getElementById('analytics-sort-btn');

    if (!emptyState || !tableEl || !tbody) return;

    if (sortIconEl && sortBtnEl) {
        let iconName = 'list-filter';
        let titleText = 'Mode 1: Urut Tanggal 1 - Akhir Bulan';
        if (currentAnalyticsSortState === 1) {
            iconName = 'calendar';
            titleText = 'Mode 2: Urut Berdasarkan Tanggal Simpan';
        } else if (currentAnalyticsSortState === 2) {
            iconName = 'arrow-down-wide-narrow';
            titleText = 'Mode 3: Urut Total Terbanyak';
        } else if (currentAnalyticsSortState === 3) {
            iconName = 'arrow-up-wide-narrow';
            titleText = 'Mode 4: Urut Total Tersedikit';
        }
        sortIconEl.setAttribute('data-lucide', iconName);
        sortBtnEl.setAttribute('title', titleText);
        if (window.lucide) lucide.createIcons();
    }

    if (!monthVal) {
        emptyState.classList.remove('hidden');
        tableEl.classList.add('hidden');
        return;
    }

    emptyState.classList.add('hidden');
    tableEl.classList.remove('hidden');
    tbody.replaceChildren();

    if (filteredPeriods.length === 0) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = 5;
        td.className = "text-center py-8 bg-slate-50 text-xs text-slate-400";
        td.textContent = `Tidak ada data ritasi yang cocok dengan filter bulan ${monthVal}.`;
        tr.appendChild(td);
        tbody.appendChild(tr);
        if (footRit) footRit.textContent = "0 RIT";
        if (footTonase) footTonase.textContent = "0.0 TON";
        return;
    }

    const periodListWithTotals = filteredPeriods.map(p => {
        let pRit = 0;
        let pTon = 0;

        p.categories?.forEach(c => {
            const tonFactor = getTonaseFactor(c.name);

            c.trucks?.forEach(t => {
                const nopol = (t.nopol || '').toUpperCase().trim();
                if (!driverVal || driverVal === nopol) {
                    const { rit, ton } = computeTruckTotals(t, tonFactor);
                    pRit += rit;
                    pTon += ton;
                }
            });
        });

        const dayNum = extractDayFromPeriod(p) || 99;
        const savedTime = p.savedAt ? new Date(p.savedAt).getTime() : 0;

        return { period: p, pRit, pTon, dayNum, savedTime };
    });

    if (currentAnalyticsSortState === 0) {
        periodListWithTotals.sort((a, b) => a.dayNum - b.dayNum || a.savedTime - b.savedTime);
    } else if (currentAnalyticsSortState === 1) {
        periodListWithTotals.sort((a, b) => b.savedTime - a.savedTime);
    } else if (currentAnalyticsSortState === 2) {
        periodListWithTotals.sort((a, b) => (b.pRit - a.pRit) || (b.pTon - a.pTon));
    } else if (currentAnalyticsSortState === 3) {
        periodListWithTotals.sort((a, b) => (a.pRit - b.pRit) || (a.pTon - b.pTon));
    }

    let grandRit = 0;
    let grandTonase = 0;

    periodListWithTotals.forEach((item, idx) => {
        const p = item.period;
        grandRit += item.pRit;
        grandTonase += item.pTon;

        const tr = document.createElement('tr');
        tr.className = "hover:bg-slate-50 transition-colors";

        const tdNo = document.createElement('td');
        tdNo.className = "py-2 px-3 border-r border-slate-200 font-mono text-slate-400";
        tdNo.textContent = idx + 1;

        const tdTitle = document.createElement('td');
        tdTitle.className = "py-2 px-4 border-r border-slate-200 text-left font-bold text-slate-800";
        tdTitle.textContent = (p.title || '').toUpperCase();

        const tdDate = document.createElement('td');
        tdDate.className = "py-2 px-3 border-r border-slate-200 text-slate-500";
        tdDate.textContent = new Date(p.savedAt || Date.now()).toLocaleDateString('id-ID');

        const tdRit = document.createElement('td');
        tdRit.className = "py-2 px-3 border-r border-slate-200 font-black text-blue-600 bg-blue-50/30";
        tdRit.textContent = `${item.pRit} RIT`;

        const tdTon = document.createElement('td');
        tdTon.className = "py-2 px-3 font-black text-emerald-600 bg-emerald-50/30";
        tdTon.textContent = `${item.pTon.toFixed(1)} TON`;

        tr.append(tdNo, tdTitle, tdDate, tdRit, tdTon);
        tbody.appendChild(tr);
    });

    if (footRit) footRit.textContent = `${grandRit} RIT`;
    if (footTonase) footTonase.textContent = `${grandTonase.toFixed(1)} TON`;
}