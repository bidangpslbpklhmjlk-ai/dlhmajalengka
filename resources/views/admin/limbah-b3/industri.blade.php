@extends('layouts.admin')

@section('title', 'Limbah B3 - ' . $industri->nama)

@section('content')
@php
    $kg = fn ($v) => \App\Services\Lb3Analisis::kg($v);
    $romawi = \App\Models\Lb3Laporan::ROMAWI;
    $ada = $kartu->filter(fn ($k) => $k['analisis']);
    $totalMasuk = $ada->sum(fn ($k) => $k['analisis']['total']['masuk']);
    $totalKeluar = $ada->sum(fn ($k) => $k['analisis']['total']['keluar']);
    $terakhir = $ada->last();
    $daftarTahun = collect($tahunList)->merge(range((int) now()->year + 1, 2015))->unique()->sortDesc()->values();
@endphp

<div class="max-w-6xl mx-auto space-y-6">

    @include('admin.neraca-sampah._tab-jenis', ['aktif' => 'b3', 'industri' => $industri])

    <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
            <a href="{{ route('admin.neraca-sampah.b3.index') }}" class="text-xs text-slate-500 hover:text-slate-700">&larr; Daftar industri</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $industri->nama }}</h1>
            <p class="text-slate-500 mt-1">Pelaporan limbah B3 per triwulan
                @if($industri->sektor) · {{ $industri->sektor->nama }} @endif
            </p>
        </div>
        <form method="GET" action="{{ route('admin.neraca-sampah.b3.industri', $industri) }}" class="flex items-center gap-2">
            <label class="text-xs font-medium text-slate-500 uppercase tracking-wide">Tahun</label>
<select name="tahun" onchange="this.form.submit()"
        class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
    @foreach($daftarTahun as $t)
        <option value="{{ $t }}" @selected((int) $t === $tahun)>{{ $t }}</option>
    @endforeach
</select>
        </form>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ $errors->first() }}</div>
    @endif

    {{-- Ringkasan tahun --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Total masuk {{ $tahun }} (kg)</p>
            <p class="text-xl font-bold text-slate-900">{{ $kg($totalMasuk) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Total keluar {{ $tahun }} (kg)</p>
            <p class="text-xl font-bold text-slate-900">{{ $kg($totalKeluar) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Sisa di TPS akhir laporan terakhir (kg)</p>
            <p class="text-xl font-bold text-slate-900">{{ $terakhir ? $kg($terakhir['analisis']['total']['sisa']) : '-' }}</p>
        </div>
    </div>

    {{-- Empat triwulan --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($kartu as $k)
        @php
            $l = $k['laporan']; $a = $k['analisis'];
            $sedang = $a ? count($a['peringatan']) - $a['tinggi'] : 0;
        @endphp
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Triwulan {{ $romawi[$k['triwulan']] }}</h2>
                    <p class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::create($tahun, ($k['triwulan'] - 1) * 3 + 1, 1)->translatedFormat('F') }}
                        – {{ \Illuminate\Support\Carbon::create($tahun, $k['triwulan'] * 3, 1)->translatedFormat('F Y') }}</p>
                </div>
                @if(!$l)
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Belum ada</span>
                @elseif($l->status === 'final')
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Final</span>
                @else
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Draft</span>
                @endif
            </div>

            @if($a)
            <div class="px-5 py-4 grid grid-cols-3 gap-3 text-sm">
                <div><p class="text-xs text-slate-500">Masuk (kg)</p><p class="font-semibold text-slate-800">{{ $kg($a['total']['masuk']) }}</p></div>
                <div><p class="text-xs text-slate-500">Keluar (kg)</p><p class="font-semibold text-slate-800">{{ $kg($a['total']['keluar']) }}</p></div>
                <div><p class="text-xs text-slate-500">Sisa di TPS (kg)</p><p class="font-semibold text-slate-800">{{ $kg($a['total']['sisa']) }}</p></div>
            </div>
            <div class="px-5 pb-4 flex items-center justify-between">
                <div class="text-xs">
                    @if($a['tinggi'] > 0)
                        <span class="inline-flex px-2 py-0.5 rounded-full font-medium bg-red-100 text-red-700">{{ $a['tinggi'] }} masalah</span>
                    @endif
                    @if($sedang > 0)
                        <span class="inline-flex px-2 py-0.5 rounded-full font-medium bg-amber-100 text-amber-700">{{ $sedang }} catatan</span>
                    @endif
                    @if($a['tinggi'] === 0 && $sedang === 0)
                        <span class="text-emerald-600 font-medium">Sesuai</span>
                    @endif
                </div>
                <a href="{{ route('admin.neraca-sampah.b3.show', $l) }}" class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">Buka</a>
            </div>
            @else
            <div class="px-5 py-8 text-center">
                <form action="{{ route('admin.neraca-sampah.b3.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="industri_id" value="{{ $industri->id }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <input type="hidden" name="triwulan" value="{{ $k['triwulan'] }}">
                    <button type="submit" class="px-4 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Buat laporan</button>
                </form>
            </div>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endsection