import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
/** Baca file source dari root repo untuk dijalankan di VM test. */
const readSource = (relativePath) => fs.readFileSync(path.join(repositoryRoot, relativePath), 'utf8');

const startupSource = readSource('public/assets/js/startup-runtime.js');
const utilsSource = readSource('public/assets/js/utils.js');
const exportSource = readSource('public/assets/js/export.js');
const analyticsSource = readSource('public/assets/js/analytics.js');

/**
 * Buat harness runtime startup untuk menguji lazy-load script dan inisialisasi.
 */
function createRuntimeHarness({ xlsxReady = false, chartReady = false } = {}) {
    const appendedScripts = [];
    const browserWindow = {};

    if (xlsxReady) browserWindow.XLSX = {};
    if (chartReady) browserWindow.Chart = function ChartStub() {};

    const context = vm.createContext({
        window: browserWindow,
        document: {
            head: {
                appendChild: (script) => appendedScripts.push(script),
            },
            createElement: (tagName) => {
                assert.equal(tagName, 'script');
                return {};
            },
        },
    });

    vm.runInContext(startupSource, context, { filename: 'startup-runtime.js' });

    return { context, appendedScripts, browserWindow };
}

/**
 * Menguji: spreadsheet library is injected only when an export needs it.
 */
test('spreadsheet library is injected only when an export needs it', async () => {
    const harness = createRuntimeHarness();

    const firstLoad = harness.context.loadSpreadsheetLibraryOnDemand();
    const secondLoad = harness.context.loadSpreadsheetLibraryOnDemand();

    assert.equal(harness.appendedScripts.length, 1);
    assert.equal(firstLoad, secondLoad);
    assert.match(harness.appendedScripts[0].src, /xlsx-js-style@1\.2\.0/);

    harness.browserWindow.XLSX = {};
    harness.appendedScripts[0].onload();
    await firstLoad;

    await harness.context.loadSpreadsheetLibraryOnDemand();
    assert.equal(harness.appendedScripts.length, 1);
});

/**
 * Menguji: dashboard render callback runs once for both readiness signals.
 */
test('dashboard render callback runs once for both readiness signals', () => {
    const harness = createRuntimeHarness({ xlsxReady: true, chartReady: true });
    let renderCount = 0;

    const runInitialization = harness.context.initializeDashboardOnce(() => {
        renderCount += 1;
    });

    runInitialization();
    runInitialization();

    assert.equal(renderCount, 1);
});

/**
 * Menguji: dashboard initializer allows retry after a failed render.
 */
test('dashboard initializer allows retry after a failed render', async () => {
    const harness = createRuntimeHarness({ xlsxReady: true, chartReady: true });
    let renderCount = 0;

    const runInitialization = harness.context.initializeDashboardOnce(async () => {
        renderCount += 1;
        if (renderCount === 1) throw new Error('boom');
    });

    await assert.rejects(() => runInitialization(), /boom/);
    await runInitialization();

    assert.equal(renderCount, 2);
});

/**
 * Menguji: lucide icons refresh only after real DOM changes.
 */
test('lucide icons refresh only after real DOM changes', () => {
    const harness = createRuntimeHarness();
    let createIconsCount = 0;
    harness.browserWindow.lucide = { createIcons: () => { createIconsCount += 1; } };

    assert.equal(harness.context.shouldRefreshIcons(false), false);
    assert.equal(harness.context.shouldRefreshIcons(true), true);

    harness.context.refreshIconsAfterDomChange(false);
    harness.context.refreshIconsAfterDomChange(true);

    assert.equal(createIconsCount, 1);
});

/**
 * Menguji: export asks the lazy loader before writing the workbook.
 */
test('export asks the lazy loader before writing the workbook', async () => {
    const writtenFiles = [];
    const fakeXlsx = {
        utils: {
            book_new: () => ({}),
            aoa_to_sheet: () => ({ '!ref': 'A1:B1' }),
            decode_range: () => ({ s: { r: 0, c: 0 }, e: { r: 0, c: 1 } }),
            encode_cell: () => 'A1',
            book_append_sheet: () => {},
        },
        writeFile: (_workbook, fileName) => writtenFiles.push(fileName),
    };

    const context = vm.createContext({
        window: {},
        alert: () => {},
        showToast: () => {},
        savedPeriodsList: [{ id: 1, title: 'PERIODE 2026', categories: [] }],
        getPeriodYear: () => 2026,
        getPeriodMonthIndex: () => 0,
        getDynamicMasterTrucks: () => [],
    });

    vm.runInContext(`${utilsSource}\n${startupSource}\n${exportSource}`, context, { filename: 'export-bundle.js' });

    let loaderCalls = 0;
    context.loadSpreadsheetLibraryOnDemand = async () => {
        loaderCalls += 1;
        context.XLSX = fakeXlsx;
    };

    await context.exportYearlyExcelData(2026);

    assert.equal(loaderCalls, 1);
    assert.equal(writtenFiles.length, 1);
});

/**
 * Menguji: chart updates reuse the existing instance instead of destroying it.
 */
test('chart updates reuse the existing instance instead of destroying it', () => {
    const canvas = { style: {}, parentNode: { appendChild: () => {} } };
    const createdCharts = [];
    let destroyCount = 0;

    class FakeChart {
        constructor(canvasElement, config) {
            this.canvasElement = canvasElement;
            this.data = config.data;
            this.options = config.options;
            this.updateCount = 0;
            createdCharts.push(this);
        }

        update() {
            this.updateCount += 1;
        }

        destroy() {
            destroyCount += 1;
        }
    }

    const context = vm.createContext({
        window: {},
        document: {
            getElementById: (id) => (id === 'chart-category-pie' ? canvas : null),
            createElement: () => ({ classList: { add() {}, remove() {} } }),
        },
        Chart: FakeChart,
    });

    vm.runInContext(analyticsSource, context, { filename: 'analytics-bundle.js' });

    context.renderPieChart({ 'ARM ROLL': 3 });
    context.renderPieChart({ 'ARM ROLL': 5 });

    assert.equal(createdCharts.length, 1);
    assert.equal(createdCharts[0].updateCount, 1);
    assert.equal(destroyCount, 0);
    assert.deepEqual(Array.from(createdCharts[0].data.datasets[0].data), [5]);
});
