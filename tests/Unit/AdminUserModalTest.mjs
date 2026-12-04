import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import vm from 'node:vm';

const repositoryRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const source = fs.readFileSync(path.join(repositoryRoot, 'public/assets/js/admin-users.js'), 'utf8');

/**
 * Buat elemen DOM tiruan dengan state class dan atribut yang dipakai modal akun.
 */
function createElement() {
    const classes = new Set();

    return {
        value: '',
        type: '',
        required: false,
        disabled: false,
        textContent: '',
        focus() {},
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
        setAttribute(name, value) { this[name] = value; },
        addEventListener() {},
    };
}

/**
 * Muat admin-users.js ke VM dengan DOM tiruan dan kembalikan akses modalnya.
 */
function createModalHarness({ authId = 1, fetchUser = null } = {}) {
    const ids = [
        'admin-user-modal-title', 'admin-user-id', 'admin-user-fullname',
        'admin-user-email', 'admin-user-phone', 'admin-user-role',
        'admin-user-password', 'admin-user-password-confirmation',
        'eye-admin-user-password', 'eye-admin-user-password-confirmation',
        'admin-user-password-hint', 'admin-user-password-confirm-hint',
        'modal-admin-user',
    ];
    const elements = new Map(ids.map((id) => [id, createElement()]));
    const wrappers = [createElement(), createElement()];
    const modalDescription = createElement();
    const modalCalls = [];
    const apiCalls = [];
    const toasts = [];
    const windowStub = {
        SIPERIT_AUTH: { id: authId },
        SIPERIT_ROUTES: { api: '/api', login: '/login' },
        location: { href: '' },
        apiFetch: async (url, options) => {
            apiCalls.push({ url, options });

            return {
                ok: true,
                status: 200,
                json: async () => url.endsWith('/admin/users/7') && fetchUser
                    ? { user: fetchUser }
                    : { success: true, message: 'Tersimpan.', users: [], pagination: {}, dashboard: {} },
            };
        },
    };

    const context = vm.createContext({
        console: { error() {}, log() {} },
        alert() {},
        document: {
            addEventListener() {},
            getElementById: (id) => elements.get(id) || null,
            querySelector: (selector) => selector.includes('modal-admin-user p') ? modalDescription : null,
            querySelectorAll: (selector) => selector === '.admin-user-extra-field' ? wrappers : [],
        },
        window: windowStub,
        toggleModal: (id, open) => modalCalls.push([id, open]),
        showAppToast: (toast) => toasts.push(toast),
        URLSearchParams,
        setTimeout,
        clearTimeout,
    });

    vm.runInContext(source, context, { filename: 'admin-users.js' });

    return {
        open: windowStub.openAdminUserModal,
        changePassword: windowStub.changePasswordAdminUser,
        submit: windowStub.handleAdminUserSubmit,
        elements,
        wrappers,
        modalDescription,
        modalCalls,
        apiCalls,
        toasts,
    };
}

test('Tambah Akun menonaktifkan field profil wajib yang tersembunyi', () => {
    const harness = createModalHarness();

    harness.open();

    assert.ok(harness.wrappers.every((wrapper) => wrapper.classList.contains('hidden')));
    for (const id of ['admin-user-fullname', 'admin-user-phone', 'admin-user-role']) {
        assert.equal(harness.elements.get(id).disabled, true, `${id} harus disabled agar tidak memblokir submit`);
    }
    assert.equal(harness.elements.get('admin-user-email').disabled, false);
    assert.equal(harness.elements.get('admin-user-password').required, true);
    assert.equal(
        harness.modalDescription.textContent,
        'Masukkan email dan kata sandi. Data profil dapat dilengkapi setelah login.',
    );
});

test('Edit Akun menampilkan dan mengaktifkan kembali seluruh field profil', () => {
    const harness = createModalHarness();

    harness.open({ id: 7, fullname: 'USER UJI', email: 'user@uji.test', phone: '0812', role: 'user' });

    assert.ok(harness.wrappers.every((wrapper) => !wrapper.classList.contains('hidden')));
    for (const id of ['admin-user-fullname', 'admin-user-email', 'admin-user-phone', 'admin-user-role']) {
        assert.equal(harness.elements.get(id).disabled, false, `${id} harus dapat diubah saat edit`);
    }
    assert.equal(harness.elements.get('admin-user-fullname').value, 'USER UJI');
    assert.equal(harness.modalDescription.textContent, 'Isi data akun dengan lengkap dan aman.');
});

