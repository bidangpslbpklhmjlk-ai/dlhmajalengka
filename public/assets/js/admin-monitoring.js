/**
 * Monitoring operasional read-only (admin).
 * Admin dapat melihat periode lintas petugas, tanpa aksi ubah data operasional.
 */
(function () {
    const state = { periods: [], page: 1, lastPage: 1, total: 0 };

    function csrf() { return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''; }
    function api(path) { const base = window.SIPERIT_ROUTES?.api || '/api'; return base.replace(/\/$/, '') + '/' + String(path).replace(/^\//, ''); }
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
        if (typeof showAppToast === 'function') { showAppToast({ title: title || 'Notifikasi', message: message || '', type: type || 'info' }); return; }
        if (typeof showCustomAlert === 'function') { showCustomAlert(title, message, [], type || 'info'); return; }
        console[type === 'error' ? 'error' : 'log'](title, message);
    }
    async function apiFetch(path, options = {}) {
        const headers = { ...(options.body ? { 'Content-Type': 'application/json' } : {}), ...(options.headers || {}) };
        const res = await window.apiFetch(api(path), { ...options, headers });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.success === false) throw new Error(data.message || 'Permintaan gagal.');
        return data;
    }

    function render() {
        const tbody = document.getElementById('adm-mon-table-body');
        const meta = document.getElementById('adm-mon-meta');
        const prev = document.getElementById('adm-mon-prev');
        const next = document.getElementById('adm-mon-next');
        if (meta) meta.textContent = `Total ${state.total} periode · Hal ${state.page}/${state.lastPage}`;
        if (prev) prev.disabled = state.page <= 1;
        if (next) next.disabled = state.page >= state.lastPage;
        if (!tbody) return;
        if (!state.periods.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada data periode untuk filter ini.</td></tr>';
            return;
        }
        tbody.innerHTML = state.periods.map((p) => {
            const statusBadge = p.is_closed
                ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-200 text-slate-700">Tertutup</span>'
                : '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Terbuka</span>';
            const user = p.user || {};
            return `<tr>
                <td class="px-4 py-3">
                    <div class="font-semibold text-slate-900">${escapeHtml(p.title || '-')}</div>
                    <div class="text-xs text-slate-500">${escapeHtml(p.date_key || '-')}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="font-medium text-slate-800">${escapeHtml(user.fullname || '-')}</div>
                    <div class="text-xs text-slate-500">${escapeHtml(user.email || '-')}</div>
                </td>
                <td class="px-4 py-3">${statusBadge}</td>
                <td class="px-4 py-3 text-xs text-slate-600">
                    <div>Transaksi: <span class="font-semibold">${Number(p.transactions_count || 0)}</span></div>
                    <div>Rit: <span class="font-semibold">${Number(p.total_rit || 0)}</span> · Tonase: <span class="font-semibold">${Number(p.total_tonase || 0).toFixed(2)}</span></div>
                </td>
                <td class="px-4 py-3 text-xs text-slate-500">${fmtDate(p.updated_at)}</td>
                <td class="px-4 py-3">
                    <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700" onclick="viewAdminMonitoringPeriod(${Number(p.period_id)})">Detail</button>
                </td>
            </tr>`;
        }).join('');
        if (window.lucide?.createIcons) window.lucide.createIcons();
    }

    async function loadMonitoring(page = state.page || 1) {
        try {
            const q = (document.getElementById('adm-mon-search')?.value || '').trim();
            const qs = new URLSearchParams({ page: String(page), per_page: '15' });
            if (q) qs.set('q', q);
            const data = await apiFetch(`admin/monitoring/periods?${qs.toString()}`);
            state.periods = Array.isArray(data.periods) ? data.periods : [];
            state.page = Number(data.pagination?.current_page || 1);
            state.lastPage = Number(data.pagination?.last_page || 1);
            state.total = Number(data.pagination?.total || state.periods.length);
            render();
        } catch (err) {
            console.error(err);
            notify('Gagal Memuat', err.message || 'Tidak dapat memuat data monitoring.', 'error');
        }
    }

    function renderPeriodDetail(data) {
        const cats = Array.isArray(data.categories) ? data.categories : [];
        let totalTx = 0, totalRit = 0, totalTonase = 0;
        const rows = [];
        cats.forEach((cat) => {
            const trucks = Array.isArray(cat.trucks) ? cat.trucks : [];
            trucks.forEach((t) => {
                const rit = Number(t.rit || 0);
                const tonase = Number(t.tonase || 0);
                totalTx += 1; totalRit += rit; totalTonase += tonase;
                const sources = Array.isArray(t.sources) ? t.sources.filter(Boolean) : [];
                rows.push(`<tr>
                    <td class="px-3 py-2 text-slate-700">${escapeHtml(cat.name || '-')}</td>
                    <td class="px-3 py-2 font-medium text-slate-900">${escapeHtml(t.nopol || '-')}</td>
                    <td class="px-3 py-2 text-slate-600">${escapeHtml(t.sopir || '-')}</td>
                    <td class="px-3 py-2 text-slate-600">${sources.length ? escapeHtml(sources.join(', ')) : '-'}</td>
                    <td class="px-3 py-2 text-right font-semibold">${rit}</td>
                    <td class="px-3 py-2 text-right font-semibold">${tonase.toFixed(2)}</td>
                </tr>`);
            });
        });
        const userLine = data.user_name ? `${escapeHtml(data.user_name)} (${escapeHtml(data.user_email || '-')})` : '-';
        return `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Informasi Periode</p>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Judul</dt><dd class="font-semibold text-slate-900 text-right">${escapeHtml(data.title || '-')}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Tanggal</dt><dd class="font-medium text-slate-800 text-right">${escapeHtml(data.dateKey || '-')}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Petugas</dt><dd class="font-medium text-slate-800 text-right">${userLine}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-right ${Number(data.is_closed) ? 'text-slate-700' : 'text-emerald-600'}">${Number(data.is_closed) ? 'Tertutup' : 'Terbuka'}</dd></div>
                    </dl>
                </div>
                <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Ringkasan</p>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Transaksi</div><div class="font-extrabold text-slate-900">${totalTx}</div></div>
                        <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Total Rit</div><div class="font-extrabold text-slate-900">${totalRit}</div></div>
                        <div class="bg-white rounded-lg p-3 border border-slate-100"><div class="text-[11px] text-slate-500">Total Tonase</div><div class="font-extrabold text-slate-900">${totalTonase.toFixed(2)}</div></div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3">Disimpan: ${fmtDate(data.savedAt)} · Update: ${fmtDate(data.updatedAt)}</p>
                </div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-4">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Rincian Transaksi</p>
                ${rows.length ? `<div class="overflow-x-auto"><table class="w-full text-xs"><thead class="text-slate-500 bg-slate-50"><tr><th class="text-left px-3 py-2">Kategori</th><th class="text-left px-3 py-2">Nopol</th><th class="text-left px-3 py-2">Sopir</th><th class="text-left px-3 py-2">Sumber</th><th class="text-right px-3 py-2">Rit</th><th class="text-right px-3 py-2">Tonase</th></tr></thead><tbody class="divide-y divide-slate-100">${rows.join('')}</tbody></table></div>` : '<p class="text-xs text-slate-500">Tidak ada transaksi pada periode ini.</p>'}
            </div>`;
    }

    window.viewAdminMonitoringPeriod = async function (periodId) {
        const sub = document.getElementById('adm-mon-detail-sub');
        const body = document.getElementById('adm-mon-detail-body');
        if (sub) sub.textContent = 'Memuat detail periode...';
        if (body) body.innerHTML = '<div class="text-sm text-slate-500">Memuat...</div>';
        if (typeof toggleModal === 'function') toggleModal('modal-admin-monitoring-detail', true);
        else document.getElementById('modal-admin-monitoring-detail')?.classList.remove('hidden');
        try {
            const data = await apiFetch(`periode?period_id=${encodeURIComponent(periodId)}`);
            const period = data.data || {};
            if (sub) sub.textContent = `${period.title || '-'} · ${period.user_name || 'Petugas'}`;
            if (body) body.innerHTML = renderPeriodDetail(period);
            if (window.lucide?.createIcons) window.lucide.createIcons();
        } catch (err) {
            console.error(err);
            if (body) body.innerHTML = `<div class="text-sm text-red-500">${escapeHtml(err.message || 'Gagal memuat detail periode.')}</div>`;
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('adm-mon-search')?.addEventListener('input', () => { clearTimeout(window.__admMonTimer); window.__admMonTimer = setTimeout(() => loadMonitoring(1), 300); });
        document.getElementById('adm-mon-prev')?.addEventListener('click', () => { if (state.page > 1) loadMonitoring(state.page - 1); });
        document.getElementById('adm-mon-next')?.addEventListener('click', () => { if (state.page < state.lastPage) loadMonitoring(state.page + 1); });
        loadMonitoring();
    });
})();
