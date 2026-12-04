/**
 * Manajemen ekspor & laporan (assets/js/export.js) - terintegrasi penuh dengan database.
 * Menyusun ekspor Excel untuk laporan periode tunggal dan rekap tahunan.
 */

/**
 * Terapkan gaya border/alignment/font bersama ke sel XLSX.
 *
 * @param {object} cell - SheetJS cell object.
 * @param {boolean} [isHeader=false] - Apakah sel ini header.
 * @param {boolean} [isCategory=false] - Apakah sel ini baris kategori.
 * @param {boolean} [isTotal=false] - Apakah sel ini baris total.
 */
function applyCenterBorderStyle(cell, isHeader = false, isCategory = false, isTotal = false) {
    if (!cell) return;

    cell.s = {
        font: { name: "Calibri", sz: 11, bold: false, color: { rgb: "000000" } },
        alignment: { vertical: "center", horizontal: "center", wrapText: true },
        border: {
            top: { style: "thin", color: { rgb: "000000" } },
            bottom: { style: "thin", color: { rgb: "000000" } },
            left: { style: "thin", color: { rgb: "000000" } },
            right: { style: "thin", color: { rgb: "000000" } }
        }
    };

    if (isHeader) {
        cell.s.font.bold = true;
        cell.s.font.sz = 11;
        cell.s.fill = { fgColor: { rgb: "F2F2F2" } };
    } else if (isCategory) {
        cell.s.font.bold = true;
        cell.s.font.sz = 11;
        cell.s.alignment.horizontal = "left";
        cell.s.fill = { fgColor: { rgb: "E5E7EB" } };
    } else if (isTotal) {
        cell.s.font.bold = true;
        cell.s.font.sz = 12;
        cell.s.fill = { fgColor: { rgb: "DBEAFE" } };
    }
}

/**
 * Ekspor laporan satu periode ke file Excel.
 *
 * @param {string|number} periodId - ID periode atau db id.
 * @returns {Promise<void>}
 */
