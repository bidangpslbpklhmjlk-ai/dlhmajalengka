/**
 * Manajemen master armada & sopir (admin).
 * Endpoint dilindungi session + role admin.
 */
(function () {
    const state = { trucks: [], categories: [], editingId: null, armadaPage: 1, armadaLastPage: 1, armadaTotal: 0 };

    function csrf() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }
    function api(path) {
        const base = window.SIPERIT_ROUTES?.api || '/api';
        return base.replace(/\/$/, '') + '/' + String(path).replace(/^\//, '');
    }
    function escapeHtml(value) {
        return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function fmtDate(v) {
        if (!v) return '-';
        const d = new Date(v);
        if (Number.isNaN(d.getTime())) return escapeHtml(v);
        return d.toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
    }
    function notify(title, message, type) {
        if (typeof showAppToast === 'function') {
            showAppToast({ title: title || 'Notifikasi', message: message || '', type: type || 'info' });
            return;
        }
        if (typeof showCustomAlert === 'function') { showCustomAlert(title, message, [], type || 'success'); return; }
        alert((title ? title + '\n\n' : '') + (message || ''));
    }
    async function apiFetch(path, options = {}) {
        const headers = { 'Content-Type': 'application/json', ...(options.headers || {}) };
        const res = await window.apiFetch(api(path), { ...options, headers });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) { window.location.href = window.SIPERIT_ROUTES?.login || '/login'; throw new Error('Sesi tidak valid. Silakan login kembali.'); }
        if (!res.ok || data.success === false) throw new Error(data.message || 'Permintaan gagal.');
        return data;
    }

    function renderStats(stats) {
        const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val ?? '-'); };
        set('adm-armada-stat-total', stats?.total_trucks ?? 0);
        set('adm-armada-stat-active', stats?.active_trucks ?? 0);
        set('adm-armada-stat-inactive', stats?.inactive_trucks ?? 0);
        set('adm-armada-stat-categories', stats?.total_categories ?? 0);
    }

    function fillCategoryOptions() {
        const filter = document.getElementById('admin-armada-category-filter');
        const modalSelect = document.getElementById('admin-armada-category');
        const cats = state.categories || [];
        if (filter) {
            const current = filter.value;
            filter.innerHTML = '<option value="">Semua Kategori</option>' + cats.map((c) => `<option value="${Number(c.id)}">${escapeHtml(c.name)}</option>`).join('');
            filter.value = current;
        }
        if (modalSelect) {
            const current = modalSelect.value;
            modalSelect.innerHTML = '<option value="">Pilih kategori...</option>' + cats.map((c) => `<option value="${Number(c.id)}">${escapeHtml(c.name)} (Tonase: ${Number(c.tonase_factor || 0).toFixed(2)})</option>`).join('');
            modalSelect.value = current;
        }
    }

    function renderTable() {
        const tbody = document.getElementById('admin-armada-table-body');
        const meta = document.getElementById('admin-armada-meta');
        const prev = document.getElementById('admin-armada-prev');
        const next = document.getElementById('admin-armada-next');
        if (meta) meta.textContent = `Total ${state.armadaTotal} armada · Hal ${state.armadaPage}/${state.armadaLastPage}`;
        if (prev) prev.disabled = state.armadaPage <= 1;
        if (next) next.disabled = state.armadaPage >= state.armadaLastPage;
        if (!tbody) return;
        const rows = Array.isArray(state.trucks) ? state.trucks : [];
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada armada ditemukan.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map((t) => {
            const statusBadge = t.is_active
                ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Aktif</span>'
                : '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Nonaktif</span>';
            const toggleLabel = t.is_active ? 'Nonaktifkan' : 'Aktifkan';
            const toggleClass = t.is_active ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700';
            return `<tr>
                <td class="px-4 py-3">
                    <div class="font-semibold text-slate-900">${escapeHtml(t.nopol || '-')}</div>
                    <div class="text-xs text-slate-500">Sopir: ${escapeHtml(t.sopir || '-')}</div>
                </td>
                <td class="px-4 py-3 text-xs text-slate-700">
                    <div class="font-medium text-slate-800">${escapeHtml(t.category_name || '-')}</div>
                    <div class="text-[11px] text-slate-500">Tonase: ${Number(t.tonase_factor || 0).toFixed(2)}</div>
                </td>
                <td class="px-4 py-3">${statusBadge}</td>
                <td class="px-4 py-3 text-xs text-slate-600">
                    <div>Transaksi: <span class="font-semibold">${Number(t.transactions_count || 0)}</span></div>
                    <div class="text-[11px] text-slate-500">Update: ${fmtDate(t.updated_at)}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700" onclick="viewAdminArmada(${Number(t.id)})">Detail</button>
                        <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700" onclick="editAdminArmada(${Number(t.id)})">Edit</button>
                        <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg ${toggleClass}" onclick="toggleAdminArmadaActive(${Number(t.id)})">${toggleLabel}</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
        if (window.lucide?.createIcons) window.lucide.createIcons();
    }

    async function loadArmada(page = state.armadaPage || 1) {
        try {
            const q = (document.getElementById('admin-armada-search')?.value || '').trim();
            const cat = document.getElementById('admin-armada-category-filter')?.value || '';
            const status = document.getElementById('admin-armada-status-filter')?.value || '';
            const qs = new URLSearchParams({ page: String(page), per_page: '15' });
            if (q) qs.set('q', q);
            if (cat) qs.set('category_id', cat);
            if (status) qs.set('status', status);
            const data = await apiFetch(`admin/armada?${qs.toString()}`);
            state.trucks = Array.isArray(data.trucks) ? data.trucks : [];
            state.categories = Array.isArray(data.categories) ? data.categories : [];
            state.armadaPage = Number(data.pagination?.current_page || 1);
            state.armadaLastPage = Number(data.pagination?.last_page || 1);
            state.armadaTotal = Number(data.pagination?.total || state.trucks.length);
            renderStats(data.stats || {});
            fillCategoryOptions();
            renderTable();
        } catch (err) {
            console.error(err);
            notify('Gagal Memuat', err.message || 'Tidak dapat memuat data armada.', 'error');
        }
    }

    window.openAdminArmadaModal = function (truck) {
        state.editingId = truck?.id || null;
        document.getElementById('admin-armada-modal-title').textContent = state.editingId ? 'Edit Armada' : 'Tambah Armada';
        document.getElementById('admin-armada-id').value = state.editingId || '';
        document.getElementById('admin-armada-nopol').value = truck?.nopol || '';
        document.getElementById('admin-armada-sopir').value = truck?.sopir || '';
        fillCategoryOptions();
        document.getElementById('admin-armada-category').value = truck?.category_id ? String(truck.category_id) : '';
        document.getElementById('admin-armada-active').checked = truck ? !!truck.is_active : true;
        if (typeof toggleModal === 'function') toggleModal('modal-admin-armada', true);
        else document.getElementById('modal-admin-armada')?.classList.remove('hidden');
    };

    window.editAdminArmada = function (id) {
        const truck = state.trucks.find((t) => Number(t.id) === Number(id));
        if (truck) window.openAdminArmadaModal(truck);
    };

    window.toggleAdminArmadaActive = async function (id) {
        const truck = state.trucks.find((t) => Number(t.id) === Number(id));
        if (!truck) return;
        const isDeactivating = !!truck.is_active;
        const txCount = Number(truck.transactions_count || 0);
        const detailsHtml = `<div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-700 space-y-1.5">
            <div><span class="text-slate-500">Nopol:</span> <span class="font-semibold text-slate-900">${escapeHtml(truck.nopol || '-')}</span></div>
            <div><span class="text-slate-500">Sopir:</span> <span class="font-medium text-slate-800">${escapeHtml(truck.sopir || '-')}</span></div>
            <div><span class="text-slate-500">Kategori:</span> <span class="font-medium text-slate-800">${escapeHtml(truck.category_name || '-')}</span></div>
            <div><span class="text-slate-500">Riwayat transaksi:</span> <span class="font-semibold text-slate-800">${txCount}</span></div>
        </div>${isDeactivating ? `<div class="mt-3 ${txCount > 0 ? 'bg-amber-50 border-amber-100 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-700'} border rounded-xl p-3 text-[11px]">
            ${txCount > 0
                ? `<div class="font-bold uppercase tracking-wide text-amber-700 mb-1">Perhatian</div>Armada ini memiliki <b>${txCount} transaksi</b>. Menonaktifkan hanya menyembunyikan dari form input. Riwayat transaksi tetap aman.`
                : 'Armada akan disembunyikan dari form input, tetapi data tetap tersimpan.'}
        </div>` : `<div class="mt-3 bg-emerald-50 border border-emerald-100 rounded-xl p-3 text-[11px] text-emerald-800">Armada akan diaktifkan kembali dan tampil di form input operasional.</div>`}`;

        const result = await window.SiperitDialog.confirm({
            title: isDeactivating ? 'Nonaktifkan Armada' : 'Aktifkan Armada',
            message: isDeactivating
                ? `Anda akan menonaktifkan armada ${truck.nopol}.`
                : `Anda akan mengaktifkan kembali armada ${truck.nopol}.`,
            type: isDeactivating ? 'warning' : 'success',
            detailsHtml,
            confirmText: isDeactivating ? 'Nonaktifkan Armada' : 'Aktifkan Armada',
            cancelText: 'Batal',
        });
        if (!result.confirmed) return;
        try {
            await apiFetch(`admin/armada/${id}/toggle-active`, { method: 'POST', body: JSON.stringify({}) });
            notify(
                isDeactivating ? 'Armada Dinonaktifkan' : 'Armada Diaktifkan',
                `Armada ${truck.nopol} berhasil ${isDeactivating ? 'dinonaktifkan' : 'diaktifkan'}.`,
                'success'
            );
            await loadArmada();
        } catch (err) {
            console.error(err);
            notify('Gagal Mengubah Status', err.message || 'Status armada gagal diubah.', 'error');
        }
    };

    window.handleAdminArmadaSubmit = async function (event) {
        event.preventDefault();
        const id = document.getElementById('admin-armada-id').value;
        const payload = {
            nopol: document.getElementById('admin-armada-nopol').value.trim().toUpperCase(),
            sopir: document.getElementById('admin-armada-sopir').value.trim(),
            category_id: Number(document.getElementById('admin-armada-category').value),
            is_active: document.getElementById('admin-armada-active').checked
        };
        if (!payload.nopol || !payload.sopir || !payload.category_id) {
            notify('Validasi', 'Nopol, sopir, dan kategori wajib diisi.', 'warning');
            return;
        }
        const btn = document.getElementById('admin-armada-submit-btn');
        if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
        try {
            const path = id ? `admin/armada/${id}` : 'admin/armada';
            await apiFetch(path, { method: 'POST', body: JSON.stringify(payload) });
            if (typeof toggleModal === 'function') toggleModal('modal-admin-armada', false);
            else document.getElementById('modal-admin-armada')?.classList.add('hidden');
            notify('Berhasil', id ? 'Data armada berhasil diperbarui.' : 'Armada berhasil ditambahkan.', 'success');
            await loadArmada();
        } catch (err) {
            console.error(err);
            notify('Gagal Menyimpan', err.message || 'Data armada gagal disimpan.', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Simpan'; }
        }
    };

    window.viewAdminArmada = async function (id) {
        const sub = document.getElementById('admin-armada-detail-sub');
        const body = document.getElementById('admin-armada-detail-body');
        if (sub) sub.textContent = 'Memuat detail armada...';
        if (body) body.innerHTML = '<div class="text-sm text-slate-500">Memuat...</div>';
        if (typeof toggleModal === 'function') toggleModal('modal-admin-armada-detail', true);
        else document.getElementById('modal-admin-armada-detail')?.classList.remove('hidden');
        try {
            const data = await apiFetch(`admin/armada/${id}`);
            const t = data.truck || {};
            const u = data.usage || {};
            if (sub) sub.textContent = `${t.nopol || '-'} · ${t.sopir || '-'}`;
            const recent = Array.isArray(data.recent_transactions) ? data.recent_transactions : [];
            body.innerHTML = `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Informasi Armada</p>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Nopol</dt><dd class="font-semibold text-slate-900 text-right">${escapeHtml(t.nopol || '-')}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Sopir</dt><dd class="font-medium text-slate-800 text-right">${escapeHtml(t.sopir || '-')}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Kategori</dt><dd class="font-medium text-slate-800 text-right">${escapeHtml(t.category_name || '-')}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Tonase Factor</dt><dd class="font-medium text-slate-800 text-right">${Number(t.tonase_factor || 0).toFixed(2)}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-right ${t.is_active ? 'text-emerald-600' : 'text-slate-600'}">${t.is_active ? 'Aktif' : 'Nonaktif'}</dd></div>
                        </dl>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Statistik Penggunaan</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Transaksi</div><div class="font-extrabold text-slate-900">${Number(u.total_transaksi || 0)}</div></div>
                            <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Total Rit</div><div class="font-extrabold text-slate-900">${Number(u.total_rit || 0)}</div></div>
                            <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Total Tonase</div><div class="font-extrabold text-slate-900">${Number(u.total_tonase || 0).toFixed(2)}</div></div>
                            <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Terakhir Digunakan</div><div class="font-bold text-slate-800 text-xs">${fmtDate(u.last_used_at)}</div></div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Transaksi Terbaru</p>
                    ${recent.length ? `<div class="overflow-x-auto"><table class="w-full text-xs"><thead class="text-slate-500"><tr><th class="text-left py-2 pr-2">Waktu</th><th class="text-left py-2 pr-2">Periode</th><th class="text-left py-2 pr-2">Petugas</th><th class="text-right py-2 pr-2">Rit</th><th class="text-right py-2">Tonase</th></tr></thead><tbody class="divide-y divide-slate-100">${recent.map((r) => `<tr><td class="py-2 pr-2 text-slate-600">${fmtDate(r.created_at)}</td><td class="py-2 pr-2 text-slate-700">${escapeHtml(r.period_title || r.date_key || '-')}</td><td class="py-2 pr-2 text-slate-600">${escapeHtml(r.user_name || '-')}</td><td class="py-2 pr-2 text-right font-semibold">${Number(r.rit || 0)}</td><td class="py-2 text-right font-semibold">${Number(r.tonase || 0).toFixed(2)}</td></tr>`).join('')}</tbody></table></div>` : '<p class="text-xs text-slate-500">Belum ada transaksi untuk armada ini.</p>'}
                </div>
            `;
        } catch (err) {
            console.error(err);
            if (body) body.innerHTML = `<div class="text-sm text-red-500">${escapeHtml(err.message || 'Gagal memuat detail armada.')}</div>`;
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('admin-armada-search')?.addEventListener('input', () => { clearTimeout(window.__admArmadaTimer); window.__admArmadaTimer = setTimeout(() => loadArmada(1), 300); });
        document.getElementById('admin-armada-category-filter')?.addEventListener('change', () => loadArmada(1));
        document.getElementById('admin-armada-status-filter')?.addEventListener('change', () => loadArmada(1));
        document.getElementById('admin-armada-prev')?.addEventListener('click', () => { if (state.armadaPage > 1) loadArmada(state.armadaPage - 1); });
        document.getElementById('admin-armada-next')?.addEventListener('click', () => { if (state.armadaPage < state.armadaLastPage) loadArmada(state.armadaPage + 1); });
        loadArmada();
    });
})();
