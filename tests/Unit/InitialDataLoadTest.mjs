import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const stateSource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/state.js'), 'utf8');
const appSource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/app.js'), 'utf8');

/**
 * Tunggu satu putaran event loop agar pekerjaan async selesai.
 */
function flushAsyncWork() {
    return new Promise((resolve) => setImmediate(resolve));
}

/**
 * Buat harness dashboard untuk menguji urutan inisialisasi dan skeleton loading.
 */
function createDashboardHarness({ withAuth = false, withLoader = false } = {}) {
    const timers = [];
    const loadingStatus = { textContent: 'Memuat data terbaru...' };
    let resolvePeriod;
    let resolveHistory;
    const periodResponse = new Promise((resolve) => { resolvePeriod = resolve; });
    const historyResponse = new Promise((resolve) => { resolveHistory = resolve; });

    const calls = [];
    const domListeners = {};
    const windowListeners = {};

    const apiService = {
        getPeriodeData: () => periodResponse,
        getRiwayatData: () => historyResponse,
    };

    const context = vm.createContext({
        ApiService: apiService,
        window: {
            ApiService: apiService,
            addEventListener: (name, callback) => {
                (windowListeners[name] ||= []).push(callback);
            },
            dispatchEvent: (event) => {
                calls.push(`event:${event.type}`);
                (windowListeners[event.type] ?? []).slice().forEach((callback) => callback(event));
            },
            setTimeout: (callback, delay) => {
                timers.push({ callback, delay });
                return timers.length;
            },
        },
        document: {
            addEventListener: (name, callback) => {
                (domListeners[name] ||= []).push(callback);
            },
            getElementById: () => null,
            querySelector: (selector) => selector.includes('[data-loading-status]') && withLoader
                ? loadingStatus
                : null,
        },
        CustomEvent: class {
            constructor(type) {
                this.type = type;
            }
        },
        localStorage: { getItem: () => 'true' },
        console: { error: () => {} },
        ...(withAuth ? { checkAuthSession: () => {} } : {}),
        getLocalDateKey: () => '2026-11-24',
        getTodayFormattedDate: () => 'SELASA, 24 NOVEMBER 2026',
        renderTable: () => calls.push('renderTable'),
        calculateStatistics: () => calls.push('calculateStatistics'),
        updateHistoryCountBadge: () => calls.push('updateHistoryCountBadge'),
        renderHistoryCards: () => calls.push('renderHistoryCards'),
        updateAnalyticsView: () => calls.push('updateAnalyticsView'),
        updateDynamicYearDropdowns: () => calls.push('updateDynamicYearDropdowns'),
        initAnalyticsView: () => calls.push('initAnalyticsView'),
        switchTab: () => calls.push('switchTab'),
        hideAppLoadingState: () => calls.push('hideAppLoadingState'),
    });

    vm.runInContext(`${stateSource}\n${appSource}`, context, { filename: 'dashboard-bundle.js' });

    return {
        calls,
        loadingStatus,
        resolvePeriod,
        resolveHistory,
        fireSafetyTimeout: () => timers.find((timer) => timer.delay === 30000)?.callback(),
        emitDomReady: () => (domListeners.DOMContentLoaded ?? []).forEach((callback) => callback()),
        emitSessionReady: () => {
            context.window.siperitSessionReady = true;
            (windowListeners['siperit:session-ready'] ?? []).forEach((callback) => callback());
        },
    };
}

const todayPeriod = {
    dateKey: '2026-11-24',
    is_closed: 0,
    db_id: 1,
    categories: [{ name: 'ARM ROLL', trucks: [] }],
};

/**
 * Menguji: dashboard stays behind the skeleton until both database reads finish.
 */
test('dashboard stays behind the skeleton until both database reads finish', async () => {
    const harness = createDashboardHarness();

    harness.emitDomReady();
    await flushAsyncWork();

    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 0);
    assert.equal(harness.calls.filter((call) => call === 'event:siperit:data-ready').length, 0);

    harness.resolvePeriod(todayPeriod);
    await flushAsyncWork();

    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 0);
    assert.equal(harness.calls.filter((call) => call === 'event:siperit:data-ready').length, 0);

    harness.resolveHistory([{ id: 'period_1', title: 'PERIODE 2026-11-23' }]);
    await flushAsyncWork();
    await flushAsyncWork();

    assert.equal(harness.calls.filter((call) => call === 'event:siperit:data-ready').length, 1);
    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 1);
    assert.equal(harness.calls.filter((call) => call === 'initAnalyticsView').length, 1);
    assert.equal(harness.calls.filter((call) => call === 'switchTab').length, 1);

    const readyIndex = harness.calls.indexOf('event:siperit:data-ready');
    const renderIndex = harness.calls.lastIndexOf('renderTable');
    const revealIndex = harness.calls.indexOf('hideAppLoadingState');
    assert.ok(renderIndex > readyIndex);
    assert.ok(revealIndex > renderIndex);
});

/**
 * Menguji: dashboard reveals content once when database sync fails.
 */
test('dashboard reveals content once when database sync fails', async () => {
    const harness = createDashboardHarness();

    harness.emitDomReady();
    harness.resolvePeriod(null);
    harness.resolveHistory([]);
    await flushAsyncWork();
    await flushAsyncWork();

    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 1);
    assert.equal(harness.calls.filter((call) => call === 'event:siperit:data-ready').length, 1);
    assert.ok(harness.calls.includes('renderTable'));
});

/**
 * Menguji: dashboard waits for session confirmation before revealing content.
 */
test('dashboard waits for session confirmation before revealing content', async () => {
    const harness = createDashboardHarness({ withAuth: true });

    harness.emitDomReady();
    harness.resolvePeriod(todayPeriod);
    harness.resolveHistory([]);
    await flushAsyncWork();
    await flushAsyncWork();

    assert.equal(harness.calls.filter((call) => call === 'event:siperit:data-ready').length, 1);
    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 0);

    harness.emitSessionReady();

    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 1);
});

/**
 * Menguji: safety timeout keeps the loader up when data never arrives.
 */
test('safety timeout keeps the loader up when data never arrives', async () => {
    const harness = createDashboardHarness({ withLoader: true });

    harness.emitDomReady();
    await flushAsyncWork();
    harness.fireSafetyTimeout();

    assert.equal(harness.calls.filter((call) => call === 'hideAppLoadingState').length, 0);
    assert.equal(harness.loadingStatus.textContent, 'Koneksi data lambat. Silakan muat ulang halaman.');
});