async function exportSinglePeriodExcel(periodId) {
    // XLSX dimuat saat ekspor pertama, bukan saat halaman dibuka.
    if (typeof loadSpreadsheetLibraryOnDemand === 'function') {
        await loadSpreadsheetLibraryOnDemand();
    }

    // Memuat data riwayat langsung dari Database MySQL via ApiService
    if (window.ApiService) {
        try {
            const dbData = await ApiService.getRiwayatData();
            if (dbData && dbData.length > 0) {
                savedPeriodsList = dbData;
            }
        } catch (error) {
            console.error('Gagal memuat riwayat untuk ekspor:', error);
            notifyDatabaseLoadError('Gagal memuat riwayat terbaru. Data yang tersimpan di halaman tetap dipakai.');
        }
    }

    const period = savedPeriodsList.find(p => p.id === periodId || p.db_id == periodId);
    if (!period) {
        alert("Data periode tidak ditemukan di database!");
        return;
    }

    const excelRows = [];
    const merges = [];
    const categoryRowIndexes = [];

    excelRows.push([`PERIODE : ${(period.title || '').toUpperCase()}`, "", "", ""]);
    merges.push({ s: { r: 0, c: 0 }, e: { r: 0, c: 3 } });

    excelRows.push(["ARMADA & SOPIR", "SUMBER SAMPAH", "RITASI (RIT)", "TONASE (TON)"]);

    let currentRow = 2;
    let grandTotalRit = 0;
    let grandTotalTonase = 0;

    if (period.categories && Array.isArray(period.categories)) {
        const sortedCategories = [...period.categories].sort((a, b) => {
            return getCategoryPriority(a.name) - getCategoryPriority(b.name);
        });

        sortedCategories.forEach(cat => {
            if (!cat.trucks || cat.trucks.length === 0) return;

            categoryRowIndexes.push(currentRow);
            excelRows.push([cat.name, "", "", ""]);
            merges.push({ s: { r: currentRow, c: 0 }, e: { r: currentRow, c: 3 } });
            currentRow++;

            cat.trucks.forEach(truck => {
                const sources = (truck.sources && truck.sources.length > 0) ? truck.sources : ["", "", "", ""];
                const rowCount = Math.max(sources.length, 4);
                const startRow = currentRow;
                
                const tonFactor = getTonaseFactor(cat.name);
                const ritVal = parseInt(truck.rit || 0);
                const tonVal = parseFloat(truck.tonase !== undefined ? truck.tonase : (ritVal * tonFactor)) || 0;
                
                grandTotalRit += ritVal;
                grandTotalTonase += tonVal;

                for (let i = 0; i < rowCount; i++) {
                    const srcVal = (sources[i] || "").toUpperCase();
                    const labelArmada = truck.jenisArmada ? `${truck.nopol}\n[${truck.jenisArmada}]\n${truck.sopir}` : `${truck.nopol}\n${truck.sopir}`;

                    if (i === 0) {
                        excelRows.push([labelArmada, srcVal, ritVal, tonVal]);
                    } else {
                        excelRows.push(["", srcVal, "", ""]);
                    }
                    currentRow++;
                }

                const endRow = currentRow - 1;
                merges.push({ s: { r: startRow, c: 0 }, e: { r: endRow, c: 0 } });
                merges.push({ s: { r: startRow, c: 2 }, e: { r: endRow, c: 2 } });
                merges.push({ s: { r: startRow, c: 3 }, e: { r: endRow, c: 3 } });
            });
        });
    }

    const totalRowIndex = currentRow;
    excelRows.push(["TOTAL KESELURUHAN", "", grandTotalRit, grandTotalTonase]);
    merges.push({ s: { r: totalRowIndex, c: 0 }, e: { r: totalRowIndex, c: 1 } });

    const ws = XLSX.utils.aoa_to_sheet(excelRows);
    ws['!merges'] = merges;
    ws['!cols'] = [{ wch: 25 }, { wch: 45 }, { wch: 18 }, { wch: 18 }];

    const range = XLSX.utils.decode_range(ws['!ref']);
    for (let R = range.s.r; R <= range.e.r; ++R) {
        for (let C = range.s.c; C <= range.e.c; ++C) {
            const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
            if (!ws[cellAddress]) ws[cellAddress] = { t: 's', v: '' };

            if (R === 0) {
                ws[cellAddress].s = {
                    font: { name: "Calibri", sz: 12, bold: true },
                    alignment: { vertical: "center", horizontal: "left" },
                    border: {
                        top: { style: "medium", color: { rgb: "000000" } },
                        bottom: { style: "medium", color: { rgb: "000000" } },
                        left: { style: "medium", color: { rgb: "000000" } },
                        right: { style: "medium", color: { rgb: "000000" } }
                    }
                };
            } else if (R === 1) {
                applyCenterBorderStyle(ws[cellAddress], true, false, false);
            } else if (categoryRowIndexes.includes(R)) {
                applyCenterBorderStyle(ws[cellAddress], false, true, false);
            } else if (R === totalRowIndex) {
                applyCenterBorderStyle(ws[cellAddress], false, false, true);
            } else {
                applyCenterBorderStyle(ws[cellAddress], false, false, false);
            }
        }
    }

    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Form Rekap");

    const cleanTitle = (period.title || 'PERIODE').replace(/[^a-zA-Z0-9]/g, '_');
    const fileName = `REKAP_SAMPAH_${cleanTitle}.xlsx`;
    
    XLSX.writeFile(wb, fileName);
    showToast(`FILE EXCEL PERIODE "${period.title}" BERHASIL DIUNDUH`);
}

/**
 * Ekspor data rekap ritasi/tonase tahunan ke workbook Excel.
 *
 * @param {number} targetYear - Tahun target untuk diekspor.
 * @returns {Promise<void>}
 */
