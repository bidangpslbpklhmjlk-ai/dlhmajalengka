/**
 * Manajemen auth & profil - terintegrasi database (assets/js/auth.js).
 * Menangani cek sesi, alur login/profil, dialog, dan pengelolaan foto.
 */

/** @type {string} Foto profil default netral (bukan data user hardcode). */
const DEFAULT_PROFILE_PHOTO = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96"%3E%3Crect width="96" height="96" fill="%23e2e8f0"/%3E%3Ccircle cx="48" cy="36" r="18" fill="%2394a3b8"/%3E%3Cellipse cx="48" cy="82" rx="28" ry="20" fill="%2394a3b8"/%3E%3C/svg%3E';

// Closed registration: akun dibuat dan dikelola Administrator.

/**
 * Terjemahkan nama file endpoint auth legacy ke URL API.
 * @param {string} file - Nama file endpoint legacy.
 * @returns {string}
 */
function siperitApiUrl(file) {
    const base = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.api)
        || `${window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/'))}/api`;
    const ROUTE_MAP = {
        'login.php': '/login',
        'profile.php': '/profile',
        'session.php': '/session'
    };
    return `${base}${ROUTE_MAP[file] || '/' + file}`;
}

/**
 * Ambil token CSRF dari meta tag atau cookie XSRF-TOKEN.
 * @returns {string}
 */
function siperitCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) return meta.getAttribute('content');

    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Tentukan apakah halaman saat ini adalah halaman login.
 * @returns {boolean}
 */
function isLoginPage() {
    if (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.login) {
        try {
            // SIPERIT_ROUTES.login berupa URL penuh — bandingkan path-nya saja
            return window.location.pathname === new URL(window.SIPERIT_ROUTES.login).pathname;
        } catch (e) {
            // URL tidak valid — lanjut ke fallback lama
        }
    }
    return window.location.pathname.includes('login.html');
}

/**
 * Cek status sesi server lalu arahkan/refresh UI sesuai kondisi.
 * @returns {Promise<void>}
 */
async function checkAuthSession() {
    const loginUrl = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.login) || 'login.html';
    const appUrl = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.app) || 'index.html';

    let authenticated = false;
    let user = null;

    try {
        const response = await fetch(siperitApiUrl('session.php'), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        });
        if (response.ok) {
            const result = await response.json();
            authenticated = !!result.authenticated;
            user = result.user || null;
        }

        if (authenticated) {
            if (user) {
                localStorage.setItem('siperit_current_user', JSON.stringify(user));
                // Identitas navigasi diambil dari respons sesi database, bukan dari
                // localStorage lama atau data fallback.
                updateNavUserProfile(user);
            }
            localStorage.setItem('siperit_is_logged_in', 'true');
            localStorage.removeItem('siperit_api_token'); // bypass token lama
            if (isLoginPage()) window.location.href = appUrl;
            return;
        }

        clearLocalSession();
        if (!isLoginPage()) window.location.href = loginUrl;
    } catch (err) {
        console.error("Gagal memeriksa sesi login:", err);
    } finally {
        // Dashboard menunggu sinyal ini sebelum membuka skeleton, supaya
        // identitas pengguna sudah berasal dari database.
        window.siperitSessionReady = true;
        window.dispatchEvent(new CustomEvent('siperit:session-ready'));
    }
}

/** Bersihkan metadata sesi lokal dari localStorage. */
function clearLocalSession() {
    localStorage.removeItem('siperit_is_logged_in');
    localStorage.removeItem('siperit_current_user');
    localStorage.removeItem('siperit_api_token'); // token legacy tidak dipakai lagi
}

/** @type {boolean} Guard to prevent duplicate session-expiry handling. */
let sessionExpiryHandled = false;
/**
 * Tangani sesi kedaluwarsa/tidak valid dengan membersihkan state lokal dan redirect ke login.
 */
function handleSessionExpired() {
    if (sessionExpiryHandled) return;
    sessionExpiryHandled = true;
    clearLocalSession();
    if (!isLoginPage()) {
        if (typeof showCustomAlert === 'function') {
            showCustomAlert("Sesi Berakhir", "Sesi login Anda tidak valid lagi. Silakan login kembali.", [], "warning");
        }
        const loginUrl = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.login) || 'login.html';
        setTimeout(() => { window.location.href = loginUrl; }, 600);
    }
}

