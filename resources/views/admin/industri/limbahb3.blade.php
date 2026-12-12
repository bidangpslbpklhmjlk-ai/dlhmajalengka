@extends('layouts.admin')

@section('title', 'Limbah B3 · ' . $industri->nama)

@section('content')
@php
    use App\Services\Lb3Analisis;
    $input = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
            <a href="{{ route('admin.industri.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Kembali ke Industri</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Limbah B3</h1>
            <p class="text-slate-600 mt-1 font-medium">{{ $industri->nama }}</p>
            <p class="text-xs text-slate-500">
                {{ collect([$industri->sektor?->nama, $industri->alamat])->filter()->implode(' · ') }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.limbah-b3.template') }}"
               class="inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors">
                Template Import
            </a>
            <button type="button" onclick="document.getElementById('modalLaporan').classList.remove('hidden')"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors">
                + Buat Laporan
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @if(session('importErrors'))
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
        <ul class="list-disc list-inside">@foreach(session('importErrors') as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Laporan</div>
            <div class="text-2xl font-bold text-slate-900">{{ $ringkas['laporan'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Sudah final</div>
            <div class="text-2xl font-bold text-slate-900">{{ $ringkas['final'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Stok di TPS (laporan terbaru)</div>
            <div class="text-2xl font-bold text-slate-900">
                {{ $terbaru ? Lb3Analisis::kg($terbaru['analisis']['total']['sisa']) : '0' }} <span class="text-sm font-normal text-slate-500">kg</span>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Peringatan penting</div>
            <div class="text-2xl font-bold {{ $ringkas['peringatan'] ? 'text-red-600' : 'text-slate-900' }}">{{ $ringkas['peringatan'] }}</div>
        </div>
    </div>

    {{-- Stok per jenis limbah (laporan terbaru) --}}
    @if($terbaru && count($terbaru['analisis']['jenis']))
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">
            Stok per jenis limbah · {{ $terbaru['laporan']->label }}
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Jenis limbah</th>
                        <th class="px-5 py-3 text-right">Saldo awal (kg)</th>
                        <th class="px-5 py-3 text-right">Masuk (kg)</th>
                        <th class="px-5 py-3 text-right">Keluar (kg)</th>
                        <th class="px-5 py-3 text-right">Sisa (kg)</th>
                        <th class="px-5 py-3">Masa simpan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($terbaru['analisis']['jenis'] as $d)
                    <tr>
                        <td class="px-5 py-3 text-slate-800">{{ $d['jenis']->label }}</td>
                        <td class="px-5 py-3 text-right">{{ Lb3Analisis::kg($d['awal']) }}</td>
                        <td class="px-5 py-3 text-right">{{ Lb3Analisis::kg($d['masuk']) }}</td>
                        <td class="px-5 py-3 text-right">{{ Lb3Analisis::kg($d['keluar']) }}</td>
                        <td class="px-5 py-3 text-right font-semibold">{{ Lb3Analisis::kg($d['sisa']) }}</td>
                        <td class="px-5 py-3 text-slate-600">
                            {{ $d['jenis']->masa_simpan_hari ? $d['jenis']->masa_simpan_hari . ' hari' : '-' }}
                            @if($d['tertua'] && $d['sisa'] > 0.0005)
                                <div class="text-xs text-slate-500">tertua {{ $d['tertua']->translatedFormat('d M Y') }}</div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Daftar laporan per triwulan --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Periode</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Masuk (kg)</th>
                        <th class="px-5 py-3.5 text-right">Keluar (kg)</th>
                        <th class="px-5 py-3.5 text-right">Sisa (kg)</th>
                        <th class="px-5 py-3.5 text-center">Peringatan</th>
                        <th class="px-5 py-3.5 text-center">Lampiran</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($daftar as $d)
                    @php($l = $d['laporan'])
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-800">{{ $l->label }}</div>
                            <div class="text-xs text-slate-500">{{ $l->rentang }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if($l->status === 'final')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Final</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Draft</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">{{ Lb3Analisis::kg($d['analisis']['total']['masuk']) }}</td>
                        <td class="px-5 py-3.5 text-right">{{ Lb3Analisis::kg($d['analisis']['total']['keluar']) }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold">{{ Lb3Analisis::kg($d['analisis']['total']['sisa']) }}</td>
                        <td class="px-5 py-3.5 text-center">
                            @if($d['analisis']['tinggi'] > 0)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">{{ $d['analisis']['tinggi'] }} penting</span>
                            @elseif(count($d['analisis']['peringatan']))
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">{{ count($d['analisis']['peringatan']) }} catatan</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-center text-slate-600">{{ $l->lampiran->count() }}</td>
                        <td class="px-5 py-3.5 text-center">
                            <div class="flex items-center justify-center gap-2">
                                @if($l->status !== 'final')
<button type="button"
        onclick="bukaImport(@json(route('admin.limbah-b3.import', $l)), @json($l->label))"
        class="px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 rounded-lg">Import</button>
@endif
                                <a href="{{ route('admin.limbah-b3.show', $l) }}"
                                   class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg">Buka</a>
                                <a href="{{ route('admin.limbah-b3.cetak', $l) }}" target="_blank"
                                   class="px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Cetak</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-5 py-12 text-center text-slate-500">
                            Belum ada laporan B3 untuk industri ini. Klik "Buat Laporan" untuk memulai.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal: Buat laporan --}}
<div id="modalLaporan" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Buat Laporan B3</h2>
            <button type="button" onclick="document.getElementById('modalLaporan').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form action="{{ route('admin.limbah-b3.store') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="industri_id" value="{{ $industri->id }}">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide">Tahun</label>
                <select name="tahun" class="{{ $input }}">
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}" @selected($t === now()->year)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide">Triwulan</label>
                <select name="triwulan" class="{{ $input }}">
                    @foreach(\App\Models\Lb3Laporan::ROMAWI as $n => $r)
                        <option value="{{ $n }}" @selected($n === now()->quarter)>Triwulan {{ $r }}</option>
                    @endforeach
                </select>
            </div>
            <p class="text-xs text-slate-500">Sisa laporan sebelumnya otomatis dibawa sebagai saldo awal. Kalau laporan periode itu sudah ada, laporannya langsung dibuka.</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modalLaporan').classList.add('hidden')"
                        class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Buat</button>
            </div>
        </form>
    </div>
</div>
<div id="modalImport" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="judulImport" class="text-lg font-semibold text-slate-900">Import Transaksi</h2>
            <button type="button" onclick="tutupImport()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formImport" method="POST" enctype="multipart/form-data" class="p-6 space-y-4"
              onsubmit="this.querySelector('button[type=submit]').disabled = true">
            @csrf
            <p class="text-xs text-slate-500">
                Unggah template import B3 (.xlsx / .xls, maks 5 MB). Kalau satu baris saja salah,
                seluruh import dibatalkan dan tidak ada data yang tersimpan.
            </p>
            <input type="file" name="excel_file" accept=".xlsx,.xls" required
                   class="text-sm text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-medium hover:file:bg-slate-200">
            <div class="space-y-1.5 text-sm text-slate-700">
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="tambah" checked> Tambahkan ke transaksi yang ada</label>
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="ganti"> Ganti semua transaksi lama</label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupImport()" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white rounded-lg">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
    function bukaImport(url, label) {
        document.getElementById('formImport').action = url;
        document.getElementById('judulImport').textContent = 'Import Transaksi ' + label;
        document.getElementById('modalImport').classList.remove('hidden');
    }
    function tutupImport() { document.getElementById('modalImport').classList.add('hidden'); }
</script>
@endsection