async function exportYearlyExcelData(targetYear) {
    // XLSX dimuat saat ekspor pertama, bukan saat halaman dibuka.
    if (typeof loadSpreadsheetLibraryOnDemand === 'function') {
        await loadSpreadsheetLibraryOnDemand();
    }

    // Memuat data riwayat terbaru dari Database MySQL via ApiService
    if (window.ApiService) {
        try {
            const dbData = await ApiService.getRiwayatData();
            if (dbData && dbData.length > 0) {
                savedPeriodsList = dbData;
            }
        } catch (error) {
            console.error('Gagal memuat riwayat untuk ekspor tahunan:', error);
            notifyDatabaseLoadError('Gagal memuat riwayat terbaru. Data yang tersimpan di halaman tetap dipakai.');
        }
    }

    if (!savedPeriodsList || savedPeriodsList.length === 0) {
        alert("Belum ada data periode yang disimpan di database!");
        return;
    }

    const yearlyPeriods = savedPeriodsList.filter(p => getPeriodYear(p) === targetYear);

    if (yearlyPeriods.length === 0) {
        alert(`Tidak ditemukan data laporan periode untuk Tahun ${targetYear} di database!`);
        return;
    }

    // Kelompokkan periode per bulan sekali saja agar tidak memindai ulang seluruh
    // daftar periode untuk setiap kombinasi (armada x bulan).
    const periodsByMonth = new Array(12).fill(null).map(() => []);
    yearlyPeriods.forEach(p => {
        periodsByMonth[getPeriodMonthIndex(p)].push(p);
    });

    // Armada dianggap memiliki pencatatan ritasi aktual bila rit > 0 atau
    // memiliki sumber sampah — kriteria yang sama dengan calculatePeriodTotals.
    const hasRitasiInPeriod = (period, mt) => {
        return (period.categories || []).some(c =>
            c.name === mt.category &&
            (c.trucks || []).some(t =>
                t.nopol === mt.nopol &&
                t.sopir === mt.sopir &&
                ((parseInt(t.rit || 0) || 0) > 0 ||
                 (t.sources || []).some(s => s && String(s).trim() !== ''))
            )
        );
    };

    const wb = XLSX.utils.book_new();
    const masterTrucks = getDynamicMasterTrucks(yearlyPeriods)
        .filter(mt => yearlyPeriods.some(p => hasRitasiInPeriod(p, mt)));

    const summaryRows = [];
    const summaryMerges = [];

    summaryRows.push([`REKAPITULASI AKUMULASI RITASI & TONASE SAMPAH TAHUN ${targetYear}`]);
    summaryRows.push([`TANGGAL CETAK : ${new Date().toLocaleDateString('id-ID')}`]);
    summaryRows.push([]);

    const headerRow1 = ["ARMADA & SOPIR", "KATEGORI"];
    const headerRow2 = ["", ""];

    MONTHS_FULL.forEach(m => {
        headerRow1.push(m, "");
        headerRow2.push("RIT", "TON");
    });

    headerRow1.push("TOTAL TAHUNAN", "");
    headerRow2.push("RIT", "TON");

    summaryRows.push(headerRow1);
    summaryRows.push(headerRow2);

    let colStart = 2;
    MONTHS_FULL.forEach(() => {
        summaryMerges.push({ s: { r: 3, c: colStart }, e: { r: 3, c: colStart + 1 } });
        colStart += 2;
    });
    summaryMerges.push({ s: { r: 3, c: colStart }, e: { r: 3, c: colStart + 1 } });

    summaryMerges.push({ s: { r: 3, c: 0 }, e: { r: 4, c: 0 } });
    summaryMerges.push({ s: { r: 3, c: 1 }, e: { r: 4, c: 1 } });

    let grandTotalYearRit = 0;
    let grandTotalYearTon = 0;
    const monthlyGrandRit = new Array(12).fill(0);
    const monthlyGrandTon = new Array(12).fill(0);

    // Perhitungan rit/tonase satu armada pada satu periode
    const sumTruckInPeriod = (period, mt) => {
        let r = 0;
        let ton = 0;
        period.categories?.forEach(c => {
            if (c.name === mt.category) {
                const tonFactor = getTonaseFactor(c.name);
                c.trucks?.forEach(t => {
                    if (t.nopol === mt.nopol && t.sopir === mt.sopir) {
                        const totals = computeTruckTotals(t, tonFactor);
                        r += totals.rit;
                        ton += totals.ton;
                    }
                });
            }
        });
        return { r, ton };
    };

    masterTrucks.forEach(mt => {
        const row = [`${mt.nopol}\n${mt.sopir}`, mt.category];
        let truckYearRit = 0;
        let truckYearTon = 0;

        MONTHS_FULL.forEach((mName, mIdx) => {
            let mRit = 0;
            let mTon = 0;

            periodsByMonth[mIdx].forEach(p => {
                const { r, ton } = sumTruckInPeriod(p, mt);
                mRit += r;
                mTon += ton;
            });

            row.push(mRit, mTon);
            truckYearRit += mRit;
            truckYearTon += mTon;
            monthlyGrandRit[mIdx] += mRit;
            monthlyGrandTon[mIdx] += mTon;
        });

        row.push(truckYearRit, truckYearTon);
        grandTotalYearRit += truckYearRit;
        grandTotalYearTon += truckYearTon;
        summaryRows.push(row);
    });

    const totalRow = ["TOTAL KESELURUHAN", ""];
    MONTHS_FULL.forEach((_, idx) => {
        totalRow.push(monthlyGrandRit[idx], monthlyGrandTon[idx]);
    });
    totalRow.push(grandTotalYearRit, grandTotalYearTon);
    summaryRows.push(totalRow);

    const totalRowIdx = summaryRows.length - 1;
    summaryMerges.push({ s: { r: 0, c: 0 }, e: { r: 0, c: headerRow1.length - 1 } });
    summaryMerges.push({ s: { r: 1, c: 0 }, e: { r: 1, c: headerRow1.length - 1 } });
    summaryMerges.push({ s: { r: totalRowIdx, c: 0 }, e: { r: totalRowIdx, c: 1 } });

    const wsSummary = XLSX.utils.aoa_to_sheet(summaryRows);
    wsSummary['!merges'] = summaryMerges;
    wsSummary['!cols'] = [{ wch: 25 }, { wch: 15 }, ...headerRow1.slice(2).map(() => ({ wch: 10 }))];

    const sRange = XLSX.utils.decode_range(wsSummary['!ref']);
    for (let R = sRange.s.r; R <= sRange.e.r; ++R) {
        for (let C = sRange.s.c; C <= sRange.e.c; ++C) {
            const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
            if (!wsSummary[cellAddress]) wsSummary[cellAddress] = { t: 's', v: '' };

            if (R === 3 || R === 4) applyCenterBorderStyle(wsSummary[cellAddress], true, false, false);
            else if (R === totalRowIdx) applyCenterBorderStyle(wsSummary[cellAddress], false, false, true);
            else if (R > 4 && R < totalRowIdx) applyCenterBorderStyle(wsSummary[cellAddress], false, false, false);
        }
    }

    XLSX.utils.book_append_sheet(wb, wsSummary, `REKAP TOTAL ${targetYear}`);

    MONTHS_FULL.forEach(mName => {
        const monthPeriods = yearlyPeriods.filter(p => (p.title || '').toUpperCase().includes(mName));

        if (monthPeriods.length > 0) {
            const monthRows = [];
            const monthMerges = [];

            monthRows.push([`REKAPITULASI RITASI & TONASE BULAN ${mName} ${targetYear}`]);
            monthRows.push([]);

            const mHeader1 = ["ARMADA & SOPIR", "KATEGORI"];
            const mHeader2 = ["", ""];

            monthPeriods.forEach(p => {
                mHeader1.push(p.title.toUpperCase(), "");
                mHeader2.push("RIT", "TON");
            });

            mHeader1.push(`TOTAL ${mName}`, "");
            mHeader2.push("RIT", "TON");

            monthRows.push(mHeader1);
            monthRows.push(mHeader2);

            let mColStart = 2;
            monthPeriods.forEach(() => {
                monthMerges.push({ s: { r: 2, c: mColStart }, e: { r: 2, c: mColStart + 1 } });
                mColStart += 2;
            });
            monthMerges.push({ s: { r: 2, c: mColStart }, e: { r: 2, c: mColStart + 1 } });
            monthMerges.push({ s: { r: 2, c: 0 }, e: { r: 3, c: 0 } });
            monthMerges.push({ s: { r: 2, c: 1 }, e: { r: 3, c: 1 } });

            let mOverallRit = 0;
            let mOverallTon = 0;
            const pRitTotals = new Array(monthPeriods.length).fill(0);
            const pTonTotals = new Array(monthPeriods.length).fill(0);

            masterTrucks.forEach(mt => {
                if (!monthPeriods.some(p => hasRitasiInPeriod(p, mt))) {
                    return;
                }

                const mRow = [`${mt.nopol}\n${mt.sopir}`, mt.category];
                let mTruckRit = 0;
                let mTruckTon = 0;

                monthPeriods.forEach((p, pIdx) => {
                    const { r, ton } = sumTruckInPeriod(p, mt);
                    mRow.push(r, ton);
                    mTruckRit += r;
                    mTruckTon += ton;
                    pRitTotals[pIdx] += r;
                    pTonTotals[pIdx] += ton;
                });

                mRow.push(mTruckRit, mTruckTon);
                mOverallRit += mTruckRit;
                mOverallTon += mTruckTon;
                monthRows.push(mRow);
            });

            const mTotalRow = ["TOTAL KESELURUHAN", ""];
            monthPeriods.forEach((_, idx) => {
                mTotalRow.push(pRitTotals[idx], pTonTotals[idx]);
            });
            mTotalRow.push(mOverallRit, mOverallTon);
            monthRows.push(mTotalRow);

            const mTotalIdx = monthRows.length - 1;
            monthMerges.push({ s: { r: 0, c: 0 }, e: { r: 0, c: mHeader1.length - 1 } });
            monthMerges.push({ s: { r: mTotalIdx, c: 0 }, e: { r: mTotalIdx, c: 1 } });

            const wsMonth = XLSX.utils.aoa_to_sheet(monthRows);
            wsMonth['!merges'] = monthMerges;
            wsMonth['!cols'] = [{ wch: 25 }, { wch: 15 }, ...mHeader1.slice(2).map(() => ({ wch: 10 }))];

            const mRange = XLSX.utils.decode_range(wsMonth['!ref']);
            for (let R = mRange.s.r; R <= mRange.e.r; ++R) {
                for (let C = mRange.s.c; C <= mRange.e.c; ++C) {
                    const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
                    if (!wsMonth[cellAddress]) wsMonth[cellAddress] = { t: 's', v: '' };

                    if (R === 2 || R === 3) applyCenterBorderStyle(wsMonth[cellAddress], true, false, false);
                    else if (R === mTotalIdx) applyCenterBorderStyle(wsMonth[cellAddress], false, false, true);
                    else if (R > 3 && R < mTotalIdx) applyCenterBorderStyle(wsMonth[cellAddress], false, false, false);
                }
            }

            XLSX.utils.book_append_sheet(wb, wsMonth, mName);
        }
    });

    const fileName = `REKAP_RITASI_TONASE_TAHUN_${targetYear}.xlsx`;
    XLSX.writeFile(wb, fileName);
    showToast(`FILE EXCEL TAHUN ${targetYear} BERHASIL DIUNDUH`);
}

/**
 * Tampilkan atau sembunyikan modal ekspor tahunan.
 * @param {boolean} show - Apakah modal ditampilkan.
 */
function toggleModalExportYear(show) {
    const modal = document.getElementById('modal-export-year');
    if (!modal) return;
    if (show) modal.classList.remove('hidden');
    else modal.classList.add('hidden');
}

/** Buka modal ekspor tahunan. */
function openExportYearModal() {
    toggleModalExportYear(true);
}

/**
 * Baca tahun yang dipilih dari modal lalu jalankan ekspor Excel tahunan.
 * @returns {Promise<void>}
 */
async function processExportYearlyExcel() {
    const yearSelect = document.getElementById('export-year-select');
    const selectedYear = yearSelect ? parseInt(yearSelect.value) : new Date().getFullYear();

    toggleModalExportYear(false);
    await exportYearlyExcelData(selectedYear);
}