/** Minta konfirmasi user sebelum logout. */
function handleLogout() {
    openWarningModal({
        title: 'KONFIRMASI KELUAR APLIKASI',
        message: 'Apakah Anda yakin ingin keluar dari aplikasi SIPERIT SAMPAH?',
        cancelLabel: 'Batal',
        confirmLabel: 'Ya, Keluar',
        onConfirm: executeLogout
    });
}

/**
 * Jalankan logout: cabut sesi server bila memungkinkan, bersihkan state lokal, lalu redirect.
 * @returns {Promise<void>}
 */
async function executeLogout() {
    // Hapus sesi di server agar cookie tidak tetap valid.
    // State lokal tetap dibersihkan walaupun server sedang tidak tercapai.
    if (window.ApiService && typeof window.ApiService.logout === 'function') {
        try {
            await window.ApiService.logout();
        } catch (err) {
            console.error("Gagal mencabut sesi server saat logout:", err);
        }
    }
    clearLocalSession();
    window.location.href = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.login) || 'login.html';
}

/**
 * Tampilkan atau sembunyikan modal dengan class hidden.
 * @param {string} modalId - ID elemen modal.
 * @param {boolean} show - Apakah modal ditampilkan.
 */
function toggleModal(modalId, show) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    if (show) modal.classList.remove('hidden');
    else modal.classList.add('hidden');
}

// Perilaku dialog aksesibel yang dipakai bersama oleh halaman login dan dashboard.
// Fokus dipindahkan saat dialog terbuka, dikunci di dalam dialog, lalu
// dikembalikan ke elemen pemicu saat dialog ditutup. Stack mendukung dialog
// bertumpuk (mis. pemilih foto di atas modal profil).
const accessibleDialogStack = [];

/**
 * Ambil elemen fokus yang terlihat di dalam dialog.
 * @param {HTMLElement} dialog - Dialog element.
 * @returns {HTMLElement[]}
 */
function getVisibleFocusableElements(dialog) {
    return Array.from(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    )).filter((element) => {
        if (element.getClientRects().length === 0) return false;
        return window.getComputedStyle(element).visibility !== 'hidden';
    });
}

/**
 * Fokuskan kontrol pertama yang bisa difokuskan di dalam dialog.
 * @param {HTMLElement} dialog - Dialog element.
 */
function focusFirstDialogControl(dialog) {
    const focusableElements = getVisibleFocusableElements(dialog);
    const firstControl = focusableElements[0] || dialog;
    firstControl.focus({ preventScroll: true });
}

/**
 * Ambil dialog aksesibel aktif paling atas dari stack.
 * @returns {HTMLElement|null}
 */
function getActiveAccessibleDialog() {
    return accessibleDialogStack.length > 0
        ? accessibleDialogStack[accessibleDialogStack.length - 1].dialog
        : null;
}

/** Tutup dialog aksesibel aktif paling atas lewat tombol close-nya. */
function closeActiveAccessibleDialog() {
    const activeDialog = getActiveAccessibleDialog();
    if (!activeDialog) return;
    const closeButton = activeDialog.querySelector('[data-dialog-close]');
    if (closeButton) closeButton.click();
}

/**
 * Inisialisasi focus trap, stacking, dan penanganan Escape untuk dialog aksesibel.
 */
function initializeAccessibleDialogs() {
    const dialogs = document.querySelectorAll('[role="dialog"][aria-modal="true"]');
    if (!dialogs.length) return;

    dialogs.forEach((dialog) => {
        if (!dialog.hasAttribute('tabindex')) dialog.setAttribute('tabindex', '-1');

        const observer = new MutationObserver(() => {
            const isOpen = !dialog.classList.contains('hidden');
            const stackIndex = accessibleDialogStack.findIndex((entry) => entry.dialog === dialog);

            if (isOpen && stackIndex === -1) {
                accessibleDialogStack.push({ dialog, trigger: document.activeElement });
                focusFirstDialogControl(dialog);
            } else if (!isOpen && stackIndex !== -1) {
                const [removed] = accessibleDialogStack.splice(stackIndex, 1);
                const activeDialog = getActiveAccessibleDialog();
                if (activeDialog) {
                    focusFirstDialogControl(activeDialog);
                } else if (removed && removed.trigger && typeof removed.trigger.focus === 'function') {
                    removed.trigger.focus({ preventScroll: true });
                }
            }
        });

        observer.observe(dialog, { attributes: true, attributeFilter: ['class'] });
    });

    document.addEventListener('keydown', (event) => {
        const activeDialog = getActiveAccessibleDialog();
        if (!activeDialog) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            closeActiveAccessibleDialog();
            return;
        }

        if (event.key !== 'Tab') return;
        const focusableElements = getVisibleFocusableElements(activeDialog);
        if (!focusableElements.length) {
            event.preventDefault();
            activeDialog.focus({ preventScroll: true });
            return;
        }

        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (event.shiftKey && document.activeElement === firstElement) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeAccessibleDialogs, { once: true });
} else {
    initializeAccessibleDialogs();
}

