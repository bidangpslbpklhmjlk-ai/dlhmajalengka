{{-- Monitoring operasional read-only untuk administrator. --}}
@extends('layouts.app')

@section('content')
<div class="space-y-4 pb-8">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
            <div>
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Monitoring Operasional</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau periode dan aktivitas ritasi lintas petugas.</p>
            </div>
        </div>

        <div class="mb-4">
            <label class="sr-only" for="adm-mon-search">Cari</label>
            <input id="adm-mon-search" type="text" placeholder="Cari judul, tanggal, petugas..." class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-600 focus:outline-none">
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Petugas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Ringkasan</th>
                        <th class="px-4 py-3">Diperbarui</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody id="adm-mon-table-body" class="divide-y divide-slate-100 bg-white">
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Memuat data monitoring...</td></tr>
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between mt-3 text-xs text-slate-500">
            <div id="adm-mon-meta">-</div>
            <div class="flex gap-2">
                <button type="button" id="adm-mon-prev" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Sebelumnya</button>
                <button type="button" id="adm-mon-next" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 rounded-lg font-bold disabled:opacity-50">Berikutnya</button>
            </div>
        </div>
    </div>
</div>

<div id="modal-admin-monitoring-detail" role="dialog" aria-modal="true" aria-label="Detail periode monitoring" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-[999] flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-2xl sm:rounded-3xl max-w-4xl w-full p-5 sm:p-6 shadow-2xl border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-bold text-base text-slate-900">Detail Periode</h3>
                <p id="adm-mon-detail-sub" class="text-xs text-slate-500 mt-1">-</p>
            </div>
            <button type="button" data-dialog-close onclick="toggleModal('modal-admin-monitoring-detail', false)" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div id="adm-mon-detail-body" class="text-sm text-slate-600">Memuat...</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/admin-monitoring.js') }}?v={{ is_file(public_path('assets/js/admin-monitoring.js')) ? filemtime(public_path('assets/js/admin-monitoring.js')) : '0' }}"></script>
@endpush
