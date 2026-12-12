@extends('layouts.admin')

@section('title', 'Limbah B3')

@section('content')
@php
    $kg = fn ($v) => \App\Services\Lb3Analisis::kg($v);
    $pilih = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
    $btnPutih = 'inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors';
    $romawi = \App\Models\Lb3Laporan::ROMAWI;
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Limbah B3</h1>
            <p class="text-slate-500 mt-1">Logbook limbah B3 industri per triwulan: masuk, keluar, dan sisa di TPS</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.limbah-b3.master.index') }}" class="{{ $btnPutih }}">Kelola Master</a>
            <a href="{{ route('admin.limbah-b3.template') }}" class="{{ $btnPutih }}">Template Import</a>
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

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.limbah-b3.index') }}"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 grid grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Tahun</label>
            <select name="tahun" onchange="this.form.submit()" class="{{ $pilih }}">
                @foreach($tahunList as $t)
                    <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Triwulan</label>
            <select name="triwulan" onchange="this.form.submit()" class="{{ $pilih }}">
                @foreach($romawi as $n => $r)
                    <option value="{{ $n }}" @selected($n === $triwulan)>Triwulan {{ $r }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Status</label>
            <select name="status" onchange="this.form.submit()" class="{{ $pilih }}">
                <option value="">Semua</option>
                <option value="belum" @selected($status === 'belum')>Belum melapor</option>
                <option value="draft" @selected($status === 'draft')>Draft</option>
                <option value="final" @selected($status === 'final')>Final</option>
                <option value="peringatan" @selected($status === 'peringatan')>Ada peringatan penting</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Cari industri</label>
            <input type="text" name="q" value="{{ $q }}" placeholder="Nama industri" class="{{ $pilih }}">
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Terapkan</button>
            @if($q !== '' || $status !== '')
                <a href="{{ route('admin.limbah-b3.index', ['tahun' => $tahun, 'triwulan' => $triwulan]) }}" class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
            @endif
        </div>
    </form>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Industri</div>
            <div class="text-2xl font-bold text-slate-900">{{ $ringkas['industri'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $ringkas['final'] }} final · {{ $ringkas['draft'] }} draft · {{ $ringkas['belum'] }} belum melapor</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Masuk ke TPS</div>
            <div class="text-2xl font-bold text-slate-900">{{ $kg($ringkas['masuk']) }} <span class="text-sm font-normal text-slate-500">kg</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Diserahkan ke pengelola</div>
            <div class="text-2xl font-bold text-slate-900">{{ $kg($ringkas['keluar']) }} <span class="text-sm font-normal text-slate-500">kg</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">Sisa di TPS · peringatan penting</div>
            <div class="text-2xl font-bold text-slate-900">{{ $kg($ringkas['sisa']) }} <span class="text-sm font-normal text-slate-500">kg</span></div>
            <div class="text-xs mt-1 {{ $ringkas['peringatan'] ? 'text-red-600' : 'text-slate-500' }}">{{ $ringkas['peringatan'] }} industri</div>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Industri</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Masuk (kg)</th>
                        <th class="px-5 py-3.5 text-right">Keluar (kg)</th>
                        <th class="px-5 py-3.5 text-right">Sisa (kg)</th>
                        <th class="px-5 py-3.5 text-center">Peringatan</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($baris as $b)
                    @php($i = $b['industri'])
                    @php($l = $b['laporan'])
                    @php($a = $b['analisis'])
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-800">{{ $i->nama }}</div>
                            @if($i->sektor)<div class="text-xs text-slate-500">{{ $i->sektor->nama }}</div>@endif
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            @if(!$l)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Belum melapor</span>
                            @elseif($l->status === 'final')
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Final</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Draft</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">{{ $a ? $kg($a['total']['masuk']) : '-' }}</td>
                        <td class="px-5 py-3.5 text-right">{{ $a ? $kg($a['total']['keluar']) : '-' }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold">{{ $a ? $kg($a['total']['sisa']) : '-' }}</td>
                        <td class="px-5 py-3.5 text-center">
                            @if($a && $a['tinggi'] > 0)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-700">{{ $a['tinggi'] }} penting</span>
                            @elseif($a && count($a['peringatan']))
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">{{ count($a['peringatan']) }} catatan</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-center">
                            <div class="flex items-center justify-center gap-2">
                                @if($l)
                                    <a href="{{ route('admin.limbah-b3.show', $l) }}" class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg">Buka</a>
                                    <a href="{{ route('admin.limbah-b3.cetak', $l) }}" target="_blank" class="px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Cetak</a>
                                @else
                                    <form action="{{ route('admin.limbah-b3.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="industri_id" value="{{ $i->id }}">
                                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                                        <input type="hidden" name="triwulan" value="{{ $triwulan }}">
                                        <button type="submit" class="px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 rounded-lg">Buat laporan</button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.limbah-b3.industri', $i) }}" class="px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Riwayat</a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-500">Tidak ada industri yang cocok dengan filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