/**
 * Toggle visibilitas input password dan ikonnya.
 * @param {string} inputId - ID input password.
 * @param {string} iconId - ID elemen ikon.
 */
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.setAttribute('data-lucide', 'eye-off');
    } else {
        input.type = 'password';
        icon.setAttribute('data-lucide', 'eye');
    }
    if (window.lucide) lucide.createIcons();
}

/**
 * Tampilkan modal alert custom dengan daftar detail opsional.
 * @param {string} title - Judul alert.
 * @param {string} message - Pesan alert.
 * @param {string[]} [errorList=[]] - Baris detail opsional.
 * @param {'error'|'success'|'warning'} [type='error'] - Tipe alert.
 */
function showCustomAlert(title, message, errorList = [], type = 'error') {
    const modal = document.getElementById('modal-alert-custom');
    const titleEl = document.getElementById('alert-title');
    const msgEl = document.getElementById('alert-message');
    const detailsBox = document.getElementById('alert-details-box');
    const detailsList = document.getElementById('alert-details-list');
    const iconContainer = document.getElementById('alert-icon-container');
    const iconEl = document.getElementById('alert-icon');

    if (!modal) return;

    if (titleEl) titleEl.innerText = title;
    if (msgEl) msgEl.innerText = message;

    if (type === 'success') {
        iconContainer.className = "w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg bg-emerald-100 text-emerald-600";
        iconEl.setAttribute('data-lucide', 'check-circle-2');
    } else if (type === 'warning') {
        iconContainer.className = "w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg bg-amber-100 text-amber-600";
        iconEl.setAttribute('data-lucide', 'alert-triangle');
    } else {
        iconContainer.className = "w-14 h-14 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg bg-red-100 text-red-600";
        iconEl.setAttribute('data-lucide', 'shield-alert');
    }

    if (errorList && errorList.length > 0) {
        detailsBox.classList.remove('hidden');
        detailsList.innerHTML = '';
        errorList.forEach(err => {
            const li = document.createElement('li');
            li.innerText = err;
            detailsList.appendChild(li);
        });
    } else {
        detailsBox.classList.add('hidden');
    }

    if (window.lucide) lucide.createIcons();
    modal.classList.remove('hidden');
}

/** Tutup modal alert custom. */
function closeCustomAlert() {
    const modal = document.getElementById('modal-alert-custom');
    if (modal) modal.classList.add('hidden');
}

function openForgotPasswordModal() {
    const modal = document.getElementById('modal-forgot-password');
    if (!modal) return;
    const email = document.getElementById('forgot-email');
    const phone = document.getElementById('forgot-phone');
    const note = document.getElementById('forgot-note');
    if (email) email.value = document.getElementById('login-identifier')?.value?.trim() || '';
    if (phone) phone.value = '';
    if (note) note.value = '';
    modal.classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
}

function closeForgotPasswordModal() {
    const modal = document.getElementById('modal-forgot-password');
    if (modal) modal.classList.add('hidden');
}