test('Akun sendiri tetap hanya mengubah kata sandi', () => {
    const harness = createModalHarness();

    harness.open({ id: 1, fullname: 'ADMIN UJI', email: 'admin@uji.test', phone: '0812', role: 'admin' });

    for (const id of ['admin-user-fullname', 'admin-user-email', 'admin-user-phone', 'admin-user-role']) {
        assert.equal(harness.elements.get(id).disabled, true, `${id} harus terkunci untuk akun sendiri`);
    }
    assert.equal(harness.elements.get('admin-user-password').required, true);
});

test('Ubah Kata Sandi pengguna lain mengunci field profil dan mewajibkan kata sandi', async () => {
    const harness = createModalHarness({
        fetchUser: { id: 7, fullname: 'USER UJI', email: 'user@uji.test', phone: '0812', role: 'user' },
    });

    await harness.changePassword(7);

    assert.ok(harness.wrappers.every((wrapper) => !wrapper.classList.contains('hidden')));
    for (const id of ['admin-user-fullname', 'admin-user-email', 'admin-user-phone', 'admin-user-role']) {
        assert.equal(harness.elements.get(id).disabled, true, `${id} harus terkunci pada mode kata sandi`);
    }
    assert.equal(harness.elements.get('admin-user-fullname').value, 'USER UJI');
    assert.equal(harness.elements.get('admin-user-password').required, true);
    assert.equal(harness.elements.get('admin-user-password-confirmation').required, true);
    assert.equal(harness.elements.get('admin-user-password-hint').textContent, '(wajib untuk mengubah kata sandi pengguna)');
    assert.equal(harness.elements.get('admin-user-password-confirm-hint').textContent, '(wajib, ketik ulang kata sandi baru)');
    assert.equal(harness.elements.get('admin-user-modal-title').textContent, 'Ubah Kata Sandi Pengguna');
    assert.equal(
        harness.modalDescription.textContent,
        'Hanya kata sandi yang dapat diubah. Data profil pengguna tetap tidak diubah.',
    );
});

test('Simpan mode kata sandi saja mengirim kata sandi beserta penanda tanpa profil', async () => {
    const harness = createModalHarness({
        fetchUser: { id: 7, fullname: 'Belum diisi', email: 'user@uji.test', phone: '', role: 'user' },
    });

    await harness.changePassword(7);
    harness.elements.get('admin-user-password').value = 'RahasiaBaru123!';
    harness.elements.get('admin-user-password-confirmation').value = 'RahasiaBaru123!';

    await harness.submit({ preventDefault() {} });

    const updateCall = harness.apiCalls.find(
        (call) => call.url.endsWith('/admin/users/7') && call.options?.method === 'POST',
    );
    assert.ok(updateCall, 'Permintaan pembaruan pengguna tidak ditemukan.');
    assert.deepEqual(JSON.parse(updateCall.options.body), {
        password: 'RahasiaBaru123!',
        password_confirmation: 'RahasiaBaru123!',
        password_only: true,
    });
});

test('Mode kata sandi saja menolak simpan tanpa kata sandi baru', async () => {
    const harness = createModalHarness({
        fetchUser: { id: 7, fullname: 'USER UJI', email: 'user@uji.test', phone: '0812', role: 'user' },
    });

    await harness.changePassword(7);
    await harness.submit({ preventDefault() {} });

    const updateCalls = harness.apiCalls.filter(
        (call) => call.url.endsWith('/admin/users/7') && call.options?.method === 'POST',
    );
    assert.equal(updateCalls.length, 0);
    assert.deepEqual(JSON.parse(JSON.stringify(harness.toasts)), [{
        title: 'Validasi',
        message: 'Kata sandi baru wajib diisi.',
        type: 'warning',
    }]);
});
