{{-- Halaman manajemen master armada dan sopir untuk administrator. --}}
@extends('layouts.app')

@section('content')
<div class="space-y-4 pb-8">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Total Armada</p>
            <p id="adm-armada-stat-total" class="text-2xl font-extrabold text-slate-900 mt-1">-</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Aktif</p>
            <p id="adm-armada-stat-active" class="text-2xl font-extrabold text-emerald-600 mt-1">-</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Nonaktif</p>
            <p id="adm-armada-stat-inactive" class="text-2xl font-extrabold text-slate-600 mt-1">-</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Kategori</p>
            <p id="adm-armada-stat-categories" class="text-2xl font-extrabold text-blue-600 mt-1">-</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Manajemen Armada & Sopir</h2>
            </div>
            <button type="button" onclick="openAdminArmadaModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Tambah Armada</span>
            </button>
        </div>

        <div class="flex flex-col sm:flex-row gap-2 mb-4">
            <label for="admin-armada-search" class="sr-only">Cari armada</label>
            <input id="admin-armada-search" type="text" placeholder="Cari nopol, sopir, atau kategori..." class="flex-1 px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
            <label for="admin-armada-category-filter" class="sr-only">Filter kategori</label>
            <select id="admin-armada-category-filter" class="px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <option value="">Semua Kategori</option>
            </select>
            <label for="admin-armada-status-filter" class="sr-only">Filter status</label>
            <select id="admin-armada-status-filter" class="px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Armada</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Riwayat</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody id="admin-armada-table-body" class="divide-y divide-slate-100 bg-white">
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Memuat data armada...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between mt-3 text-xs text-slate-500">
            <div id="admin-armada-meta">-</div>
            <div class="flex gap-2">
                <button type="button" id="admin-armada-prev" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Sebelumnya</button>
                <button type="button" id="admin-armada-next" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Berikutnya</button>
            </div>
        </div>
    </div>
</div>

<div id="modal-admin-armada" role="dialog" aria-modal="true" aria-label="Form armada" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 id="admin-armada-modal-title" class="font-bold text-base text-slate-900">Tambah Armada</h3>
                <p class="text-xs text-slate-500 mt-1">Isi data armada dan sopir dengan benar.</p>
            </div>
            <button type="button" data-dialog-close onclick="toggleModal('modal-admin-armada', false)" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="admin-armada-form" onsubmit="handleAdminArmadaSubmit(event)" class="space-y-3">
            <input type="hidden" id="admin-armada-id">
            <div>
                <label for="admin-armada-nopol" class="block text-xs font-bold text-slate-700 mb-1">Nopol <span class="text-red-500">*</span></label>
                <input id="admin-armada-nopol" type="text" required maxlength="15" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none uppercase" placeholder="Contoh: KT 1234 AB">
            </div>
            <div>
                <label for="admin-armada-sopir" class="block text-xs font-bold text-slate-700 mb-1">Nama Sopir <span class="text-red-500">*</span></label>
                <input id="admin-armada-sopir" type="text" required maxlength="100" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none" placeholder="Nama sopir">
            </div>
            <div>
                <label for="admin-armada-category" class="block text-xs font-bold text-slate-700 mb-1">Kategori <span class="text-red-500">*</span></label>
                <select id="admin-armada-category" required class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
                    <option value="">Pilih kategori...</option>
                </select>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <input id="admin-armada-active" type="checkbox" class="w-4 h-4 text-blue-600 border-slate-300 rounded focus:ring-blue-600" checked>
                <label for="admin-armada-active" class="text-sm text-slate-700">Armada aktif (tampil di form input)</label>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="button" data-dialog-close onclick="toggleModal('modal-admin-armada', false)" class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Batal</button>
                <button type="submit" id="admin-armada-submit-btn" class="flex-1 px-4 py-2.5 bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold rounded-xl shadow-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="modal-admin-armada-detail" role="dialog" aria-modal="true" aria-label="Detail armada" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-2xl w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-base text-slate-900">Detail Armada</h3>
                <p id="admin-armada-detail-sub" class="text-xs text-slate-500 mt-1">-</p>
            </div>
            <button type="button" data-dialog-close onclick="toggleModal('modal-admin-armada-detail', false)" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div id="admin-armada-detail-body" class="text-sm text-slate-600">Memuat...</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/admin-armada.js') }}?v={{ is_file(public_path('assets/js/admin-armada.js')) ? filemtime(public_path('assets/js/admin-armada.js')) : '0' }}"></script>
@endpush