async function handleForgotPasswordSubmit(event) {
    event.preventDefault();
    const email = document.getElementById('forgot-email')?.value.trim().toLowerCase();
    const phone = document.getElementById('forgot-phone')?.value.trim();
    const note = document.getElementById('forgot-note')?.value.trim();
    if (!email || !email.includes('@')) {
        showCustomAlert('Email Tidak Valid', 'Masukkan email akun yang valid.', [], 'warning');
        return;
    }

    const btn = document.getElementById('forgot-submit-btn');
    if (btn) { btn.disabled = true; btn.textContent = 'Mengirim...'; }
    try {
        const base = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.api) || 'api';
        const response = await fetch(`${base.replace(/\/$/, '')}/password/forgot-request`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': siperitCsrfToken() },
            credentials: 'same-origin',
            body: JSON.stringify({ email, phone: phone || null, note: note || null })
        });
        const result = await response.json().catch(() => ({}));
        closeForgotPasswordModal();
        if (response.ok && result.success) {
            showCustomAlert('Permintaan Terkirim', result.message || 'Jika akun terdaftar, permintaan reset password telah diteruskan ke administrator.', [], 'success');
        } else {
            showCustomAlert('Gagal Mengirim', result.message || 'Permintaan reset password gagal dikirim. Silakan coba lagi.', [], 'error');
        }
    } catch (err) {
        console.error('Gagal mengirim permintaan reset password:', err);
        closeForgotPasswordModal();
        showCustomAlert('Koneksi Gagal', 'Server tidak dapat dihubungi. Silakan coba lagi.', [], 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Kirim Permintaan'; }
    }
}

/**
 * Tangani submit form login ke autentikasi sesi backend.
 * @param {Event} event - Submit event.
 * @returns {Promise<void>}
 */
async function handleLoginSubmit(event) {
    event.preventDefault();
    const emailInput = document.getElementById('login-identifier')?.value.trim().toLowerCase();
    const passwordInput = document.getElementById('login-password')?.value;

    if (!emailInput || !emailInput.includes('@') || !emailInput.includes('.')) {
        showCustomAlert(
            "Format Email Tidak Valid",
            "Login harus menggunakan format email aktif yang valid dan menyertakan karakter '@'.",
            ["Alamat email tidak memiliki simbol '@' atau domain yang benar."],
            "warning"
        );
        return;
    }

    try {
        const response = await fetch(siperitApiUrl('login.php'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': siperitCsrfToken() },
            credentials: 'same-origin',
            body: JSON.stringify({ email: emailInput, password: passwordInput })
        });
        const result = await response.json();

        if (result.success) {
            triggerLandingLoader(() => {
                localStorage.setItem('siperit_is_logged_in', 'true');
                localStorage.setItem('siperit_current_user', JSON.stringify(result.user));
                localStorage.removeItem('siperit_api_token'); // token legacy tidak dipakai lagi
                window.location.href = (window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.app) || 'index.html';
            });
        } else {
            showCustomAlert("Gagal Login", result.message, [], "error");
        }
    } catch (err) {
        console.error("Gagal terhubung ke API Login:", err);
        // Login wajib lewat backend agar sesi identitas & pemilik data dibuat.
        showCustomAlert(
            "Koneksi Gagal",
            "Server tidak dapat dihubungi. Login memerlukan koneksi ke database agar data akun Anda terpisah dengan aman.",
            [],
            "error"
        );
    }
}

// MANAGEMENT EDIT PROFIL USER
let selectedProfilePhoto = null;

// Sumber foto profil yang dipilih pengguna sebelum disimpan ke database.
const PROFILE_PHOTO_MAX_BYTES = 2 * 1024 * 1024;
const PROFILE_PHOTO_MIMES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
let savedProfilePhoto = null;
let cameraStream = null;
let cameraCapturedDataUrl = null;

/**
 * Ubah referensi foto profil tersimpan menjadi URL yang bisa ditampilkan.
 * @param {string|null|undefined} photo - Stored photo path or URL.
 * @returns {string}
 */
function resolveProfilePhoto(photo) {
    const fallback = DEFAULT_PROFILE_PHOTO;
    if (!photo) return fallback;
    if (/^(https?:|data:|blob:)/i.test(photo)) return photo;
    const base = ((window.SIPERIT_ROUTES && window.SIPERIT_ROUTES.app) || '').replace(/\/+$/, '');
    return `${base}/${String(photo).replace(/^\/+/, '')}`;
}

/**
 * Refresh profil user saat ini dari database lalu perbarui cache/UI lokal.
 * @returns {Promise<void>}
 */
