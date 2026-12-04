import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const utilsSource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/utils.js'), 'utf8');
const exportSource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/export.js'), 'utf8');

/**
 * Buat harness ekspor dengan mock XLSX untuk memeriksa output workbook.
 */
function createExportHarness(periods) {
    const sheets = {};
    const writtenFiles = [];

    const context = vm.createContext({
        window: {},
        alert: () => {},
        showToast: () => {},
        savedPeriodsList: periods,
        XLSX: {
            utils: {
                book_new: () => ({}),
                aoa_to_sheet: (rows) => ({ '!ref': `A1:B${rows.length}`, _rows: rows }),
                decode_range: () => ({ s: { r: 0, c: 0 }, e: { r: 0, c: 1 } }),
                encode_cell: () => 'A1',
                book_append_sheet: (_workbook, sheet, name) => { sheets[name] = sheet; },
            },
            writeFile: (_workbook, fileName) => { writtenFiles.push(fileName); },
        },
    });

    vm.runInContext(`${utilsSource}\n${exportSource}`, context, { filename: 'export-bundle.js' });

    return { context, sheets, writtenFiles };
}

/**
 * Buat data periode uji untuk skenario ekspor.
 */
function makePeriod(title, trucks) {
    return { id: title, title, categories: [{ name: 'ARM ROLL', trucks }] };
}

/**
 * Buat data truk uji untuk skenario ekspor.
 */
function makeTruck(nopol, sopir, rit, tonase) {
    return { nopol, sopir, rit, tonase, sources: rit > 0 ? ['SUMBER SAMPAH'] : [] };
}

/**
 * Buat kumpulan periode dengan aktivitas ritasi untuk pengujian filter ekspor.
 */
function activityPeriods() {
    return [
        makePeriod('SENIN 05 JANUARI 2026', [
            makeTruck('A', 'SA', 1, 2),
            makeTruck('C', 'SC', 0, 0),
        ]),
        makePeriod('KAMIS 05 FEBRUARI 2026', [
            makeTruck('B', 'SB', 1, 3),
            makeTruck('C', 'SC', 0, 0),
        ]),
        makePeriod('KAMIS 05 MARET 2026', [
            makeTruck('A', 'SA', 1, 2),
            makeTruck('C', 'SC', 0, 0),
        ]),
    ];
}

/**
 * Menguji: ekspor tahunan menulis workbook tanpa referensi MONTHS yang tidak terdefinisi.
 */
test('ekspor tahunan menulis workbook tanpa referensi MONTHS yang tidak terdefinisi', async () => {
    const writtenFiles = [];

    const context = vm.createContext({
        window: {},
        alert: () => {},
        showToast: () => {},
        savedPeriodsList: [{ id: 1, title: 'PERIODE 2025', categories: [] }],
        getPeriodYear: () => 2025,
        getPeriodMonthIndex: () => 0,
        getDynamicMasterTrucks: () => [],
        XLSX: {
            utils: {
                book_new: () => ({}),
                aoa_to_sheet: (rows) => ({ '!ref': `A1:B${rows.length}` }),
                decode_range: () => ({ s: { r: 0, c: 0 }, e: { r: 0, c: 1 } }),
                encode_cell: () => 'A1',
                book_append_sheet: () => {},
            },
            writeFile: (_workbook, fileName) => {
                writtenFiles.push(fileName);
            },
        },
    });

    vm.runInContext(`${utilsSource}\n${exportSource}`, context, { filename: 'export-bundle.js' });

    await context.exportYearlyExcelData(2025);

    assert.deepEqual(writtenFiles, ['REKAP_RITASI_TONASE_TAHUN_2025.xlsx']);
});

/**
 * Menguji: lembar tahunan hanya memuat armada dengan ritasi aktual pada tahun tersebut.
 */
test('lembar tahunan hanya memuat armada dengan ritasi aktual pada tahun tersebut', async () => {
    const { context, sheets } = createExportHarness(activityPeriods());

    await context.exportYearlyExcelData(2026);

    const rows = sheets['REKAP TOTAL 2026']._rows;
    const labels = rows.map(row => row[0]).filter(value => typeof value === 'string');
    assert.ok(labels.includes('A\nSA'), 'Truk A aktif harus ada di lembar tahunan');
    assert.ok(labels.includes('B\nSB'), 'Truk B aktif harus ada di lembar tahunan');
    assert.ok(!labels.includes('C\nSC'), 'Truk C tanpa ritasi tidak boleh ada di lembar tahunan');

    const totalRow = rows.find(row => row[0] === 'TOTAL KESELURUHAN');
    assert.equal(totalRow[totalRow.length - 2], 3, 'total ritasi tahunan tetap 3');
    assert.equal(totalRow[totalRow.length - 1], 7, 'total tonase tahunan tetap 7');
});

/**
 * Menguji: lembar bulanan hanya memuat armada dengan ritasi aktual pada bulan itu.
 */
test('lembar bulanan hanya memuat armada dengan ritasi aktual pada bulan itu', async () => {
    const { context, sheets } = createExportHarness(activityPeriods());

    await context.exportYearlyExcelData(2026);

    const labelsOf = (sheetName) => sheets[sheetName]._rows.map(row => row[0]);
    assert.ok(labelsOf('JANUARI').includes('A\nSA'));
    assert.ok(!labelsOf('JANUARI').includes('B\nSB'));
    assert.ok(!labelsOf('JANUARI').includes('C\nSC'));

    assert.ok(labelsOf('FEBRUARI').includes('B\nSB'));
    assert.ok(!labelsOf('FEBRUARI').includes('A\nSA'));
    assert.ok(!labelsOf('FEBRUARI').includes('C\nSC'));

    assert.ok(labelsOf('MARET').includes('A\nSA'));
    assert.ok(!labelsOf('MARET').includes('B\nSB'));
    assert.ok(!labelsOf('MARET').includes('C\nSC'));
});
