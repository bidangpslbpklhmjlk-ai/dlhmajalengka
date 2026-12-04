import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const appSource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/app.js'), 'utf8');

/**
 * Buat elemen tiruan dengan state class yang dipakai modal peringatan.
 */
function createElement() {
    const classes = new Set(['hidden']);
    const attributes = new Map();

    return {
        textContent: '',
        className: '',
        classList: {
            add: (name) => classes.add(name),
            remove: (name) => classes.delete(name),
            contains: (name) => classes.has(name),
            toggle: (name, force) => {
                const active = force === undefined ? !classes.has(name) : !!force;
                if (active) { classes.add(name); } else { classes.delete(name); }
                return active;
            },
        },
        setAttribute: (name, value) => attributes.set(name, value),
        removeAttribute: (name) => attributes.delete(name),
        getAttribute: (name) => attributes.get(name) ?? null,
    };
}

/**
 * Muat app.js ke VM dengan nav dan modal tiruan.
 */
function createNavigationHarness() {
    const warningModal = createElement();
    const elements = new Map([['modal-unsaved-warning', warningModal]]);
    const windowStub = {
        SIPERIT_USER_PAGES: {
            analytics: '/user/dashboard',
            form: '/user/form',
            history: '/user/riwayat',
            monthly: '/user/akumulasi',
        },
        SIPERIT_ACTIVE_PAGE: 'form',
        SIPERIT_AUTH: { id: 1, role: 'user' },
        location: { href: '/user/form', search: '' },
        addEventListener() {},
        setTimeout,
    };
    const context = vm.createContext({
        console: { error() {}, log() {} },
        document: {
            addEventListener() {},
            getElementById: (id) => elements.get(id) || null,
            querySelector: () => null,
        },
        localStorage: { getItem: () => null },
        window: windowStub,
        URLSearchParams,
        setTimeout,
        clearTimeout,
    });

    vm.runInContext(appSource, context, { filename: 'app.js' });

    return { context, windowStub, warningModal };
}

/**
 * Muat app.js dengan halaman Form dan data siap untuk menguji pemulihan ?edit=.
 */
function createEditRestoreHarness() {
    const elements = new Map();
    for (const id of [
        'section-analytics', 'section-form', 'section-history', 'section-monthly',
        'tab-btn-analytics', 'tab-btn-form', 'tab-btn-history', 'tab-btn-monthly',
    ]) {
        elements.set(id, createElement());
    }

    const loadCalls = [];
    let replacedUrl = null;
    const windowStub = {
        SIPERIT_USER_PAGES: {
            analytics: '/user/dashboard',
            form: '/user/form',
            history: '/user/riwayat',
            monthly: '/user/akumulasi',
        },
        SIPERIT_ACTIVE_PAGE: 'form',
        SIPERIT_AUTH: { id: 1, role: 'user' },
        location: {
            href: 'http://localhost/user/form?edit=period_12',
            search: '?edit=period_12',
            pathname: '/user/form',
            hash: '',
        },
        history: {
            replaceState: (_state, _title, url) => {
                replacedUrl = url;
                windowStub.location.href = new URL(url, windowStub.location.href).href;
                windowStub.location.search = new URL(url, windowStub.location.href).search;
            },
        },
        addEventListener() {},
        setTimeout,
    };
    const noop = () => {};
    const context = vm.createContext({
        console: { error() {}, log() {} },
        document: {
            addEventListener() {},
            getElementById: (id) => elements.get(id) || null,
            querySelector: () => null,
        },
        localStorage: { getItem: () => null },
        window: windowStub,
        URLSearchParams,
        URL,
        setTimeout,
        clearTimeout,
        updateDynamicYearDropdowns: noop,
        initAnalyticsView: noop,
        renderTable: noop,
        calculateStatistics: noop,
        updateHistoryCountBadge: noop,
        hideAppLoadingState: noop,
        loadPeriodForEdit: async (id, options) => {
            loadCalls.push({ id, options });
            return true;
        },
    });

    vm.runInContext(appSource, context, { filename: 'app.js' });

    return { context, windowStub, elements, loadCalls, getReplacedUrl: () => replacedUrl };
}

test('navigateToUserPage membawa id edit ke path form', () => {
    const { context, windowStub } = createNavigationHarness();

    windowStub.navigateToUserPage('form', { edit: 'period_12' });

    assert.equal(windowStub.location.href, '/user/form?edit=period_12');
});