async function refreshUserProfileFromDb() {
    let cached = null;
    try {
        const raw = localStorage.getItem('siperit_current_user');
        cached = raw ? JSON.parse(raw) : null;
    } catch (e) {
        cached = null;
    }
    if (!cached || !cached.id) return;

    try {
        const res = await fetch(siperitApiUrl('profile.php'), {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': siperitCsrfToken() },
            credentials: 'same-origin'
        });
        if (res.status === 401 || res.status === 419) {
            if (typeof handleSessionExpired === 'function') handleSessionExpired();
            return;
        }
        if (!res.ok) return; // DB tidak terjangkau: pakai cache lokal
        const result = await res.json();
        if (!result.success || !result.user) return;

        localStorage.setItem('siperit_current_user', JSON.stringify({ ...cached, ...result.user }));
        updateNavUserProfile();
    } catch (err) {
        console.error("Gagal memuat profil terbaru dari database:", err);
    }
}

/**
 * Buka modal profil dengan data profil terbaru dari database.
 * @returns {Promise<void>}
 */
async function openProfileModal() {
    // Selalu tampilkan data terbaru dari database sebelum form diisi.
    await refreshUserProfileFromDb();

    const raw = localStorage.getItem('siperit_current_user');
    let user = {};
    try {
        user = raw ? JSON.parse(raw) || {} : {};
    } catch (e) {
        user = {};
    }

    const fullnameInput = document.getElementById('edit-fullname');
    const emailInput = document.getElementById('edit-email');
    const phoneInput = document.getElementById('edit-phone');
    const bioInput = document.getElementById('edit-bio');
    const previewImg = document.getElementById('profile-preview-img');

    if (fullnameInput) fullnameInput.value = user.fullname || '';
    if (emailInput) emailInput.value = user.email || '';
    if (phoneInput) phoneInput.value = user.phone || '';
    if (bioInput) bioInput.value = user.bio || '';
    if (previewImg) previewImg.src = resolveProfilePhoto(user.photo);

    savedProfilePhoto = user.photo || null;
    selectedProfilePhoto = savedProfilePhoto;
    showProfilePhotoError('');
    syncProfilePhotoButtons(false);
    toggleModal('modal-edit-profile', true);
    if (window.lucide) lucide.createIcons();
}

/** Tutup modal profil dan reset state foto/kamera terkait. */
function closeProfileModal() {
    cancelCameraCapture();
    closePhotoSourceChooser();
    toggleModal('modal-edit-profile', false);
}

/**
 * Tampilkan atau bersihkan pesan error validasi foto profil.
 * @param {string} message - Error message.
 */
function showProfilePhotoError(message) {
    const el = document.getElementById('profile-photo-error');
    if (!el) return;
    el.textContent = message || '';
    el.classList.toggle('hidden', !message);
}

/**
 * Atur tombol aksi foto profil berdasarkan ada/tidaknya foto baru.
 * @param {boolean} hasNewPhoto - Apakah ada foto baru yang dipilih.
 */
function syncProfilePhotoButtons(hasNewPhoto) {
    ['btn-retake-photo', 'btn-cancel-photo'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('hidden', !hasNewPhoto);
    });
}

/**
 * Set preview foto profil yang dipilih dan tandai sebagai belum disimpan.
 * @param {string} dataUrl - Data URL gambar.
 */
function setProfilePhotoPreview(dataUrl) {
    selectedProfilePhoto = dataUrl;
    const previewImg = document.getElementById('profile-preview-img');
    if (previewImg) previewImg.src = dataUrl;
    showProfilePhotoError('');
    syncProfilePhotoButtons(true);
}

/** Batalkan foto profil baru yang dipilih dan kembalikan foto tersimpan. */
function cancelSelectedProfilePhoto() {
    selectedProfilePhoto = savedProfilePhoto;
    const previewImg = document.getElementById('profile-preview-img');
    if (previewImg) previewImg.src = resolveProfilePhoto(savedProfilePhoto);
    ['input-profile-photo', 'input-profile-camera'].forEach((id) => {
        const input = document.getElementById(id);
        if (input) input.value = '';
    });
    showProfilePhotoError('');
    syncProfilePhotoButtons(false);
}

/**
 * Validasi format dan ukuran data URL foto profil.
 * @param {string} dataUrl - Data URL gambar.
 * @returns {string|null} Pesan error, atau null jika valid.
 */
