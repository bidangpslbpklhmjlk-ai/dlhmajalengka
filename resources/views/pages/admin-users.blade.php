{{-- Halaman manajemen akun dan monitoring pengguna untuk administrator. --}}
@extends('layouts.app')

@section('content')
<div class="space-y-4 pb-8">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Total Pengguna</p>
            <p id="adm-stat-total" class="text-2xl font-extrabold text-slate-900 mt-1">-</p>
            <p class="text-[11px] text-slate-500 mt-1"><span id="adm-stat-admin">-</span> admin · <span id="adm-stat-petugas">-</span> petugas</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Status Akun</p>
            <p class="text-lg font-extrabold mt-1"><span id="adm-stat-active" class="text-emerald-600">-</span></p>
            <p class="text-[11px] text-slate-500 mt-1"><span id="adm-stat-disabled">-</span> dinonaktifkan · <span id="adm-stat-never-login">-</span> belum login</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Periode Ritasi</p>
            <p id="adm-stat-periods" class="text-2xl font-extrabold text-slate-900 mt-1">-</p>
            <p class="text-[11px] text-slate-500 mt-1"><span id="adm-stat-open-periods">-</span> terbuka · <span id="adm-stat-today-periods">-</span> hari ini</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Total Ritasi</p>
            <p id="adm-stat-ritasi" class="text-2xl font-extrabold text-blue-600 mt-1">-</p>
            <p class="text-[11px] text-slate-500 mt-1">Tonase: <span id="adm-stat-tonase">-</span></p>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Manajemen Akun Pengguna</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Administrator mengelola akun dan memantau aktivitas pengguna.</p>
                </div>
                <button type="button" onclick="openAdminUserModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span>Tambah Akun</span>
                </button>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 mb-4">
                <label for="admin-user-search" class="sr-only">Cari pengguna</label>
                <input id="admin-user-search" type="text" placeholder="Cari nama, email, telepon, atau peran..." class="flex-1 px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <label for="admin-user-role-filter" class="sr-only">Filter peran</label>
                <select id="admin-user-role-filter" class="px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                    <option value="">Semua Peran</option>
                    <option value="admin">Administrator</option>
                    <option value="user">User/Petugas</option>
                </select>
                <label for="admin-user-status-filter" class="sr-only">Filter status</label>
                <select id="admin-user-status-filter" class="px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Tidak Aktif</option>
                    <option value="disabled">Dinonaktifkan</option>
                    <option value="never_login">Belum Pernah Login</option>
                </select>
            </div>

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                        <tr>
                            <th class="px-4 py-3">Pengguna</th>
                            <th class="px-4 py-3">Status / Login</th>
                            <th class="px-4 py-3">Statistik</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="admin-users-table-body" class="divide-y divide-slate-100 bg-white">
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Memuat data pengguna...</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between mt-3 text-xs text-slate-500">
                <div id="admin-users-meta">-</div>
                <div class="flex gap-2">
                    <button type="button" id="admin-users-prev" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Sebelumnya</button>
                    <button type="button" id="admin-users-next" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Berikutnya</button>
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
                <h3 class="text-sm font-extrabold text-slate-900 mb-3">Perlu Perhatian</h3>
                <div id="admin-attention" class="space-y-2 text-sm text-slate-500">Memuat...</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
                <h3 class="text-sm font-extrabold text-slate-900 mb-3">Aktivitas Terbaru</h3>
                <div id="admin-recent-activity" class="space-y-3 text-sm text-slate-500">Memuat aktivitas...</div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Rekap Monitoring Petugas</h3>
                <p class="text-xs text-slate-500 mt-1">Ringkasan aktivitas operasional per petugas.</p>
            </div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Rit</th>
                        <th class="px-4 py-3">Tonase</th>
                        <th class="px-4 py-3">Aktivitas Terakhir</th>
                    </tr>
                </thead>
                <tbody id="admin-petugas-recap-body" class="divide-y divide-slate-100 bg-white">
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Memuat rekap petugas...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Permintaan Reset Kata Sandi</h3>
                <p class="text-xs text-slate-500 mt-1">Permintaan dari user yang lupa kata sandi.</p>
            </div>
            <div class="text-xs text-slate-500">Menunggu: <span id="adm-reset-pending" class="font-bold text-amber-600">-</span></div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Pemohon</th>
                        <th class="px-4 py-3">Akun Terkait</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody id="admin-reset-requests-body" class="divide-y divide-slate-100 bg-white">
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Memuat permintaan reset kata sandi...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h3 class="text-sm font-extrabold text-slate-900">Audit Log Admin</h3>
                <p class="text-xs text-slate-500 mt-1">Riwayat tindakan administrator untuk akuntabilitas.</p>
            </div>
            <div class="flex gap-2">
                <input id="admin-audit-search" type="text" placeholder="Cari aksi/ringkasan..." class="px-3 py-2 bg-slate-50 border border-slate-300 rounded-xl text-xs focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <button type="button" id="admin-audit-refresh" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Muat</button>
            </div>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Aktor</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Ringkasan</th>
                    </tr>
                </thead>
                <tbody id="admin-audit-logs-body" class="divide-y divide-slate-100 bg-white">
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Memuat audit log...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between mt-3 text-xs text-slate-500">
            <div id="admin-audit-meta">-</div>
            <div class="flex gap-2">
                <button type="button" id="admin-audit-prev" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Sebelumnya</button>
                <button type="button" id="admin-audit-next" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Berikutnya</button>
            </div>
        </div>
    </div>
