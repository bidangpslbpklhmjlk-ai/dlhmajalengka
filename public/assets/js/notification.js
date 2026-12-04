/**
 * Notifikasi UI global: toast dan dialog konfirmasi bertema SIPERIT.
 */
(function () {
    const toastTimers = new WeakMap();

    function ensureToastContainer() {
        let container = document.getElementById('app-toast-container');
        if (container) return container;
        container = document.createElement('div');
        container.id = 'app-toast-container';
        container.className = 'fixed top-20 right-3 sm:right-5 flex flex-col gap-2 w-[calc(100vw-1.5rem)] max-w-sm pointer-events-none';
        container.style.zIndex = '1300';
        document.body.appendChild(container);
        return container;
    }

    function toastStyle(type) {
        switch (type) {
            case 'success': return { icon: 'check-circle-2', wrap: 'bg-white border-emerald-200', iconWrap: 'bg-emerald-100 text-emerald-600', title: 'text-slate-900', msg: 'text-slate-600' };
            case 'error': return { icon: 'shield-alert', wrap: 'bg-white border-red-200', iconWrap: 'bg-red-100 text-red-600', title: 'text-slate-900', msg: 'text-slate-600' };
            case 'warning': return { icon: 'alert-triangle', wrap: 'bg-white border-amber-200', iconWrap: 'bg-amber-100 text-amber-600', title: 'text-slate-900', msg: 'text-slate-600' };
            default: return { icon: 'info', wrap: 'bg-white border-blue-200', iconWrap: 'bg-blue-100 text-blue-600', title: 'text-slate-900', msg: 'text-slate-600' };
        }
    }

    function showAppToast({ title = 'Notifikasi', message = '', type = 'info', duration = 3500 } = {}) {
        const container = ensureToastContainer();
        const style = toastStyle(type);
        const el = document.createElement('div');
        el.className = `pointer-events-auto border ${style.wrap} shadow-xl rounded-2xl p-3 sm:p-4 flex items-start gap-3 transform translate-x-6 opacity-0 transition-all duration-300`;
        el.innerHTML = `
            <div class="w-9 h-9 rounded-xl ${style.iconWrap} flex items-center justify-center shrink-0 shadow-sm"><i data-lucide="${style.icon}" class="w-4.5 h-4.5"></i></div>
            <div class="min-w-0 flex-1"><p class="text-xs font-black ${style.title} leading-tight">${escapeHtml(title)}</p>${message ? `<p class="text-[11px] ${style.msg} mt-1 leading-relaxed">${escapeHtml(message)}</p>` : ''}</div>
            <button type="button" class="text-slate-400 hover:text-slate-700 p-0.5 shrink-0" aria-label="Tutup notifikasi"><i data-lucide="x" class="w-4 h-4"></i></button>
        `;
        el.querySelector('button')?.addEventListener('click', () => dismiss(el));
        container.appendChild(el);
        if (window.lucide?.createIcons) window.lucide.createIcons();
        requestAnimationFrame(() => { el.classList.remove('translate-x-6', 'opacity-0'); });
        const timer = setTimeout(() => dismiss(el), Math.max(1200, duration));
        toastTimers.set(el, timer);
    }

    function dismiss(el) {
        if (!el || !el.isConnected) return;
        clearTimeout(toastTimers.get(el));
        el.classList.add('translate-x-6', 'opacity-0');
        setTimeout(() => el.remove(), 220);
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // Backward-compatible toast lama.
    window.showToast = function (msg, type = 'info') {
        const message = String(msg || '');
        showAppToast({
            title: type === 'error' ? 'Gagal' : type === 'warning' ? 'Perhatian' : 'Berhasil',
            message,
            type: type === 'error' ? 'error' : type === 'warning' ? 'warning' : 'success',
            duration: 3200,
        });
    };

    window.showAppToast = showAppToast;

    // Dialog konfirmasi/aksi reusable.
    const confirmState = { resolver: null };

    function setConfirmStyle(type) {
        const map = {
            danger:  { icon: 'shield-alert',    box: 'bg-red-100 text-red-600',     btn: 'bg-red-600 hover:bg-red-700 text-white',         btnBg: '#dc2626', btnHoverBg: '#b91c1c' },
            warning: { icon: 'alert-triangle',  box: 'bg-amber-100 text-amber-600', btn: 'bg-amber-500 hover:bg-amber-600 text-white',     btnBg: '#d97706', btnHoverBg: '#b45309' },
            success: { icon: 'check-circle-2',  box: 'bg-emerald-100 text-emerald-600', btn: 'bg-emerald-600 hover:bg-emerald-700 text-white', btnBg: '#059669', btnHoverBg: '#047857' },
            info:    { icon: 'info',            box: 'bg-blue-100 text-blue-600',   btn: 'bg-blue-600 hover:bg-blue-500 text-white',       btnBg: '#2563eb', btnHoverBg: '#3b82f6' },
        };
        return map[type] || map.warning;
    }

    function closeConfirm(result) {
        const modal = document.getElementById('modal-app-confirm');
        if (modal) modal.classList.add('hidden');
        const resolver = confirmState.resolver;
        confirmState.resolver = null;
        if (resolver) resolver(result);
    }

    window.SiperitDialog = {
        confirm(options = {}) {
            const modal = document.getElementById('modal-app-confirm');
            if (!modal) return Promise.resolve({ confirmed: false, note: '' });

            const {
                title = 'Konfirmasi',
                message = '',
                type = 'warning',
                detailsHtml = '',
                confirmText = 'Konfirmasi',
                cancelText = 'Batal',
                noteLabel = '',
                notePlaceholder = 'Tulis catatan...',
                noteHelp = '',
                noteRequired = false,
                noteDefault = '',
            } = options;

            const style = setConfirmStyle(type);
            document.getElementById('app-confirm-title').textContent = title;
            document.getElementById('app-confirm-message').textContent = message;
            const iconBox = document.getElementById('app-confirm-icon-container');
            iconBox.className = `w-11 h-11 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center shadow-lg shrink-0 ${style.box}`;
            document.getElementById('app-confirm-icon').setAttribute('data-lucide', style.icon);

            const details = document.getElementById('app-confirm-details');
            if (detailsHtml) { details.innerHTML = detailsHtml; details.classList.remove('hidden'); }
            else { details.innerHTML = ''; details.classList.add('hidden'); }

            const noteWrap = document.getElementById('app-confirm-note-wrap');
            const noteInput = document.getElementById('app-confirm-note');
            const noteHelpEl = document.getElementById('app-confirm-note-help');
            if (noteLabel) {
                document.getElementById('app-confirm-note-label').textContent = noteLabel;
                noteInput.value = noteDefault || '';
                noteInput.placeholder = notePlaceholder;
                noteInput.required = !!noteRequired;
                noteWrap.classList.remove('hidden');
                if (noteHelp) { noteHelpEl.textContent = noteHelp; noteHelpEl.classList.remove('hidden'); }
                else { noteHelpEl.textContent = ''; noteHelpEl.classList.add('hidden'); }
            } else {
                noteWrap.classList.add('hidden');
                noteInput.value = '';
                noteInput.required = false;
            }

            const cancelBtn = document.getElementById('app-confirm-cancel-btn');
            const submitBtn = document.getElementById('app-confirm-submit-btn');
            cancelBtn.textContent = cancelText;
            submitBtn.textContent = confirmText;
            submitBtn.disabled = false;
            submitBtn.className = `flex-1 py-2.5 font-bold text-xs rounded-xl shadow-md transition-all ${style.btn}`;
            submitBtn.style.backgroundColor = style.btnBg || '';
            submitBtn.style.color = '#fff';
            submitBtn.onmouseenter = () => { submitBtn.style.backgroundColor = style.btnHoverBg || style.btnBg || ''; };
            submitBtn.onmouseleave = () => { submitBtn.style.backgroundColor = style.btnBg || ''; };

            modal.classList.remove('hidden');
            if (window.lucide?.createIcons) window.lucide.createIcons();
            setTimeout(() => (noteLabel ? noteInput : submitBtn)?.focus(), 50);

            return new Promise((resolve) => { confirmState.resolver = resolve; });
        },
        submitConfirm() {
            const noteWrap = document.getElementById('app-confirm-note-wrap');
            const noteInput = document.getElementById('app-confirm-note');
            const note = noteInput?.value?.trim() || '';
            if (noteWrap && !noteWrap.classList.contains('hidden') && noteInput?.required && !note) {
                noteInput.focus();
                noteInput.classList.add('border-red-400');
                setTimeout(() => noteInput.classList.remove('border-red-400'), 1200);
                return;
            }
            closeConfirm({ confirmed: true, note });
        },
        cancelConfirm() {
            closeConfirm({ confirmed: false, note: '' });
        }
    };

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        const modal = document.getElementById('modal-app-confirm');
        if (modal && !modal.classList.contains('hidden')) {
            e.preventDefault();
            window.SiperitDialog.cancelConfirm();
        }
    });

    document.getElementById('modal-app-confirm')?.addEventListener('click', (e) => {
        if (e.target?.id === 'modal-app-confirm') window.SiperitDialog.cancelConfirm();
    });
})();