function validateProfilePhotoDataUrl(dataUrl) {
    const match = /^data:([^;,]+);base64,(.+)$/s.exec(dataUrl || '');
    if (!match || !PROFILE_PHOTO_MIMES.includes(match[1])) {
        return 'Format foto harus PNG, JPG, WEBP, atau GIF.';
    }
    const bytes = Math.floor((match[2].length * 3) / 4);
    if (bytes > PROFILE_PHOTO_MAX_BYTES) {
        return 'Ukuran foto maksimal 2 MB.';
    }
    return null;
}

/**
 * Tangani upload/preview file input foto profil.
 * @param {Event} event - File input change event.
 */
function previewImageUpload(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;

    if (!PROFILE_PHOTO_MIMES.includes(file.type)) {
        showProfilePhotoError('Format foto harus PNG, JPG, WEBP, atau GIF.');
        event.target.value = '';
        return;
    }
    if (file.size > PROFILE_PHOTO_MAX_BYTES) {
        showProfilePhotoError('Ukuran foto maksimal 2 MB.');
        event.target.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function (e) {
        const error = validateProfilePhotoDataUrl(String(e.target.result));
        if (error) {
            showProfilePhotoError(error);
            return;
        }
        setProfilePhotoPreview(String(e.target.result));
    };
    reader.onerror = function () {
        showProfilePhotoError('File foto tidak dapat dibaca.');
    };
    reader.readAsDataURL(file);
    event.target.value = '';
}

/** Buka modal pemilihan sumber foto profil. */
function openPhotoSourceChooser() {
    const modal = document.getElementById('modal-photo-source');
    if (!modal) return;
    modal.classList.remove('hidden');
    if (window.lucide) lucide.createIcons();
}

/** Tutup modal pemilihan sumber foto profil. */
function closePhotoSourceChooser() {
    const modal = document.getElementById('modal-photo-source');
    if (modal) modal.classList.add('hidden');
}

/** Pilih sumber foto galeri lalu buka input file. */
function chooseGalleryPhoto() {
    closePhotoSourceChooser();
    const input = document.getElementById('input-profile-photo');
    if (input) input.click();
}

/**
 * Perbarui state UI modal ambil foto kamera.
 * @param {'live'|'preview'|'error'} state - State UI kamera.
 */
function setCameraState(state) {
    const video = document.getElementById('camera-video');
    const canvas = document.getElementById('camera-canvas');
    const error = document.getElementById('camera-error');
    const buttons = {
        shoot: document.getElementById('btn-camera-shoot'),
        retake: document.getElementById('btn-camera-retake'),
        use: document.getElementById('btn-camera-use'),
        fallback: document.getElementById('btn-camera-fallback'),
    };
    // Nama state (live/preview/error) tidak sama dengan ID tombol, jadi petakan
    // secara eksplisit agar tombol ambil foto tidak ikut tersembunyi saat live.
    const visibleButtons = {
        live: ['shoot'],
        preview: ['retake', 'use'],
        error: ['fallback'],
    }[state] || [];

    if (video) video.classList.toggle('hidden', state !== 'live');
    if (canvas) canvas.classList.toggle('hidden', state !== 'preview');
    if (error) error.classList.toggle('hidden', state !== 'error');
    Object.entries(buttons).forEach(([key, el]) => {
        if (el) el.classList.toggle('hidden', !visibleButtons.includes(key));
    });
    if (window.lucide) lucide.createIcons();
}

/** Hentikan stream kamera aktif dan lepas dari elemen video. */
function stopCameraStream() {
    if (cameraStream) {
        cameraStream.getTracks().forEach((track) => track.stop());
        cameraStream = null;
    }
    const video = document.getElementById('camera-video');
    if (video) video.srcObject = null;
}

/**
 * Mulai alur ambil foto kamera memakai getUserMedia bila tersedia.
 * @returns {Promise<void>}
 */
async function startCameraCapture() {
    closePhotoSourceChooser();
    const modal = document.getElementById('modal-camera-capture');
    if (!modal) return;

    stopCameraStream();
    cameraCapturedDataUrl = null;
    modal.classList.remove('hidden');

    const secure = window.isSecureContext;
    const media = navigator.mediaDevices && navigator.mediaDevices.getUserMedia;
    if (!secure || typeof media !== 'function') {
        const error = document.getElementById('camera-error');
        if (error) {
            error.textContent = secure
                ? 'Kamera langsung tidak didukung browser ini. Gunakan tombol kamera perangkat / galeri.'
                : 'Kamera langsung memerlukan HTTPS atau localhost. Gunakan tombol kamera perangkat / galeri.';
        }
        setCameraState('error');
        return;
    }

    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        const video = document.getElementById('camera-video');
        if (!video) throw new Error('Elemen video tidak ditemukan.');
        video.srcObject = cameraStream;
        await video.play();
        setCameraState('live');
    } catch (err) {
        console.error('Akses kamera ditolak atau gagal:', err);
        stopCameraStream();
        const error = document.getElementById('camera-error');
        if (error) {
            error.textContent = 'Izin kamera ditolak atau kamera tidak tersedia. Anda tetap dapat memilih dari galeri atau memakai kamera perangkat.';
        }
        setCameraState('error');
    }
}