</div>

<div id="modal-admin-user" role="dialog" aria-modal="true" aria-label="Form akun pengguna" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 id="admin-user-modal-title" class="font-bold text-base text-slate-900">Tambah Akun Pengguna</h3>
                <p class="text-xs text-slate-500 mt-1">Masukkan email dan kata sandi. Data profil dapat dilengkapi setelah login.</p>
            </div>
            <button type="button" data-dialog-close onclick="toggleModal('modal-admin-user', false)" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="admin-user-form" onsubmit="handleAdminUserSubmit(event)" class="space-y-3">
            <input type="hidden" id="admin-user-id">
            <div class="admin-user-extra-field hidden">
                <label for="admin-user-fullname" class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input id="admin-user-fullname" type="text" required maxlength="120" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
            </div>
            <div>
                <label for="admin-user-email" class="block text-xs font-bold text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
                <input id="admin-user-email" type="email" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
            </div>
            <div>
                <label for="admin-user-password" class="block text-xs font-bold text-slate-700 mb-1">Kata Sandi <span id="admin-user-password-hint" class="font-normal text-slate-500">(wajib untuk akun baru)</span></label>
                <div class="relative">
                    <input id="admin-user-password" type="password" class="w-full px-3 pr-10 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none" autocomplete="new-password">
                    <button type="button" onclick="togglePasswordVisibility('admin-user-password', 'eye-admin-user-password')" aria-label="Tampilkan atau sembunyikan kata sandi" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700 p-0.5 focus:outline-none inline-flex items-center justify-center">
                        <i id="eye-admin-user-password" data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="text-[11px] text-slate-500 mt-1">Min 8 karakter, huruf besar, huruf kecil, angka, dan simbol.</p>
            </div>
            <div id="admin-user-password-confirm-wrap">
                <label for="admin-user-password-confirmation" class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Kata Sandi <span id="admin-user-password-confirm-hint" class="font-normal text-slate-500">(wajib saat mengisi kata sandi)</span></label>
                <div class="relative">
                    <input id="admin-user-password-confirmation" type="password" class="w-full px-3 pr-10 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none" autocomplete="new-password">
                    <button type="button" onclick="togglePasswordVisibility('admin-user-password-confirmation', 'eye-admin-user-password-confirmation')" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700 p-0.5 focus:outline-none inline-flex items-center justify-center">
                        <i id="eye-admin-user-password-confirmation" data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="admin-user-extra-field hidden">
                <div>
                    <label for="admin-user-phone" class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon <span class="text-red-500">*</span></label>
                    <input id="admin-user-phone" type="text" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="admin-user-role" class="block text-xs font-bold text-slate-700 mb-1">Jenis Peran <span class="text-red-500">*</span></label>
                    <select id="admin-user-role" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                        <option value="user">User</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" data-dialog-close onclick="toggleModal('modal-admin-user', false)" class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Batal</button>
                <button type="submit" id="admin-user-submit-btn" class="flex-1 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-admin-user-detail" role="dialog" aria-modal="true" aria-label="Detail pengguna" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-base text-slate-900">Detail Pengguna</h3>
                <p id="admin-user-detail-sub" class="text-xs text-slate-500 mt-1">-</p>
            </div>
            <button type="button" data-dialog-close onclick="toggleModal('modal-admin-user-detail', false)" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div id="admin-user-detail-body" class="text-sm text-slate-600">Memuat...</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/admin-users.js') }}?v={{ is_file(public_path('assets/js/admin-users.js')) ? filemtime(public_path('assets/js/admin-users.js')) : '0' }}"></script>
@endpush
