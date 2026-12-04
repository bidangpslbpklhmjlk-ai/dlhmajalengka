import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const utilsSource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/utils.js'), 'utf8');
const monthlySource = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/monthly.js'), 'utf8');

/**
 * Buat harness akumulasi bulanan dengan DOM tiruan untuk pengujian render.
 */
function createMonthlyHarness(periods) {
    const elements = {
        'monthly-table-container': { innerHTML: '' },
        'monthly-filter-year': { value: '2026' },
        'monthly-year-badge': { innerText: '' },
        'sub-btn-monthly-rit': { className: '' },
        'sub-btn-monthly-ton': { className: '' },
        'monthly-view-title': { innerHTML: '' },
    };

    const context = vm.createContext({
        window: {},
        document: { getElementById: (id) => elements[id] ?? null },
        savedPeriodsList: periods,
        alert: () => {},
        showToast: () => {},
    });

    vm.runInContext(`${utilsSource}\n${monthlySource}`, context, { filename: 'monthly-bundle.js' });

    return {
        context,
        elements,
        render: () => context.renderMonthlyTable(),
        switchMode: (mode) => context.switchMonthlySubTab(mode),
    };
}

/**
 * Buat data periode uji untuk akumulasi bulanan.
 */
function period(title, trucks) {
    return { id: title, title, categories: [{ name: 'ARM ROLL', trucks }] };
}

/**
 * Buat data truk uji untuk akumulasi bulanan.
 */
function truck(nopol, sopir, rit, sources) {
    return { nopol, sopir, rit, tonase: rit * 2.5, sources };
}

/**
 * Buat kumpulan periode contoh untuk menguji filter akumulasi.
 */
function periods() {
    return [
        period('SENIN 05 JANUARI 2026', [
            truck('A 1234 AA', 'SA', 2, ['TPA']),
            truck('S 0001 SS', 'SS', 0, ['TPA']),
            truck('C 0000 CC', 'SC', 0, ['']),
        ]),
        period('KAMIS 05 FEBRUARI 2026', [
            truck('B 5678 BB', 'SB', 1, ['TPA']),
        ]),
        period('SENIN 06 JANUARI 2025', [
            truck('O 9999 OO', 'SO', 5, ['TPA']),
        ]),
    ];
}

/**
 * Ambil daftar nopol|sopir yang dirender dari HTML tabel bulanan.
 */
function renderedTrucks(html) {
    const matches = html.match(/<div>([A-Z0-9 ]+)<\/div>\s*<div class="text-\[10px\][^>]*>([A-Z]+)<\/div>/g) ?? [];
    return matches.map(match => {
        const [, nopol, sopir] = match.match(/<div>([A-Z0-9 ]+)<\/div>\s*<div class="text-\[10px\][^>]*>([A-Z]+)<\/div>/);
        return `${nopol}|${sopir}`;
    });
}

/**
 * Menguji: akumulasi menyertakan armada dengan sumber ritasi meski rit bernilai 0 pada tahun terpilih.
 */
test('akumulasi menyertakan armada dengan sumber ritasi meski rit bernilai 0 pada tahun terpilih', () => {
    const harness = createMonthlyHarness(periods());

    harness.render();

    const rows = renderedTrucks(harness.elements['monthly-table-container'].innerHTML);
    assert.ok(rows.includes('S 0001 SS|SS'), 'armada dengan sumber sampah tetap ditampilkan');
    assert.ok(!rows.includes('C 0000 CC|SC'), 'armada tanpa pencatatan tetap dikecualikan');
});

/**
 * Menguji: akumulasi mengecualikan armada tanpa pencatatan di tahun terpilih dan mengikuti perubahan tahun.
 */
test('akumulasi mengecualikan armada tanpa pencatatan di tahun terpilih dan mengikuti perubahan tahun', () => {
    const harness = createMonthlyHarness(periods());

    harness.render();
    let rows = renderedTrucks(harness.elements['monthly-table-container'].innerHTML);
    assert.deepEqual(rows, ['A 1234 AA|SA', 'B 5678 BB|SB', 'S 0001 SS|SS']);

    harness.elements['monthly-filter-year'].value = '2025';
    harness.render();
    rows = renderedTrucks(harness.elements['monthly-table-container'].innerHTML);
    assert.deepEqual(rows, ['O 9999 OO|SO']);
});

/**
 * Menguji: mode rit dan tonase memakai daftar armada yang sama.
 */
test('mode rit dan tonase memakai daftar armada yang sama', () => {
    const harness = createMonthlyHarness(periods());

    harness.render();
    const ritRows = renderedTrucks(harness.elements['monthly-table-container'].innerHTML);

    harness.switchMode('ton');
    const tonRows = renderedTrucks(harness.elements['monthly-table-container'].innerHTML);

    assert.deepEqual(tonRows, ritRows);
});
