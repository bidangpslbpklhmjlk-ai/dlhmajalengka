@extends('layouts.admin')

@section('title', 'Limbah B3')

@section('content')
@php
    $kg = fn ($v) => \App\Services\Lb3Analisis::kg($v);
    $input = 'border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
    $adaFilter = $q !== '' || $status !== '';
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    @include('admin.neraca-sampah._tab-jenis', ['aktif' => 'b3'])

    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Pelaporan Limbah B3</h1>
            <p class="text-slate-500 mt-1">Total per industri dari semua laporan. Triwulan dan tahun ada di halaman detail industri.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.neraca-sampah.b3.template') }}"
               class="inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors">Template Import</a>
            <a href="{{ route('admin.neraca-sampah.b3.master.index') }}"
               class="inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors">Jenis Limbah &amp; Pengelola</a>
            <button type="button" onclick="document.getElementById('pilihIndustri').classList.toggle('hidden')"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Buka industri lain
            </button>
        </div>
    </div>

    {{-- Pilih industri yang belum punya laporan --}}
    <div id="pilihIndustri" class="hidden bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-center gap-3">
        <label class="text-sm text-slate-600">Pilih industri untuk membuka halaman laporannya:</label>
        <select id="industriBaru" class="{{ $input }} min-w-[16rem]">
            <option value="">- Pilih industri -</option>
            @foreach($industriList as $i)
                <option value="{{ $i->id }}">{{ $i->nama }}</option>
            @endforeach
        </select>
        <button type="button" onclick="bukaIndustri()" class="px-4 py-2 text-sm font-medium bg-slate-800 hover:bg-slate-900 text-white rounded-lg">Buka</button>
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

    {{-- Ringkasan total --}}
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Industri punya laporan</p>
            <p class="text-xl font-bold text-slate-900">{{ $ringkas['industri'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Sudah ada transaksi</p>
            <p class="text-xl font-bold text-emerald-700">{{ $ringkas['ada'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Total masuk (kg)</p>
            <p class="text-xl font-bold text-slate-900">{{ $kg($ringkas['masuk']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Total keluar (kg)</p>
            <p class="text-xl font-bold text-slate-900">{{ $kg($ringkas['keluar']) }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 px-4 py-3">
            <p class="text-xs text-slate-500">Sisa di TPS (kg)</p>
            <p class="text-xl font-bold text-slate-900">{{ $kg($ringkas['sisa']) }}</p>
        </div>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.neraca-sampah.b3.index') }}" class="flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama industri" class="{{ $input }} w-full max-w-xs">
        <select name="status" onchange="this.form.submit()" class="{{ $input }}">
            <option value="">Semua industri</option>
            <option value="ada" @selected($status === 'ada')>Sudah ada transaksi</option>
            <option value="belum" @selected($status === 'belum')>Belum ada transaksi</option>
        </select>
        <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Cari</button>
        @if($adaFilter)
            <a href="{{ route('admin.neraca-sampah.b3.index') }}" class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">Reset</a>
        @endif
        <span class="text-sm text-slate-500 ml-auto">{{ $baris->total() }} industri</span>
    </form>

    {{-- Tabel total --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-auto max-h-[70vh]">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200 sticky top-0 z-10">
                    <tr>
                        <th class="px-4 py-3 w-12">No</th>
                        <th class="px-4 py-3">Industri</th>
                        <th class="px-4 py-3">Transaksi terakhir</th>
                        <th class="px-4 py-3 text-right">Masuk (kg)</th>
                        <th class="px-4 py-3 text-right">Keluar (kg)</th>
                        <th class="px-4 py-3 text-right">Sisa di TPS (kg)</th>
                        <th class="px-4 py-3 text-center">Laporan</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($baris as $b)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-2.5 text-slate-400">{{ $baris->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-2.5">
                            <div class="font-semibold text-slate-800">{{ $b->nama }}
                                @unless($b->aktif)
                                    <span class="ml-1 inline-flex px-1.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Nonaktif</span>
                                @endunless
                            </div>
                            @if($b->sektor)<div class="text-xs text-slate-500">{{ $b->sektor }}</div>@endif
                        </td>
                        <td class="px-4 py-2.5 whitespace-nowrap">
                            @if($b->terakhir)
                                <span class="text-slate-800">{{ $b->terakhir->translatedFormat('d M Y') }}</span>
                                <span class="block text-xs text-slate-400">{{ $b->terakhir->diffForHumans() }}</span>
                            @else
                                <span class="text-slate-400">Belum ada transaksi</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ $b->terakhir ? $kg($b->masuk) : '-' }}</td>
                        <td class="px-4 py-2.5 text-right text-slate-600">{{ $b->terakhir ? $kg($b->keluar) : '-' }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold {{ $b->sisa < -0.0005 ? 'text-red-600' : 'text-slate-900' }}">{{ $kg($b->sisa) }}</td>
                        <td class="px-4 py-2.5 text-center text-xs">
                            <span class="text-slate-700 font-medium">{{ $b->jumlah }}</span>
                            @if($b->draft)<span class="inline-flex px-1.5 py-0.5 rounded-full font-medium bg-amber-100 text-amber-700">{{ $b->draft }} draft</span>@endif
                            @if($b->final)<span class="inline-flex px-1.5 py-0.5 rounded-full font-medium bg-emerald-100 text-emerald-700">{{ $b->final }} final</span>@endif
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <a href="{{ route('admin.neraca-sampah.b3.industri', $b->id) }}"
                               class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">Buka</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-5 py-12 text-center text-slate-500">
                            {{ $adaFilter ? 'Tidak ada industri yang cocok dengan filter.' : 'Belum ada laporan B3. Klik "Buka industri lain" untuk memulai.' }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($baris->hasPages())
        <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
            {{ $baris->links('pagination::tailwind') }}
        </div>
        @endif
    </div>

    <p class="text-xs text-slate-400">
        Sisa di TPS = saldo awal laporan pertama + total masuk &minus; total keluar. Pemeriksaan otomatis (stok minus, masa simpan, manifest) dan rincian per triwulan ada di halaman detail industri.
    </p>
</div>

<script>
    const urlIndustri = @json(route('admin.neraca-sampah.b3.industri', '__ID__'));
    function bukaIndustri() {
        const id = document.getElementById('industriBaru').value;
        if (id) window.location = urlIndustri.replace('__ID__', id);
    }
</script>
@endsection