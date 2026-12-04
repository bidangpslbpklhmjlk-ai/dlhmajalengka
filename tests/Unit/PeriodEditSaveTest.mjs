import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const source = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/periode.js'), 'utf8');

const FRESH_TODAY = {
    dateKey: '2026-11-30',
    title: 'HARI INI TERBARU',
    categories: [{ name: 'ARM ROLL', trucks: [{ nopol: 'B 1', rit: 9, tonase: 20 }] }],
};

/**
 * Muat periode.js dengan dependency tiruan untuk menguji alur simpan edit.
 */
function createSaveEditHarness() {
    const titleInput = { value: '', focus() {} };
    const windowStub = {
        ApiService: {
            savePeriodeData: async () => ({ success: true }),
        },
    };

    const context = vm.createContext({
        console: { error() {}, log() {} },
        document: { getElementById: (id) => (id === 'periode-input' ? titleInput : null) },
        window: windowStub,
        ApiService: windowStub.ApiService,
        alert() {},
        cancelPeriodSync() {},
        enqueuePeriodWrite: async (write) => write(),
        calculatePeriodTotals: () => ({ totalRit: 1, totalTonase: 1, activeTrucks: 1 }),
        calculateStatistics() {},
        renderTable() {},
        openWarningModal() {},
        closeWarningModal() {},
        showToast() {},
        getLocalDateKey: () => '2026-11-30',
        getTodayFormattedDate: () => 'TANGGAL HARI INI',
        createNewPeriod() {},
        notifyDatabaseLoadError() {},
    });

    vm.runInContext(source, context, { filename: 'periode.js' });
    // Timpa fungsi produksi setelah source dimuat agar sinkronisasi tidak
    // benar-benar memanggil ApiService dalam harness ini.
    vm.runInContext(`syncStateWithDatabase = async () => {
        currentPeriodData = ${JSON.stringify(FRESH_TODAY)};
        document.getElementById('periode-input').value = ${JSON.stringify(FRESH_TODAY.title)};
    };`, context);
    vm.runInContext(`activeEditingPeriodId = 'period_7';`, context);
    vm.runInContext(`currentPeriodData = ${JSON.stringify({
        dateKey: '2026-11-20',
        title: 'PERIODE LAMA',
        categories: [],
    })};`, context);
    vm.runInContext(`todayDraftData = ${JSON.stringify({
        dateKey: '2026-11-30',
        title: 'DRAFT BASI',
        categories: [],
    })};`, context);
    titleInput.value = 'PERIODE LAMA';

    return {
        context,
        titleInput,
        saveCurrentPeriod: vm.runInContext('saveCurrentPeriod', context),
        currentData: () => JSON.parse(JSON.stringify(vm.runInContext('currentPeriodData', context))),
        draft: () => vm.runInContext('todayDraftData', context),
    };
}

/**
 * Muat periode.js untuk menguji urutan penutupan periode.
 */
function createCloseHarness() {
    const calls = [];
    const windowStub = {
        ApiService: {
            savePeriodeData: async () => {
                calls.push('save');

                return { success: true, period_id: 9 };
            },
            closePeriode: async () => {
                calls.push('close');

                return { success: true };
            },
        },
    };
    const element = () => ({ innerText: '', classList: { add() {}, remove() {} } });
    const context = vm.createContext({
        console: { error() {}, log() {} },
        document: { getElementById: () => element() },
        window: windowStub,
        ApiService: windowStub.ApiService,
        alert() {},
        cancelPeriodSync: () => calls.push('cancel'),
        enqueuePeriodWrite: async (write) => write(),
        calculatePeriodTotals: () => ({ totalRit: 1, totalTonase: 2.5, activeTrucks: 1 }),
        calculateStatistics() {},
        renderTable() {},
        getLocalDateKey: () => '2026-11-30',
        getTodayFormattedDate: () => 'TANGGAL HARI INI',
        createNewPeriod() {},
        showToast() {},
    });

    vm.runInContext(source, context, { filename: 'periode.js' });
    vm.runInContext('syncStateWithDatabase = async () => {};', context);
    vm.runInContext(`currentPeriodData = { dateKey: '2026-11-30', title: 'PERIODE HARI INI', categories: [] };`, context);

    return {
        context,
        calls,
        executeClosePeriod: vm.runInContext('executeClosePeriod', context),
    };
}

test('Tutup periode membatalkan autosave dan menulis status secara berurutan', async () => {
    const harness = createCloseHarness();

    await harness.executeClosePeriod();

    assert.deepEqual(harness.calls, ['cancel', 'save', 'close']);
});

test('loadPeriodForEdit menandai mode edit dari kode produksi', async () => {
    const harness = createSaveEditHarness();
    harness.titleInput.value = '';
    vm.runInContext(`savedPeriodsList = [{ id: 'period_12', title: 'PERIODE LAMA', categories: [] }];`, harness.context);
    vm.runInContext(`activeEditingPeriodId = null; currentPeriodData = null;`, harness.context);

    const loadPeriodForEdit = vm.runInContext('loadPeriodForEdit', harness.context);
    await loadPeriodForEdit('period_12', { navigate: false });

    assert.equal(vm.runInContext('activeEditingPeriodId', harness.context), 'period_12');
    assert.equal(harness.titleInput.value, 'PERIODE LAMA');
});

test('Simpan edit periode lama mempertahankan data hari ini terbaru dari database', async () => {
    const harness = createSaveEditHarness();

    await harness.saveCurrentPeriod();

    assert.deepEqual(harness.currentData(), FRESH_TODAY);
    assert.equal(harness.titleInput.value, FRESH_TODAY.title);
    assert.equal(harness.draft(), null);
});