/** Ambil frame kamera saat ini menjadi gambar preview. */
function captureCameraPhoto() {
    const video = document.getElementById('camera-video');
    const canvas = document.getElementById('camera-canvas');
    if (!video || !canvas || !video.videoWidth || !video.videoHeight) {
        const error = document.getElementById('camera-error');
        if (error) error.textContent = 'Kamera belum siap. Silakan coba lagi.';
        setCameraState('error');
        return;
    }

    const maxSide = 1280;
    const scale = Math.min(1, maxSide / Math.max(video.videoWidth, video.videoHeight));
    canvas.width = Math.round(video.videoWidth * scale);
    canvas.height = Math.round(video.videoHeight * scale);
    const context = canvas.getContext('2d');
    if (context) context.drawImage(video, 0, 0, canvas.width, canvas.height);

    let dataUrl = canvas.toDataURL('image/jpeg', 0.9);
    if (validateProfilePhotoDataUrl(dataUrl)) {
        dataUrl = canvas.toDataURL('image/jpeg', 0.7);
    }

    const error = validateProfilePhotoDataUrl(dataUrl);
    if (error) {
        const errorEl = document.getElementById('camera-error');
        if (errorEl) errorEl.textContent = error;
        setCameraState('error');
        stopCameraStream();
        return;
    }

    cameraCapturedDataUrl = dataUrl;
    stopCameraStream();
    setCameraState('preview');
}

/** Konfirmasi foto hasil kamera sebagai foto profil yang dipilih. */
function confirmCameraPhoto() {
    if (cameraCapturedDataUrl) setProfilePhotoPreview(cameraCapturedDataUrl);
    cancelCameraCapture();
}

/** Batalkan alur ambil foto kamera dan tutup modal. */
function cancelCameraCapture() {
    stopCameraStream();
    cameraCapturedDataUrl = null;
    const modal = document.getElementById('modal-camera-capture');
    if (modal) modal.classList.add('hidden');
}

/** Gunakan input kamera perangkat sebagai fallback saat ambil foto langsung tidak tersedia. */
function useDeviceCameraFallback() {
    cancelCameraCapture();
    const input = document.getElementById('input-profile-camera');
    if (input) input.click();
}

/**
 * Kirim payload profil ke backend setelah validasi selesai.
 * @param {object} payload - Payload profil.
 * @returns {Promise<void>}
 */
async function submitProfileSave(payload) {
    try {
        const res = await fetch(siperitApiUrl('profile.php'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': siperitCsrfToken()
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });
        const result = await res.json().catch(() => ({}));

        if (!res.ok || !result.success) {
            showCustomAlert(
                "Gagal Menyimpan Profil",
                result.message || "Data profil gagal disimpan ke database. Silakan coba lagi.",
                [],
                "error"
            );
            return;
        }

        localStorage.setItem('siperit_current_user', JSON.stringify(result.user));
        updateNavUserProfile();
        closeProfileModal();
        showCustomAlert("Profil Diperbarui", "Data profil Anda berhasil disimpan secara permanen.", [], "success");
    } catch (err) {
        console.error("Gagal terhubung ke API Profile:", err);
        showCustomAlert(
            "Koneksi Gagal",
            "Data profil tidak dapat disimpan karena koneksi ke server terputus. Perubahan belum tersimpan.",
            [],
            "error"
        );
    }
}