test('switchTab saat edit menampilkan peringatan tanpa mengubah alamat', () => {
    const { context, windowStub, warningModal } = createNavigationHarness();
    vm.runInContext('activeEditingPeriodId = "period_99";', context);
    const initialHref = windowStub.location.href;

    windowStub.switchTab('history');

    assert.equal(windowStub.location.href, initialHref);
    assert.equal(warningModal.classList.contains('hidden'), false);
});

test('tautan nav saat edit dicegah dan menampilkan peringatan', () => {
    const { context, windowStub, warningModal } = createNavigationHarness();
    vm.runInContext('activeEditingPeriodId = "period_99";', context);
    const initialHref = windowStub.location.href;
    const eventStub = {
        button: 0,
        defaultPrevented: false,
        metaKey: false,
        ctrlKey: false,
        shiftKey: false,
        altKey: false,
        preventDefault() { eventStub.defaultPrevented = true; },
    };

    const result = windowStub.handleUserPageLink(eventStub, 'history');

    assert.equal(result, false);
    assert.equal(eventStub.defaultPrevented, true);
    assert.equal(windowStub.location.href, initialHref);
    assert.equal(warningModal.classList.contains('hidden'), false);
});

test('tautan Form saat edit juga dicegah karena halaman akan dimuat ulang', () => {
    const { context, windowStub, warningModal } = createNavigationHarness();
    vm.runInContext('activeEditingPeriodId = "period_99";', context);
    const initialHref = windowStub.location.href;
    const eventStub = {
        button: 0,
        defaultPrevented: false,
        metaKey: false,
        ctrlKey: false,
        shiftKey: false,
        altKey: false,
        preventDefault() { eventStub.defaultPrevented = true; },
    };

    const result = windowStub.handleUserPageLink(eventStub, 'form');

    assert.equal(result, false);
    assert.equal(eventStub.defaultPrevented, true);
    assert.equal(windowStub.location.href, initialHref);
    assert.equal(warningModal.classList.contains('hidden'), false);
});

test('?edit= dipulihkan sekali saat inisialisasi dan dibersihkan dari URL', async () => {
    const { context, loadCalls, getReplacedUrl } = createEditRestoreHarness();
    const initializeDashboardView = vm.runInContext('initializeDashboardView', context);

    await initializeDashboardView();

    assert.equal(loadCalls.length, 1);
    assert.equal(loadCalls[0].id, 'period_12');
    assert.equal(loadCalls[0].options.navigate, false);
    assert.equal(getReplacedUrl(), '/user/form');
});

test('?edit= dipertahankan bila mode edit gagal dipulihkan', async () => {
    const harness = createEditRestoreHarness();
    vm.runInContext(`loadPeriodForEdit = async () => false;`, harness.context);
    const initializeDashboardView = vm.runInContext('initializeDashboardView', harness.context);

    await initializeDashboardView();

    assert.equal(harness.getReplacedUrl(), null);
    assert.match(harness.windowStub.location.href, /[?&]edit=period_12/);
});

test('konfirmasi keluar menunggu pemulihan sebelum berpindah halaman', async () => {
    const { context, windowStub } = createNavigationHarness();
    let navigatedAfterRestore = null;
    vm.runInContext(`pendingTabTarget = 'history';`, context);
    vm.runInContext(`restoreCompleted = false;`, context);
    vm.runInContext(`exitEditModeAndRestoreToday = async () => {
        await Promise.resolve();
        restoreCompleted = true;
    };`, context);
    windowStub.navigateToUserPage = (target) => {
        navigatedAfterRestore = { target, restored: vm.runInContext('restoreCompleted', context) };
    };
    const confirmLeaveUnsavedForm = vm.runInContext('confirmLeaveUnsavedForm', context);

    await confirmLeaveUnsavedForm();

    assert.deepEqual(navigatedAfterRestore, { target: 'history', restored: true });
});

test('navigasi aktif memakai aria-current, bukan aria-pressed pada tautan', async () => {
    const { context, elements } = createEditRestoreHarness();
    const initializeDashboardView = vm.runInContext('initializeDashboardView', context);

    await initializeDashboardView();

    assert.equal(elements.get('tab-btn-form').getAttribute('aria-current'), 'page');
    assert.equal(elements.get('tab-btn-form').getAttribute('aria-pressed'), null);
    assert.equal(elements.get('tab-btn-history').getAttribute('aria-current'), null);
});
