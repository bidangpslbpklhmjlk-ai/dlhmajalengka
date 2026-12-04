/**
 * Manajemen akun dan monitoring pengguna (admin).
 * Endpoint dilindungi session + role admin.
 */
(function () {
    const state = { users: [], editingId: null, editingSelf: false, passwordOnly: false, dashboard: null, attentionOpen: null, resetRequests: [], resetPending: 0, auditLogs: [], auditPage: 1, auditLastPage: 1, auditTotal: 0, usersPage: 1, usersLastPage: 1, usersTotal: 0 };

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

    function attentionDetailList(rows, emptyText) {
        if (!rows.length) return `<p class="text-xs text-slate-500">${escapeHtml(emptyText)}</p>`;
        const shown = rows.slice(0, 5);
        const more = rows.length - shown.length;
        return `<div class="space-y-2">${shown.map((r) => `<div class="rounded-lg bg-slate-50 border border-slate-100 p-2.5">
            <div class="flex items-start justify-between gap-2"><div class="min-w-0"><div class="text-xs font-semibold text-slate-800 truncate">${r.title}</div>${r.subtitle ? `<div class="text-[11px] text-slate-500 truncate">${r.subtitle}</div>` : ''}</div>${r.badge || ''}</div>
            ${r.meta ? `<div class="text-[11px] text-slate-500 mt-1">${r.meta}</div>` : ''}
            ${r.action || ''}
        </div>`).join('')}${more > 0 ? `<p class="text-[11px] text-slate-500">Dan ${more} item lainnya.</p>` : ''}</div>`;
    }

    function buildAttentionItems(d, s) {
        const items = [];
        const nowMs = Date.now();
        const dayMs = 24 * 60 * 60 * 1000;
        const attn = d.attention || {};
        const disabledUsers = Array.isArray(attn.disabled_users) ? attn.disabled_users : (state.users || []).filter((u) => !!u.is_disabled);
        if (disabledUsers.length > 0) {
            items.push({
                id: 'disabled-users', label: 'Akun dinonaktifkan', count: Number(s.disabled_users ?? disabledUsers.length),
                bg: 'bg-red-50', border: 'border-red-100', text: 'text-red-800', muted: 'text-red-600', countClass: 'text-red-700',
                detailHtml: attentionDetailList(disabledUsers.map((u) => ({
                    title: escapeHtml(u.fullname || '-'),
                    subtitle: `${escapeHtml(u.email || '-')} · ${u.role === 'admin' ? 'Admin' : 'Petugas'}`,
                    badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-700">Dinonaktifkan</span>',
                    meta: `Dinonaktifkan: ${fmtDate(u.disabled_at)} · Login terakhir: ${fmtDate(u.last_login_at)}`,
                    action: `<div class="mt-2"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(u.id)})">Detail User</button></div>`
                })), 'Tidak ada akun dinonaktifkan.')
            });
        }

        const longInactiveUsers = Array.isArray(attn.long_inactive_users) ? attn.long_inactive_users : (state.users || []).filter((u) => {
            if (u.is_disabled) return false;
            const t = u.last_login_at ? new Date(u.last_login_at).getTime() : NaN;
            return !Number.isNaN(t) && (nowMs - t) > (30 * dayMs);
        });
        if (longInactiveUsers.length > 0) {
            items.push({
                id: 'long-inactive', label: 'Tidak login > 30 hari', count: longInactiveUsers.length,
                bg: 'bg-orange-50', border: 'border-orange-100', text: 'text-orange-800', muted: 'text-orange-600', countClass: 'text-orange-700',
                detailHtml: attentionDetailList(longInactiveUsers.map((u) => ({
                    title: escapeHtml(u.fullname || '-'),
                    subtitle: `${escapeHtml(u.email || '-')} · ${u.role === 'admin' ? 'Admin' : 'Petugas'}`,
                    badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 text-orange-700">Inaktif Lama</span>',
                    meta: `Login terakhir: ${fmtDate(u.last_login_at)} · Aktivitas sesi: ${fmtDate(u.last_active_at)}`,
                    action: `<div class="mt-2"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(u.id)})">Detail User</button></div>`
                })), 'Tidak ada akun inaktif lama.')
            });
        }

        const overdueResetRequests = (state.resetRequests || []).filter((r) => {
            if (r.status !== 'pending') return false;
            const t = r.created_at ? new Date(r.created_at).getTime() : NaN;
            return !Number.isNaN(t) && (nowMs - t) > (3 * dayMs);
        });
        if (overdueResetRequests.length > 0) {
            items.push({
                id: 'reset-overdue', label: 'Permintaan reset kata sandi terlambat (>3 hari)', count: overdueResetRequests.length,
                bg: 'bg-rose-50', border: 'border-rose-100', text: 'text-rose-800', muted: 'text-rose-600', countClass: 'text-rose-700',
                detailHtml: attentionDetailList(overdueResetRequests.map((r) => ({
                    title: escapeHtml(r.email || '-'),
                    subtitle: r.user ? `Akun: ${escapeHtml(r.user.fullname || '-')}` : 'Akun tidak ditemukan',
                    badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Overdue</span>',
                    meta: `Diminta: ${fmtDate(r.created_at)}`,
                    action: `<div class="mt-2 flex flex-wrap gap-1.5"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700" onclick="processResetRequest(${Number(r.id)})">Proses</button><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-slate-100 border border-slate-200 hover:bg-slate-200 text-slate-700" onclick="rejectResetRequest(${Number(r.id)})">Tolak</button></div>`
                })), 'Tidak ada permintaan overdue.')
            });
        }

        const neverLoginUsers = Array.isArray(attn.never_login_users) ? attn.never_login_users : (state.users || []).filter((u) => !u.last_login_at);
        if (neverLoginUsers.length > 0) {
            items.push({
                id: 'never-login', label: 'Belum pernah login', count: Number(s.never_logged_in ?? neverLoginUsers.length),
                bg: 'bg-amber-50', border: 'border-amber-100', text: 'text-amber-800', muted: 'text-amber-600', countClass: 'text-amber-700',
                detailHtml: attentionDetailList(neverLoginUsers.map((u) => ({
                    title: escapeHtml(u.fullname || '-'),
                    subtitle: `${escapeHtml(u.email || '-')} · ${escapeHtml(u.phone || '-')}`,
                    badge: `<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold ${u.role === 'admin' ? 'bg-blue-100 text-blue-700' : 'bg-slate-200 text-slate-700'}">${u.role === 'admin' ? 'Admin' : 'Petugas'}</span>`,
                    meta: `Dibuat: ${fmtDate(u.created_at)} · Status: <span class="text-amber-600 font-medium">Belum pernah login</span>`,
                    action: `<div class="mt-2"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(u.id)})">Detail User</button></div>`
                })), 'Tidak ada akun.')
            });
        }

        if (Number(state.resetPending || 0) > 0) {
            const pendingReqs = (state.resetRequests || []).filter((r) => r.status === 'pending');
            items.push({
                id: 'reset-requests', label: 'Permintaan reset password', count: Number(state.resetPending || 0),
                bg: 'bg-rose-50', border: 'border-rose-100', text: 'text-rose-800', muted: 'text-rose-600', countClass: 'text-rose-700',
                detailHtml: attentionDetailList(pendingReqs.map((r) => ({
                    title: escapeHtml(r.email || '-'),
                    subtitle: r.user ? `Akun: ${escapeHtml(r.user.fullname || '-')} (${escapeHtml(r.user.email || '-')})` : 'Akun tidak ditemukan / belum cocok',
                    badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Menunggu</span>',
                    meta: `Diminta: ${fmtDate(r.created_at)}${r.phone ? ` · Tel: ${escapeHtml(r.phone)}` : ''}${r.note ? `<br>Catatan: ${escapeHtml(r.note)}` : ''}`,
                    action: `<div class="mt-2 flex flex-wrap gap-1.5">${r.user ? `<button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(r.user.id)})">Detail User</button>` : ''}<button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700" onclick="processResetRequest(${Number(r.id)})">Tandai Diproses</button><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-slate-100 border border-slate-200 hover:bg-slate-200 text-slate-700" onclick="rejectResetRequest(${Number(r.id)})">Tolak</button></div>`
                })), 'Tidak ada permintaan pending.')
            });
        }

        const openItems = Array.isArray(d.open_period_items) ? d.open_period_items : [];
        if (Number(s.open_periods || 0) > 0) {
            items.push({
                id: 'open-periods', label: 'Periode masih terbuka', count: Number(s.open_periods || 0),
                bg: 'bg-blue-50', border: 'border-blue-100', text: 'text-blue-800', muted: 'text-blue-600', countClass: 'text-blue-700',
                detailHtml: attentionDetailList(openItems.map((p) => ({
                    title: escapeHtml(p.title || `Periode ${p.date_key || '-'}`),
                    subtitle: `${escapeHtml(p.user_name || 'User #' + p.user_id)} · ${escapeHtml(p.date_key || '-')}`,
                    badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">Terbuka</span>',
                    meta: `Rit: ${Number(p.total_rit || 0)} · Tonase: ${Number(p.total_tonase || 0).toFixed(2)} · Tx: ${Number(p.transactions_count || 0)} · Update: ${fmtDate(p.updated_at)}`,
                    action: `<div class="mt-2"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(p.user_id)})">Detail Petugas</button></div>`
                })), 'Data periode terbuka tidak tersedia.')
            });
        }

        if (Number(s.today_periods || 0) === 0) {
            const today = d.today_date || '';
            const ownerIds = new Set((Array.isArray(d.today_period_user_ids) ? d.today_period_user_ids : []).map(Number));
            const petugasRecap = Array.isArray(d.petugas_recap) ? d.petugas_recap : [];
            const missingPetugas = petugasRecap.filter((u) => !ownerIds.has(Number(u.id)));
            const detailRows = missingPetugas.length ? missingPetugas.map((u) => ({
                title: escapeHtml(u.fullname || '-'),
                subtitle: escapeHtml(u.email || '-'),
                badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">Belum input hari ini</span>',
                meta: `Login terakhir: ${fmtDate(u.last_login_at)} · Aktivitas: ${fmtDate(u.last_active_at)}`,
                action: `<div class="mt-2"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(u.id)})">Detail User</button></div>`
            })) : [];
            items.push({
                id: 'no-today', label: 'Belum ada periode hari ini', count: Number(s.today_periods || 0),
                bg: 'bg-slate-100', border: 'border-slate-200', text: 'text-slate-700', muted: 'text-slate-500', countClass: 'text-slate-700',
                detailHtml: `<p class="text-xs text-slate-600 mb-2">Tanggal: <span class="font-semibold">${escapeHtml(today || '-')}</span>. Belum ada periode pencatatan yang dibuat hari ini.</p>${detailRows.length ? `<p class="text-[11px] font-semibold text-slate-500 mb-2">Petugas yang belum membuat periode hari ini:</p>${attentionDetailList(detailRows, '')}` : '<p class="text-xs text-emerald-700">Semua petugas sudah memiliki periode hari ini atau tidak ada petugas terdaftar.</p>'}`
            });
        }

        const inactivePetugas = Array.isArray(attn.inactive_session_users) ? attn.inactive_session_users : (state.users || []).filter((u) => u.role === 'user' && !u.is_active);
        if (inactivePetugas.length > 0) {
            items.push({
                id: 'inactive-petugas', label: 'Petugas tidak aktif (sesi)', count: inactivePetugas.length,
                bg: 'bg-slate-100', border: 'border-slate-200', text: 'text-slate-700', muted: 'text-slate-500', countClass: 'text-slate-700',
                detailHtml: attentionDetailList(inactivePetugas.map((u) => ({
                    title: escapeHtml(u.fullname || '-'),
                    subtitle: escapeHtml(u.email || '-'),
                    badge: '<span class="shrink-0 inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">Tidak Aktif</span>',
                    meta: `Login: ${fmtDate(u.last_login_at)} · Aktivitas sesi: ${fmtDate(u.last_active_at)} · Pencatatan terakhir: ${fmtDate(u.stats?.last_period_at)}`,
                    action: `<div class="mt-2"><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-md bg-white border border-slate-200 hover:bg-slate-100 text-slate-700" onclick="viewAdminUser(${Number(u.id)})">Detail User</button></div>`
                })), 'Tidak ada petugas tidak aktif.')
            });
        }

        return items;
    }

    window.toggleAdminAttention = function (id) {
        state.attentionOpen = state.attentionOpen === id ? null : id;
        renderDashboard();
    };

    function renderDashboard() {
        const d = state.dashboard;
        if (!d) return;
        const s = d.stats || {};
        const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = String(val ?? '-'); };
        set('adm-stat-total', s.total_users ?? 0);
        set('adm-stat-admin', s.admin_users ?? 0);
        set('adm-stat-petugas', s.petugas_users ?? 0);
        set('adm-stat-active', s.active_users ?? 0);
        set('adm-stat-inactive', s.inactive_users ?? 0);
        set('adm-stat-disabled', s.disabled_users ?? 0);
        set('adm-stat-never-login', s.never_logged_in ?? 0);
        set('adm-stat-periods', s.total_periods ?? 0);
        set('adm-stat-open-periods', s.open_periods ?? 0);
        set('adm-stat-today-periods', s.today_periods ?? 0);
        set('adm-stat-ritasi', s.total_rit ?? s.total_transactions ?? 0);
        set('adm-stat-tonase', Number(s.total_tonase ?? 0).toFixed(2));

        const box = document.getElementById('admin-recent-activity');
        if (box) {
            const txs = Array.isArray(d.recent_transactions) ? d.recent_transactions : [];
            box.innerHTML = txs.length ? txs.slice(0, 5).map((tx) => {
                const user = tx.user || {};
                const period = tx.period || {};
                const sources = Array.isArray(tx.sources) ? tx.sources.filter(Boolean) : [];
                const sourceText = sources.length ? escapeHtml(sources.join(', ')) : '-';
                const periodText = [period.date_key, period.title].filter(Boolean).map((v) => escapeHtml(v)).join(' · ') || '-';
                return `
                <div class="border border-slate-100 rounded-xl p-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-semibold text-slate-800 text-xs">${escapeHtml(user.fullname || 'User')}</div>
                        <span class="text-[10px] text-slate-500">${fmtDate(tx.created_at)}</span>
                    </div>
                    <div class="text-[11px] text-slate-600 mt-1">${escapeHtml(tx.nopol || '-')} · Sopir: ${escapeHtml(tx.sopir || '-')}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Periode: ${periodText}</div>
                    <div class="text-[11px] text-slate-500 mt-1">Sumber: ${sourceText}</div>
                    <div class="text-[11px] text-slate-700 mt-1 font-medium">Rit: ${Number(tx.rit || 0)} · Tonase: ${Number(tx.tonase || 0).toFixed(2)}</div>
                </div>`;
            }).join('') : '<p class="text-slate-500">Belum ada aktivitas transaksi.</p>';
        }

        const att = document.getElementById('admin-attention');
        if (att) {
            const attentionItems = buildAttentionItems(d, s);
            if (!attentionItems.length) {
                state.attentionOpen = null;
                att.innerHTML = '<div class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">Tidak ada item yang perlu perhatian saat ini.</div>';
            } else {
                if (state.attentionOpen && !attentionItems.some((i) => i.id === state.attentionOpen)) state.attentionOpen = null;
                att.innerHTML = attentionItems.map((item) => {
                    const open = state.attentionOpen === item.id;
                    return `<div class="rounded-lg border ${item.border} overflow-hidden">
                        <button type="button" class="w-full flex items-center justify-between gap-2 px-3 py-2 text-xs ${item.bg} hover:brightness-[0.98] transition" onclick="toggleAdminAttention('${item.id}')">
                            <span class="flex items-center gap-2 text-left"><span class="${item.text}">${item.label}</span><span class="text-[10px] ${item.muted}">${open ? 'Sembunyikan' : 'Lihat detail'}</span></span>
                            <span class="flex items-center gap-2"><span class="font-bold ${item.countClass}">${item.count}</span><i data-lucide="${open ? 'chevron-up' : 'chevron-down'}" class="w-3.5 h-3.5 ${item.muted}"></i></span>
                        </button>
                        ${open ? `<div class="px-3 py-2 bg-white border-t ${item.border}">${item.detailHtml}</div>` : ''}
                    </div>`;
                }).join('');
                if (window.lucide?.createIcons) window.lucide.createIcons();
            }
        }

        const recapBody = document.getElementById('admin-petugas-recap-body');
        if (recapBody) {
            const recaps = Array.isArray(d.petugas_recap) ? d.petugas_recap : [];
            recapBody.innerHTML = recaps.length ? recaps.map((r) => {
                const activeBadge = r.is_active
                    ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Tidak Aktif</span>';
                const last = r.last_period_at || r.last_active_at || r.last_login_at;
                return `<tr>
                    <td class="px-4 py-3"><div class="font-semibold text-slate-900">${escapeHtml(r.fullname || '-')}</div><div class="text-xs text-slate-500">${escapeHtml(r.email || '-')}</div></td>
                    <td class="px-4 py-3">${activeBadge}</td>
                    <td class="px-4 py-3 text-xs text-slate-700">${Number(r.periods_count || 0)}</td>
                    <td class="px-4 py-3 text-xs text-slate-700">${Number(r.total_rit || 0)}</td>
                    <td class="px-4 py-3 text-xs text-slate-700">${Number(r.total_tonase || 0).toFixed(2)}</td>
                    <td class="px-4 py-3 text-xs text-slate-500">${fmtDate(last)}</td>
                </tr>`;
            }).join('') : '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data petugas.</td></tr>';
        }
    }

    function renderUsers() {
        const tbody = document.getElementById('admin-users-table-body');
        const meta = document.getElementById('admin-users-meta');
        const prev = document.getElementById('admin-users-prev');
        const next = document.getElementById('admin-users-next');
        if (meta) meta.textContent = `Total ${state.usersTotal} pengguna · Hal ${state.usersPage}/${state.usersLastPage}`;
        if (prev) prev.disabled = state.usersPage <= 1;
        if (next) next.disabled = state.usersPage >= state.usersLastPage;
        if (!tbody) return;
        const users = Array.isArray(state.users) ? state.users : [];
        if (!users.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Tidak ada pengguna ditemukan.</td></tr>';
            return;
        }
        tbody.innerHTML = users.map((u) => {
            const roleBadge = u.role === 'admin'
                ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-blue-100 text-blue-700">Administrator</span>'
                : '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">User/Petugas</span>';
            const accountBadge = u.is_disabled
                ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-700">Dinonaktifkan</span>'
                : (u.is_active
                    ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Aktif</span>'
                    : '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Tidak Aktif</span>');
            const stats = u.stats || {};
            const isSelf = Number(u.id) === Number(window.SIPERIT_AUTH?.id);
            const disableLabel = u.is_disabled ? 'Aktifkan' : 'Nonaktifkan';
            const disableClass = u.is_disabled ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' : 'bg-amber-50 hover:bg-amber-100 text-amber-700';
            const editLabel = isSelf ? 'Ubah Kata Sandi' : 'Edit';
            const editClass = isSelf ? 'bg-amber-50 hover:bg-amber-100 text-amber-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-700';
            const editAction = isSelf ? `changePasswordAdminUser(${Number(u.id)})` : `editAdminUser(${Number(u.id)})`;
            return `<tr>
                <td class="px-4 py-3">
                    <div class="font-semibold text-slate-900">${escapeHtml(u.fullname || '-')}</div>
                    <div class="text-xs text-slate-500">${escapeHtml(u.email || '-')}</div>
                    <div class="text-xs text-slate-500">${escapeHtml(u.phone || '-')}</div>
                    <div class="mt-1 flex flex-wrap gap-1">${roleBadge}${u.is_disabled ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-red-100 text-red-700">Akun Dinonaktifkan</span>' : ''}${isSelf ? '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700">Akun Anda</span>' : ''}</div>
                </td>
                <td class="px-4 py-3">
                    <div class="mb-1">${accountBadge}</div>
                    <div class="text-[11px] text-slate-500">Login: ${fmtDate(u.last_login_at)}</div>
                    <div class="text-[11px] text-slate-500">Aktivitas sesi: ${fmtDate(u.last_active_at)}</div>
                    ${u.is_disabled ? `<div class="text-[11px] text-red-500">Dinonaktifkan: ${fmtDate(u.disabled_at)}</div>` : ''}
                </td>
                <td class="px-4 py-3 text-xs text-slate-600">
                    ${u.role === 'admin'
                        ? '<div class="text-slate-500 italic">Tidak melakukan pencatatan operasional</div>'
                        : `<div>Periode: <span class="font-semibold">${Number(stats.periods_count || 0)}</span></div>
                           <div>Rit: <span class="font-semibold">${Number(stats.total_rit || 0)}</span></div>
                           <div>Tonase: <span class="font-semibold">${Number(stats.total_tonase || 0).toFixed(2)}</span></div>`}
                </td>
                <td class="px-4 py-3">
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700" onclick="viewAdminUser(${Number(u.id)})">Detail</button>
                        <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg ${editClass}" onclick="${editAction}">${editLabel}</button>
                        ${isSelf ? '' : `<button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg ${disableClass}" onclick="toggleAdminUserDisabled(${Number(u.id)})">${disableLabel}</button>`}
                        ${isSelf ? '' : `<button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-red-50 hover:bg-red-100 text-red-700" onclick="confirmDeleteAdminUser(${Number(u.id)})">Hapus</button>`}
                    </div>
                </td>
            </tr>`;
        }).join('');
        if (window.lucide?.createIcons) window.lucide.createIcons();
    }

    async function loadDashboard() {
        try {
            const data = await apiFetch('admin/dashboard');
            state.dashboard = data;
            renderDashboard();
        } catch (err) {
            console.error(err);
        }
    }

    async function loadUsers(page = state.usersPage || 1) {
        try {
            const q = (document.getElementById('admin-user-search')?.value || '').trim();
            const role = document.getElementById('admin-user-role-filter')?.value || '';
            const status = document.getElementById('admin-user-status-filter')?.value || '';
            const qs = new URLSearchParams({ page: String(page), per_page: '15' });
            if (q) qs.set('q', q);
            if (role) qs.set('role', role);
            if (status) qs.set('status', status);
            const data = await apiFetch(`admin/users?${qs.toString()}`);
            state.users = Array.isArray(data.users) ? data.users : [];
            state.usersPage = Number(data.pagination?.current_page || 1);
            state.usersLastPage = Number(data.pagination?.last_page || 1);
            state.usersTotal = Number(data.pagination?.total || state.users.length);
            renderUsers();
        } catch (err) {
            console.error(err);
            notify('Gagal Memuat', err.message || 'Tidak dapat memuat data pengguna.', 'error');
        }
    }

    function setAdminUserFieldLocked(id, locked) {
        const el = document.getElementById(id);
        if (!el) return;
        el.disabled = !!locked;
        el.classList.toggle('bg-slate-100', !!locked);
        el.classList.toggle('text-slate-500', !!locked);
        el.classList.toggle('cursor-not-allowed', !!locked);
    }

    window.openAdminUserModal = function (user, passwordOnly = false) {
        state.editingId = user?.id || null;
        state.editingSelf = !!(state.editingId && Number(state.editingId) === Number(window.SIPERIT_AUTH?.id));
        state.passwordOnly = !!passwordOnly && !state.editingSelf && !!state.editingId;
        const isSelf = !!state.editingSelf;
        const passwordOnlyMode = !!state.passwordOnly;
        const creating = !state.editingId;
        document.getElementById('admin-user-modal-title').textContent = !state.editingId
            ? 'Tambah Akun Pengguna'
            : (isSelf ? 'Ubah Kata Sandi Akun Sendiri' : (passwordOnlyMode ? 'Ubah Kata Sandi Pengguna' : 'Edit Akun Pengguna'));
        document.getElementById('admin-user-id').value = state.editingId || '';
        document.querySelectorAll('.admin-user-extra-field').forEach((wrapper) => {
            wrapper.classList.toggle('hidden', creating);
        });
        document.getElementById('admin-user-fullname').value = user?.fullname || '';
        document.getElementById('admin-user-email').value = user?.email || '';
        document.getElementById('admin-user-phone').value = user?.phone || '';
        document.getElementById('admin-user-role').value = user?.role || 'user';
        const pw = document.getElementById('admin-user-password');
        if (pw) { pw.value = ''; pw.type = 'password'; }
        const pwConfirm = document.getElementById('admin-user-password-confirmation');
        if (pwConfirm) { pwConfirm.value = ''; pwConfirm.type = 'password'; }
        const eyePw = document.getElementById('eye-admin-user-password');
        const eyePwConfirm = document.getElementById('eye-admin-user-password-confirmation');
        if (eyePw) eyePw.setAttribute('data-lucide', 'eye');
        if (eyePwConfirm) eyePwConfirm.setAttribute('data-lucide', 'eye');
        if (window.lucide?.createIcons) window.lucide.createIcons();

        setAdminUserFieldLocked('admin-user-fullname', creating || isSelf || passwordOnlyMode);
        setAdminUserFieldLocked('admin-user-email', isSelf || passwordOnlyMode);
        setAdminUserFieldLocked('admin-user-phone', creating || isSelf || passwordOnlyMode);
        setAdminUserFieldLocked('admin-user-role', creating || isSelf || passwordOnlyMode);

        const hint = document.getElementById('admin-user-password-hint');
        const confirmHint = document.getElementById('admin-user-password-confirm-hint');
        if (isSelf || passwordOnlyMode) {
            if (hint) hint.textContent = isSelf
                ? '(wajib untuk mengubah kata sandi akun sendiri)'
                : '(wajib untuk mengubah kata sandi pengguna)';
            if (pw) pw.required = true;
            if (pwConfirm) pwConfirm.required = true;
            if (confirmHint) confirmHint.textContent = '(wajib, ketik ulang kata sandi baru)';
        } else {
            if (hint) hint.textContent = creating ? '(wajib untuk akun baru)' : '(kosongkan jika tidak diubah)';
            if (pw) pw.required = creating;
            if (pwConfirm) pwConfirm.required = creating;
            if (confirmHint) confirmHint.textContent = creating ? '(wajib, ketik ulang kata sandi)' : '(wajib jika mengisi kata sandi baru)';
        }

        const modalDesc = document.querySelector('#modal-admin-user p.text-xs.text-slate-500.mt-1');
        if (modalDesc) {
            if (isSelf) {
                modalDesc.textContent = 'Untuk keamanan, akun Anda sendiri hanya dapat mengubah kata sandi melalui halaman ini.';
            } else if (passwordOnlyMode) {
                modalDesc.textContent = 'Hanya kata sandi yang dapat diubah. Data profil pengguna tetap tidak diubah.';
            } else if (creating) {
                modalDesc.textContent = 'Masukkan email dan kata sandi. Data profil dapat dilengkapi setelah login.';
            } else {
                modalDesc.textContent = 'Isi data akun dengan lengkap dan aman.';
            }
        }

        if (typeof toggleModal === 'function') toggleModal('modal-admin-user', true);
        else document.getElementById('modal-admin-user')?.classList.remove('hidden');
    };

    async function fetchUserById(id) {
        const local = state.users.find((u) => Number(u.id) === Number(id));
        if (local) return local;
        const data = await apiFetch(`admin/users/${id}`);
        return data.user || null;
    }

    window.editAdminUser = async function (id) {
        try {
            const user = await fetchUserById(id);
            if (user) window.openAdminUserModal(user);
        } catch (err) {
            console.error(err);
            notify('Gagal Memuat', err.message || 'Data pengguna tidak dapat dimuat.', 'error');
        }
    };

    window.changePasswordAdminUser = async function (id) {
        try {
            const user = await fetchUserById(id);
            if (!user) return;
            window.openAdminUserModal(user, true);
            setTimeout(() => document.getElementById('admin-user-password')?.focus(), 150);
        } catch (err) {
            console.error(err);
            notify('Gagal Memuat', err.message || 'Data pengguna tidak dapat dimuat.', 'error');
        }
    };

    window.viewAdminUser = async function (id) {
        const detailSub = document.getElementById('admin-user-detail-sub');
        const detailBody = document.getElementById('admin-user-detail-body');
        if (detailSub) detailSub.textContent = 'Memuat detail pengguna...';
        if (detailBody) detailBody.innerHTML = '<div class="text-sm text-slate-500">Memuat...</div>';
        if (typeof toggleModal === 'function') toggleModal('modal-admin-user-detail', true);
        else document.getElementById('modal-admin-user-detail')?.classList.remove('hidden');
        try {
            const [userRes, auditRes, activityRes] = await Promise.allSettled([
                fetchUserById(id),
                apiFetch(`admin/audit-logs?target_type=${encodeURIComponent('App\\Models\\User')}&target_id=${encodeURIComponent(id)}&per_page=8`),
                apiFetch(`admin/users/${id}/activity`),
            ]);
            const user = userRes.status === 'fulfilled' ? userRes.value : null;
            if (!user) throw new Error(userRes.reason?.message || 'Pengguna tidak ditemukan.');
            const audits = auditRes.status === 'fulfilled' && Array.isArray(auditRes.value?.logs) ? auditRes.value.logs : [];
            const periods = activityRes.status === 'fulfilled' && Array.isArray(activityRes.value?.periods) ? activityRes.value.periods : [];

            const stats = user.stats || {};
            const roleLabel = user.role === 'admin' ? 'Administrator' : 'User/Petugas';
            const sessionLabel = user.is_active ? 'Aktif (sesi)' : 'Tidak Aktif';
            const sessionClass = user.is_active ? 'text-emerald-600' : 'text-slate-600';
            const accountLabel = user.is_disabled ? 'Dinonaktifkan' : 'Aktif';
            const accountClass = user.is_disabled ? 'text-red-600' : 'text-emerald-600';
            const neverLogin = !user.last_login_at;
            const auditHtml = audits.length ? `<div class="space-y-2">${audits.map((a) => `
                <div class="rounded-lg bg-slate-50 border border-slate-100 p-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-800">${escapeHtml(a.summary || a.action || '-')}</div>
                            <div class="text-[11px] text-slate-500">${escapeHtml(a.actor_name || 'Sistem')} · ${escapeHtml(a.action || '-')}</div>
                        </div>
                        <div class="text-[11px] text-slate-500 whitespace-nowrap">${fmtDate(a.created_at)}</div>
                    </div>
                </div>`).join('')}</div>` : '<p class="text-xs text-slate-500">Belum ada audit log terkait user ini.</p>';
            const periodsHtml = periods.length ? `<div class="overflow-x-auto"><table class="w-full text-xs"><thead class="text-slate-500 bg-slate-50"><tr><th class="text-left px-3 py-2">Periode</th><th class="text-left px-3 py-2">Status</th><th class="text-right px-3 py-2">Tx</th><th class="text-right px-3 py-2">Rit</th><th class="text-right px-3 py-2">Tonase</th><th class="text-left px-3 py-2">Update</th></tr></thead><tbody class="divide-y divide-slate-100">${periods.slice(0,8).map((p) => `<tr><td class="px-3 py-2 text-slate-700">${escapeHtml(p.title || p.date_key || '-')}</td><td class="px-3 py-2">${p.is_closed ? '<span class="text-slate-600 font-medium">Tertutup</span>' : '<span class="text-emerald-600 font-medium">Terbuka</span>'}</td><td class="px-3 py-2 text-right">${Number(p.transactions_count||0)}</td><td class="px-3 py-2 text-right font-semibold">${Number(p.total_rit||0)}</td><td class="px-3 py-2 text-right font-semibold">${Number(p.total_tonase||0).toFixed(2)}</td><td class="px-3 py-2 text-slate-500">${fmtDate(p.updated_at)}</td></tr>`).join('')}</tbody></table></div>` : '<p class="text-xs text-slate-500">Belum ada periode/pencatatan untuk user ini.</p>';

            document.getElementById('admin-user-detail-sub').textContent = `${user.fullname || '-'} (${user.email || '-'})`;
            document.getElementById('admin-user-detail-body').innerHTML = `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Informasi Akun</p>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Nama</dt><dd class="font-semibold text-slate-900 text-right">${escapeHtml(user.fullname || '-')}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-800 text-right break-all">${escapeHtml(user.email || '-')}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Telepon</dt><dd class="font-medium text-slate-800 text-right">${escapeHtml(user.phone || '-')}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Peran</dt><dd class="font-medium text-slate-800 text-right">${escapeHtml(roleLabel)}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">ID</dt><dd class="font-medium text-slate-800 text-right">${Number(user.id)}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Dibuat</dt><dd class="font-medium text-slate-800 text-right">${fmtDate(user.created_at)}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Diperbarui</dt><dd class="font-medium text-slate-800 text-right">${fmtDate(user.updated_at)}</dd></div>
                        </dl>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Status & Keamanan</p>
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status Akun</dt><dd class="font-semibold text-right ${accountClass}">${accountLabel}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Status Sesi</dt><dd class="font-semibold text-right ${sessionClass}">${sessionLabel}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Login Terakhir</dt><dd class="font-medium text-slate-800 text-right">${neverLogin ? '<span class="text-amber-600">Belum pernah login</span>' : fmtDate(user.last_login_at)}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Aktivitas Sesi</dt><dd class="font-medium text-slate-800 text-right">${fmtDate(user.last_active_at)}</dd></div>
                            ${user.is_disabled ? `<div class="flex justify-between gap-3"><dt class="text-slate-500">Dinonaktifkan</dt><dd class="font-medium text-red-600 text-right">${fmtDate(user.disabled_at)}</dd></div>` : ''}
                        </dl>
                        <div class="mt-4 pt-3 border-t border-slate-200 flex flex-wrap gap-2">
                            ${Number(user.id) === Number(window.SIPERIT_AUTH?.id)
                                ? `<button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-700" onclick="toggleModal('modal-admin-user-detail', false); changePasswordAdminUser(${Number(user.id)})">Ubah Kata Sandi</button>`
                                : `<button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700" onclick="toggleModal('modal-admin-user-detail', false); editAdminUser(${Number(user.id)})">Edit Akun</button>
                            <button type="button" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-blue-100 hover:bg-blue-200 text-blue-700" onclick="toggleModal('modal-admin-user-detail', false); changePasswordAdminUser(${Number(user.id)})">Ubah Kata Sandi</button>`}
                        </div>
                    </div>
                </div>
                ${user.role === 'admin'
                    ? `<div class="bg-white rounded-xl border border-slate-200 p-4 mb-4">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">Ringkasan Peran</p>
                        <p class="text-sm text-slate-600">Akun administrator tidak melakukan pencatatan ritasi operasional.</p>
                        <p class="text-xs text-slate-500 mt-1">Fokus: manajemen akun pengguna dan monitoring aktivitas sistem.</p>
                    </div>`
                    : `<div class="bg-white rounded-xl border border-slate-200 p-4 mb-4">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Ringkasan Penggunaan</p>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                            <div class="bg-slate-50 rounded-lg p-3"><div class="text-[11px] text-slate-500">Periode</div><div class="font-extrabold text-slate-900">${Number(stats.periods_count || 0)}</div></div>
                            <div class="bg-slate-50 rounded-lg p-3"><div class="text-[11px] text-slate-500">Transaksi</div><div class="font-extrabold text-slate-900">${Number(stats.transactions_count || 0)}</div></div>
                            <div class="bg-slate-50 rounded-lg p-3"><div class="text-[11px] text-slate-500">Total Rit</div><div class="font-extrabold text-slate-900">${Number(stats.total_rit || 0)}</div></div>
                            <div class="bg-slate-50 rounded-lg p-3"><div class="text-[11px] text-slate-500">Total Tonase</div><div class="font-extrabold text-slate-900">${Number(stats.total_tonase || 0).toFixed(2)}</div></div>
                            <div class="bg-slate-50 rounded-lg p-3 col-span-2 sm:col-span-1"><div class="text-[11px] text-slate-500">Pencatatan Terakhir</div><div class="font-bold text-slate-800 text-xs">${fmtDate(stats.last_period_at || stats.last_transaction_at)}</div></div>
                        </div>
                    </div>`}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
                    <div class="bg-white rounded-xl border border-slate-200 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Audit Log Terkait</p>
                        ${auditHtml}
                    </div>
                    <div class="bg-white rounded-xl border border-slate-200 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-3">Aktivitas/Periode Terbaru</p>
                        ${periodsHtml}
                    </div>
                </div>
            `;
        } catch (err) {
            console.error(err);
            if (detailBody) detailBody.innerHTML = `<div class="text-sm text-red-500">${escapeHtml(err.message || 'Gagal memuat detail pengguna.')}</div>`;
        }
    };

    window.confirmDeleteAdminUser = async function (id) {
        let user = state.users.find((u) => Number(u.id) === Number(id));
        if (!user) {
            try { user = await fetchUserById(id); } catch (e) { notify('Gagal Memuat', e.message || 'Data pengguna tidak dapat dimuat.', 'error'); return; }
        }
        if (!user) return;
        if (Number(user.id) === Number(window.SIPERIT_AUTH?.id)) {
            notify('Tidak Diizinkan', 'Anda tidak dapat menghapus akun Anda sendiri. Minta administrator lain jika diperlukan.', 'warning');
            return;
        }

        const stats = user.stats || {};
        const isAdmin = user.role === 'admin';
        const periods = Number(stats.periods_count || 0);
        const transactions = Number(stats.transactions_count || 0);
        const totalRit = Number(stats.total_rit || 0);
        const totalTonase = Number(stats.total_tonase || 0);
        const hasOperationalData = !isAdmin && (periods > 0 || transactions > 0);

        const detailsHtml = `
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-700 space-y-1.5">
                <div><span class="text-slate-500">Nama:</span> <span class="font-semibold text-slate-900">${escapeHtml(user.fullname || '-')}</span></div>
                <div><span class="text-slate-500">Email:</span> <span class="font-medium text-slate-800">${escapeHtml(user.email || '-')}</span></div>
                <div><span class="text-slate-500">No. Telepon:</span> <span class="font-medium text-slate-800">${escapeHtml(user.phone || '-')}</span></div>
                <div><span class="text-slate-500">Role:</span> <span class="font-medium text-slate-800">${isAdmin ? 'Admin' : 'User/Petugas'}</span></div>
                <div><span class="text-slate-500">Status Akun:</span> <span class="font-medium ${user.is_disabled ? 'text-red-600' : 'text-emerald-600'}">${user.is_disabled ? 'Dinonaktifkan' : 'Aktif'}</span></div>
                <div><span class="text-slate-500">Status Sesi:</span> <span class="font-medium ${user.is_active ? 'text-emerald-600' : 'text-slate-600'}">${user.is_active ? 'Aktif' : 'Tidak aktif'}</span></div>
                <div><span class="text-slate-500">Login terakhir:</span> <span class="font-medium text-slate-800">${fmtDate(user.last_login_at)}</span></div>
            </div>
            ${!isAdmin ? `
            <div class="mt-3 bg-white border border-slate-200 rounded-xl p-3">
                <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500 mb-2">Ringkasan Data Operasional</p>
                <div class="grid grid-cols-2 gap-2 text-[11px]">
                    <div class="bg-slate-50 rounded-lg px-2.5 py-2"><div class="text-slate-500">Periode</div><div class="font-bold text-slate-900">${periods}</div></div>
                    <div class="bg-slate-50 rounded-lg px-2.5 py-2"><div class="text-slate-500">Transaksi</div><div class="font-bold text-slate-900">${transactions}</div></div>
                    <div class="bg-slate-50 rounded-lg px-2.5 py-2"><div class="text-slate-500">Total Rit</div><div class="font-bold text-slate-900">${totalRit}</div></div>
                    <div class="bg-slate-50 rounded-lg px-2.5 py-2"><div class="text-slate-500">Total Tonase</div><div class="font-bold text-slate-900">${totalTonase.toFixed(2)}</div></div>
                </div>
                <div class="mt-2 text-[11px] text-slate-500">Pencatatan terakhir: <span class="font-medium text-slate-700">${fmtDate(stats.last_period_at || stats.last_transaction_at)}</span></div>
            </div>` : ''}
            <div class="mt-3 bg-red-50 border border-red-100 rounded-xl p-3 text-[11px] text-red-800 space-y-1.5">
                <div class="font-bold uppercase tracking-wide text-red-700">Peringatan</div>
                <div>Tindakan ini tidak dapat dibatalkan.</div>
                ${hasOperationalData ? `<div>Akun ini memiliki riwayat operasional (<b>${periods} periode</b>, <b>${transactions} transaksi</b>). <b>Penghapusan akan diblokir</b> untuk menjaga integritas data. Gunakan <b>Nonaktifkan Akun</b> jika akun tidak boleh digunakan lagi.</div>` : ''}
                ${isAdmin ? `<div>Akun ini adalah <b>Administrator</b>. Sistem akan menolak penghapusan jika ini administrator aktif terakhir atau akun sendiri.</div>` : ''}
            </div>
        `;

        const result = await window.SiperitDialog.confirm({
            title: 'Hapus Akun Pengguna',
            message: 'Akun ini akan dihapus secara permanen. Pastikan Anda sudah yakin sebelum melanjutkan.',
            type: 'danger',
            detailsHtml,
            confirmText: 'Hapus Akun',
            cancelText: 'Batal',
        });
        if (!result.confirmed) return;
        await deleteAdminUser(user);
    };

    async function deleteAdminUser(user) {
        try {
            await apiFetch(`admin/users/${user.id}/delete`, { method: 'POST', body: JSON.stringify({}) });
            notify('Akun Dihapus', `Akun ${user.fullname || user.email} berhasil dihapus.`, 'success');
            await Promise.all([loadUsers(), loadDashboard()]);
        } catch (err) {
            console.error(err);
            notify('Gagal Menghapus', err.message || 'Akun pengguna gagal dihapus.', 'error');
        }
    }

    window.toggleAdminUserDisabled = async function (id) {
        let user = state.users.find((u) => Number(u.id) === Number(id));
        if (!user) {
            try { user = await fetchUserById(id); } catch (e) { notify('Gagal Memuat', e.message || 'Data pengguna tidak dapat dimuat.', 'error'); return; }
        }
        if (!user) return;
        if (Number(user.id) === Number(window.SIPERIT_AUTH?.id)) {
            notify('Tidak Diizinkan', 'Anda tidak dapat menonaktifkan akun Anda sendiri. Minta administrator lain jika diperlukan.', 'warning');
            return;
        }
        const willDisable = !user.is_disabled;
        const detailsHtml = `
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-700 space-y-1.5">
                <div><span class="text-slate-500">Nama:</span> <span class="font-semibold text-slate-900">${escapeHtml(user.fullname || '-')}</span></div>
                <div><span class="text-slate-500">Email:</span> <span class="font-medium text-slate-800">${escapeHtml(user.email || '-')}</span></div>
                <div><span class="text-slate-500">Role:</span> <span class="font-medium text-slate-800">${user.role === 'admin' ? 'Administrator' : 'User/Petugas'}</span></div>
                <div><span class="text-slate-500">Status akun saat ini:</span> <span class="font-medium ${user.is_disabled ? 'text-red-600' : 'text-emerald-600'}">${user.is_disabled ? 'Dinonaktifkan' : 'Aktif'}</span></div>
            </div>
            <div class="mt-3 ${willDisable ? 'bg-amber-50 border-amber-100 text-amber-800' : 'bg-emerald-50 border-emerald-100 text-emerald-800'} border rounded-xl p-3 text-[11px]">
                ${willDisable
                    ? '<div class="font-bold uppercase tracking-wide text-amber-700 mb-1">Dampak Penonaktifan</div><div>Pengguna tidak akan bisa login. Semua sesi aktif akan dicabut. Data historis tetap aman.</div>'
                    : '<div class="font-bold uppercase tracking-wide text-emerald-700 mb-1">Aktivasi Kembali</div><div>Pengguna akan dapat login kembali menggunakan kredensial yang ada.</div>'}
            </div>
        `;
        const result = await window.SiperitDialog.confirm({
            title: willDisable ? 'Nonaktifkan Akun Pengguna' : 'Aktifkan Akun Pengguna',
            message: willDisable
                ? `Anda akan menonaktifkan akun ${user.fullname || user.email}.`
                : `Anda akan mengaktifkan kembali akun ${user.fullname || user.email}.`,
            type: willDisable ? 'warning' : 'success',
            detailsHtml,
            confirmText: willDisable ? 'Nonaktifkan Akun' : 'Aktifkan Akun',
            cancelText: 'Batal',
        });
        if (!result.confirmed) return;
        try {
            await apiFetch(`admin/users/${user.id}/toggle-disabled`, { method: 'POST', body: JSON.stringify({}) });
            notify(willDisable ? 'Akun Dinonaktifkan' : 'Akun Diaktifkan', `Akun ${user.fullname || user.email} berhasil ${willDisable ? 'dinonaktifkan' : 'diaktifkan kembali'}.`, 'success');
            await Promise.all([loadUsers(), loadDashboard()]);
        } catch (err) {
            console.error(err);
            notify('Gagal Mengubah Status', err.message || 'Status akun gagal diubah.', 'error');
        }
    };

    window.handleAdminUserSubmit = async function (event) {
        event.preventDefault();
        const id = document.getElementById('admin-user-id').value;
        const creating = !id;
        const isSelf = !!(id && Number(id) === Number(window.SIPERIT_AUTH?.id));
        const passwordOnlyMode = !!state.passwordOnly && !!id && !isSelf;
        const password = document.getElementById('admin-user-password').value;
        const passwordConfirmation = document.getElementById('admin-user-password-confirmation')?.value || '';
        let payload;
        if (isSelf || passwordOnlyMode) {
            payload = passwordOnlyMode
                ? { password, password_confirmation: passwordConfirmation, password_only: true }
                : { password, password_confirmation: passwordConfirmation };
        } else if (creating) {
            payload = {
                email: document.getElementById('admin-user-email').value.trim().toLowerCase(),
                password,
                password_confirmation: passwordConfirmation,
            };
        } else {
            payload = {
                fullname: document.getElementById('admin-user-fullname').value.trim(),
                email: document.getElementById('admin-user-email').value.trim().toLowerCase(),
                phone: document.getElementById('admin-user-phone').value.trim(),
                role: document.getElementById('admin-user-role').value,
                password,
                password_confirmation: passwordConfirmation,
            };
        }
        if ((isSelf || passwordOnlyMode) && !password) {
            notify('Validasi', isSelf
                ? 'Kata sandi baru wajib diisi untuk mengubah akun Anda sendiri.'
                : 'Kata sandi baru wajib diisi.', 'warning');
            return;
        }
        if (!isSelf && !creating && !passwordOnlyMode && !payload.fullname) { notify('Validasi', 'Nama lengkap wajib diisi.', 'warning'); return; }
        if (creating && !password) { notify('Validasi', 'Kata sandi wajib diisi untuk akun baru.', 'warning'); return; }
        if (!isSelf && !creating && !passwordOnlyMode && !payload.phone) { notify('Validasi', 'Nomor telepon wajib diisi.', 'warning'); return; }
        if (password && !passwordConfirmation) { notify('Validasi', 'Konfirmasi kata sandi wajib diisi.', 'warning'); return; }
        if (password && password !== passwordConfirmation) { notify('Validasi', 'Konfirmasi kata sandi tidak sama dengan kata sandi.', 'warning'); return; }
        const btn = document.getElementById('admin-user-submit-btn');
        if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }
        try {
            const path = id ? `admin/users/${id}` : 'admin/users';
            const res = await apiFetch(path, { method: 'POST', body: JSON.stringify(payload) });
            if (typeof toggleModal === 'function') toggleModal('modal-admin-user', false);
            else document.getElementById('modal-admin-user')?.classList.add('hidden');
            notify('Berhasil', res?.message || (id ? 'Akun pengguna berhasil diperbarui.' : 'Akun pengguna berhasil dibuat.'), 'success');
            if (isSelf) {
                setTimeout(() => {
                    window.location.href = window.SIPERIT_ROUTES?.login || '/login';
                }, 900);
                return;
            }
            await Promise.all([loadUsers(), loadDashboard()]);
        } catch (err) {
            console.error(err);
            notify('Gagal Menyimpan', err.message || 'Perubahan akun gagal disimpan.', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Simpan'; }
        }
    };

    function resetStatusBadge(status) {
        if (status === 'pending') return '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700">Menunggu</span>';
        if (status === 'processed') return '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700">Diproses</span>';
        if (status === 'rejected') return '<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">Ditolak</span>';
        return `<span class="inline-flex px-2 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600">${escapeHtml(status || '-')}</span>`;
    }

    function renderResetRequests() {
        const tbody = document.getElementById('admin-reset-requests-body');
        const pendingEl = document.getElementById('adm-reset-pending');
        if (pendingEl) pendingEl.textContent = String(state.resetPending || 0);
        if (!tbody) return;
        const rows = state.resetRequests || [];
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada permintaan reset kata sandi.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map((r) => {
            const userCell = r.user
                ? `<div class="font-medium text-slate-800">${escapeHtml(r.user.fullname || '-')}</div><div class="text-[11px] text-slate-500">${escapeHtml(r.user.email || '-')}</div><div class="text-[11px] text-slate-500">${escapeHtml(r.user.phone || '-')}</div>`
                : '<span class="text-[11px] text-amber-600 font-medium">Tidak ditemukan kecocokan akun</span>';
            const trace = r.status === 'pending'
                ? '<div class="text-[11px] text-amber-600 mt-1">Menunggu verifikasi & tindakan admin</div>'
                : `<div class="text-[11px] text-slate-500 mt-1">Oleh: ${escapeHtml(r.processed_by?.fullname || '-')}</div><div class="text-[11px] text-slate-500">Pada: ${fmtDate(r.processed_at)}</div>${r.admin_note ? `<div class="text-[11px] text-slate-500">Catatan: ${escapeHtml(r.admin_note)}</div>` : ''}`;
            const actions = r.status === 'pending'
                ? `<div class="flex flex-wrap gap-2">${r.user ? `<button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700" onclick="viewAdminUser(${Number(r.user.id)})">Detail User</button>` : ''}<button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700" onclick="processResetRequest(${Number(r.id)})">Proses</button><button type="button" class="px-2.5 py-1 text-[11px] font-bold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700" onclick="rejectResetRequest(${Number(r.id)})">Tolak</button></div>`
                : `<div class="text-[11px] text-slate-500">Permintaan ditutup.</div>`;
            return `<tr>
                <td class="px-4 py-3 text-xs text-slate-700">
                    <div class="font-semibold text-slate-900">${escapeHtml(r.email || '-')}</div>
                    <div class="text-[11px] text-slate-500">${escapeHtml(r.phone || '-')}</div>
                    ${r.note ? `<div class="text-[11px] text-slate-500 mt-1">Catatan pemohon: ${escapeHtml(r.note)}</div>` : ''}
                </td>
                <td class="px-4 py-3 text-xs text-slate-700">${userCell}</td>
                <td class="px-4 py-3"><div>${resetStatusBadge(r.status)}</div>${trace}</td>
                <td class="px-4 py-3 text-xs text-slate-500"><div>Diminta: ${fmtDate(r.created_at)}</div>${r.processed_at ? `<div>Diproses: ${fmtDate(r.processed_at)}</div>` : '<div>Diproses: -</div>'}</td>
                <td class="px-4 py-3">${actions}</td>
            </tr>`;
        }).join('');
    }

    async function loadResetRequests() {
        try {
            const data = await apiFetch('admin/password-reset-requests');
            state.resetRequests = Array.isArray(data.requests) ? data.requests : [];
            state.resetPending = Number(data.pending_count || 0);
            renderResetRequests();
            if (state.dashboard) renderDashboard();
        } catch (err) {
            console.error(err);
            const tbody = document.getElementById('admin-reset-requests-body');
            if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-red-500">Gagal memuat permintaan reset kata sandi.</td></tr>';
        }
    }

    function resetRequestDetailsHtml(req) {
        const userInfo = req.user
            ? `<div><span class="text-slate-500">Akun terkait:</span> <span class="font-semibold text-slate-800">${escapeHtml(req.user.fullname || '-')}</span> <span class="text-slate-500">(${escapeHtml(req.user.email || '-')})</span></div>`
            : `<div><span class="text-slate-500">Akun terkait:</span> <span class="font-medium text-amber-600">Tidak ditemukan kecocokan akun</span></div>`;
        return `<div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-xs text-slate-700 space-y-1.5">
            <div><span class="text-slate-500">Email pemohon:</span> <span class="font-semibold text-slate-800">${escapeHtml(req.email || '-')}</span></div>
            ${req.phone ? `<div><span class="text-slate-500">Telepon:</span> <span class="font-medium text-slate-800">${escapeHtml(req.phone)}</span></div>` : ''}
            ${userInfo}
            <div><span class="text-slate-500">Waktu permintaan:</span> <span class="font-medium text-slate-800">${fmtDate(req.created_at)}</span></div>
            ${req.note ? `<div><span class="text-slate-500">Catatan pemohon:</span> <span class="font-medium text-slate-800">${escapeHtml(req.note)}</span></div>` : ''}
        </div>`;
    }

    window.processResetRequest = async function (id) {
        const req = (state.resetRequests || []).find((r) => Number(r.id) === Number(id));
        if (!req) return;
        const result = await window.SiperitDialog.confirm({
            title: 'Tandai Permintaan Sudah Diproses',
            message: 'Pastikan kata sandi sudah direset dan disampaikan ke pemohon melalui kanal resmi sebelum menandai permintaan ini sebagai diproses.',
            type: 'success',
            detailsHtml: resetRequestDetailsHtml(req) + `<div class="mt-3 bg-emerald-50 border border-emerald-100 rounded-xl p-3 text-[11px] text-emerald-800 space-y-1">
                <div class="font-bold uppercase tracking-wide text-emerald-700">Checklist sebelum proses</div>
                <div>• Verifikasi identitas pemohon.</div>
                <div>• Reset kata sandi melalui tombol <b>Edit Akun</b> / <b>Ubah Kata Sandi</b>.</div>
                <div>• Sampaikan kata sandi baru lewat kanal resmi/aman.</div>
            </div>`,
            confirmText: 'Tandai Diproses',
            cancelText: 'Batal',
            noteLabel: 'Catatan Admin (opsional)',
            notePlaceholder: 'Contoh: Kata sandi sudah direset dan disampaikan via WhatsApp resmi',
            noteDefault: req.admin_note || '',
        });
        if (!result.confirmed) return;
        try {
            await apiFetch(`admin/password-reset-requests/${id}/process`, { method: 'POST', body: JSON.stringify({ admin_note: result.note || null }) });
            notify('Permintaan Diproses', `Permintaan reset kata sandi untuk ${req.email} ditandai sudah diproses.`, 'success');
            await loadResetRequests();
            await loadDashboard();
            await loadAuditLogs();
        } catch (err) {
            console.error(err);
            notify('Gagal Memproses', err.message || 'Gagal memproses permintaan.', 'error');
        }
    };

    window.rejectResetRequest = async function (id) {
        const req = (state.resetRequests || []).find((r) => Number(r.id) === Number(id));
        if (!req) return;
        const result = await window.SiperitDialog.confirm({
            title: 'Tolak Permintaan Reset Kata Sandi',
            message: 'Permintaan akan ditandai ditolak dan tetap tercatat di riwayat untuk audit admin.',
            type: 'danger',
            detailsHtml: resetRequestDetailsHtml(req),
            confirmText: 'Tolak Permintaan',
            cancelText: 'Batal',
            noteLabel: 'Alasan / Catatan Admin (opsional)',
            notePlaceholder: 'Contoh: Data pemohon tidak dapat diverifikasi',
            noteDefault: req.admin_note || '',
        });
        if (!result.confirmed) return;
        try {
            await apiFetch(`admin/password-reset-requests/${id}/reject`, { method: 'POST', body: JSON.stringify({ admin_note: result.note || null }) });
            notify('Permintaan Ditolak', `Permintaan reset kata sandi untuk ${req.email} ditandai ditolak.`, 'warning');
            await loadResetRequests();
            await loadDashboard();
            await loadAuditLogs();
        } catch (err) {
            console.error(err);
            notify('Gagal Menolak', err.message || 'Gagal menolak permintaan.', 'error');
        }
    };

    function renderAuditLogs() {
        const tbody = document.getElementById('admin-audit-logs-body');
        const meta = document.getElementById('admin-audit-meta');
        const prev = document.getElementById('admin-audit-prev');
        const next = document.getElementById('admin-audit-next');
        if (meta) meta.textContent = `Total ${state.auditTotal} log · Hal ${state.auditPage}/${state.auditLastPage}`;
        if (prev) prev.disabled = state.auditPage <= 1;
        if (next) next.disabled = state.auditPage >= state.auditLastPage;
        if (!tbody) return;
        const rows = state.auditLogs || [];
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada audit log.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map((l) => {
            const actor = l.actor ? `${escapeHtml(l.actor.fullname || '-')} <span class="text-slate-400">(${escapeHtml(l.actor.role || '-')})</span>` : '<span class="text-slate-400">Sistem/Tidak diketahui</span>';
            return `<tr>
                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">${fmtDate(l.created_at)}</td>
                <td class="px-4 py-3 text-xs text-slate-700">${actor}</td>
                <td class="px-4 py-3 text-xs"><span class="inline-flex px-2 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">${escapeHtml(l.action || '-')}</span></td>
                <td class="px-4 py-3 text-xs text-slate-700">${escapeHtml(l.summary || '-')}</td>
            </tr>`;
        }).join('');
    }

    async function loadAuditLogs(page = state.auditPage || 1) {
        const tbody = document.getElementById('admin-audit-logs-body');
        try {
            const q = (document.getElementById('admin-audit-search')?.value || '').trim();
            const qs = new URLSearchParams({ page: String(page), per_page: '10' });
            if (q) qs.set('q', q);
            const data = await apiFetch(`admin/audit-logs?${qs.toString()}`);
            state.auditLogs = Array.isArray(data.logs) ? data.logs : [];
            state.auditPage = Number(data.pagination?.current_page || 1);
            state.auditLastPage = Number(data.pagination?.last_page || 1);
            state.auditTotal = Number(data.pagination?.total || 0);
            renderAuditLogs();
        } catch (err) {
            console.error(err);
            if (tbody) tbody.innerHTML = '<tr><td colspan="4" class="px-4 py-8 text-center text-red-500">Gagal memuat audit log.</td></tr>';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.getElementById('admin-user-search')?.addEventListener('input', () => { clearTimeout(window.__adminUsersTimer); window.__adminUsersTimer = setTimeout(() => loadUsers(1), 300); });
        document.getElementById('admin-user-role-filter')?.addEventListener('change', () => loadUsers(1));
        document.getElementById('admin-user-status-filter')?.addEventListener('change', () => loadUsers(1));
        document.getElementById('admin-users-prev')?.addEventListener('click', () => { if (state.usersPage > 1) loadUsers(state.usersPage - 1); });
        document.getElementById('admin-users-next')?.addEventListener('click', () => { if (state.usersPage < state.usersLastPage) loadUsers(state.usersPage + 1); });
        document.getElementById('admin-audit-refresh')?.addEventListener('click', () => loadAuditLogs(1));
        document.getElementById('admin-audit-search')?.addEventListener('input', () => { clearTimeout(window.__auditTimer); window.__auditTimer = setTimeout(() => loadAuditLogs(1), 300); });
        document.getElementById('admin-audit-prev')?.addEventListener('click', () => { if (state.auditPage > 1) loadAuditLogs(state.auditPage - 1); });
        document.getElementById('admin-audit-next')?.addEventListener('click', () => { if (state.auditPage < state.auditLastPage) loadAuditLogs(state.auditPage + 1); });
        document.getElementById('admin-user-password')?.addEventListener('input', (e) => {
            const isSelf = !!state.editingSelf;
            const creating = !state.editingId;
            if (isSelf || creating) return;
            const filled = String(e.target.value || '').length > 0;
            const pwConfirm = document.getElementById('admin-user-password-confirmation');
            const confirmHint = document.getElementById('admin-user-password-confirm-hint');
            if (pwConfirm) pwConfirm.required = filled;
            if (confirmHint) confirmHint.textContent = filled ? '(wajib karena kata sandi diisi)' : '(kosongkan jika kata sandi tidak diubah)';
        });
        loadDashboard();
        loadUsers();
        loadResetRequests();
        loadAuditLogs(1);
    });
})();