/**
 * Validasi dan kirim perubahan profil ke backend.
 * @param {Event} event - Submit event.
 * @returns {Promise<void>}
 */
async function handleSaveProfile(event) {
    event.preventDefault();

    const raw = localStorage.getItem('siperit_current_user');
    let user = {};
    try {
        user = raw ? JSON.parse(raw) || {} : {};
    } catch (e) {
        user = {};
    }

    const fullnameInput = document.getElementById('edit-fullname');
    const emailInput = document.getElementById('edit-email');
    const phoneInput = document.getElementById('edit-phone');
    const bioInput = document.getElementById('edit-bio');

    const newFullname = fullnameInput ? fullnameInput.value.trim().toUpperCase() : user.fullname;
    const newEmail = emailInput ? emailInput.value.trim().toLowerCase() : user.email;
    const newPhone = phoneInput ? phoneInput.value.trim() : user.phone;
    const newBio = bioInput ? bioInput.value.trim() : user.bio;

    if (!newEmail || !newEmail.includes('@') || !newEmail.includes('.')) {
        showCustomAlert("Email Tidak Valid", "Alamat email harus menyertakan karakter '@' dan domain yang valid.", [], "warning");
        return;
    }

    if (selectedProfilePhoto) {
        user.photo = selectedProfilePhoto;
    }

    const payload = {
        fullname: newFullname,
        email: newEmail,
        phone: newPhone,
        bio: newBio,
        photo: user.photo
    };

    await submitProfileSave(payload);
}

/**
 * Perbarui nama/foto user di navbar dari payload database atau sesi cache.
 * @param {object|null} [userFromDatabase=null] - User payload from server.
 */
function updateNavUserProfile(userFromDatabase = null) {
    let user = userFromDatabase;
    if (!user) {
        const raw = localStorage.getItem('siperit_current_user');
        user = raw ? JSON.parse(raw) : null;
    }

    // Jangan pernah menggambar identitas dummy sebelum data database tersedia.
    if (!user || !user.id) return;

    const navName = document.getElementById('nav-user-name');
    const navPhoto = document.getElementById('nav-user-photo');

    if (navName) navName.innerText = user.fullname || 'USER';
    if (navPhoto) navPhoto.src = resolveProfilePhoto(user.photo);
}

/**
 * Tampilkan animasi loader landing lalu jalankan callback saat selesai.
 * @param {Function} onCompleteCallback - Callback setelah loader selesai.
 */
function triggerLandingLoader(onCompleteCallback) {
    const loader = document.getElementById('landing-loader');
    const progressBar = document.getElementById('loader-progress-bar');
    const percentageText = document.getElementById('loader-percentage');
    const statusText = document.getElementById('loader-status-text');

    if (!loader) {
        if (typeof onCompleteCallback === 'function') onCompleteCallback();
        return;
    }

    loader.classList.remove('hidden');
    loader.classList.remove('opacity-0');
    loader.classList.add('opacity-100');

    let progress = 0;
    const statusMessages = [
        { pct: 20, text: "Memverifikasi Akses Akun..." },
        { pct: 50, text: "Menghubungkan ke Database DLH..." },
        { pct: 80, text: "Memuat Data Ritasi Armada..." },
        { pct: 100, text: "Membuka Dashboard Analytics..." }
    ];

    const interval = setInterval(() => {
        progress += Math.floor(Math.random() * 10) + 8;
        if (progress > 100) progress = 100;

        if (progressBar) progressBar.style.width = `${progress}%`;
        if (percentageText) percentageText.innerText = `${progress}%`;

        const currentStatus = statusMessages.find(s => progress <= s.pct);
        if (currentStatus && statusText) {
            statusText.innerText = currentStatus.text;
        }

        if (progress >= 100) {
            clearInterval(interval);
            setTimeout(() => {
                loader.classList.remove('opacity-100');
                loader.classList.add('opacity-0');
                setTimeout(() => {
                    loader.classList.add('hidden');
                    if (typeof onCompleteCallback === 'function') {
                        onCompleteCallback();
                    }
                }, 700);
            }, 300);
        }
    }, 700);
}

document.addEventListener('DOMContentLoaded', () => {
    checkAuthSession();
    // Sinkronkan tampilan profil dengan data terbaru di database.
    refreshUserProfileFromDb();
});