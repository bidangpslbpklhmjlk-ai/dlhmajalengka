@extends('layouts.admin')

@section('title', 'Master Limbah B3')

@section('content')
@php
    $input = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
    $lbl = 'block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide';
    $btnPutih = 'inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors';
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <a href="{{ route('admin.limbah-b3.index') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Kembali ke Limbah B3</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Master Limbah B3</h1>
            <p class="text-slate-500 mt-1">Jenis limbah dan pengelola/penerima yang dipakai di semua laporan</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="bukaForm('jenis')"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors">+ Jenis limbah</button>
            <button type="button" onclick="bukaForm('pengelola')" class="{{ $btnPutih }}">+ Pengelola</button>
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

    {{-- Jenis limbah --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Jenis limbah B3 ({{ $jenis->count() }})</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3 text-right">Masa simpan</th>
                        <th class="px-5 py-3 text-right">Dipakai</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jenis as $j)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3 text-slate-700">{{ $j->kode ?: '-' }}</td>
                        <td class="px-5 py-3 font-medium text-slate-800">{{ $j->nama }}</td>
                        <td class="px-5 py-3 text-right {{ $j->masa_simpan_hari ? '' : 'text-amber-600' }}">{{ $j->masa_simpan_hari ? $j->masa_simpan_hari . ' hari' : 'belum diatur' }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ $j->transaksi_count }} transaksi</td>
                        <td class="px-5 py-3 text-center whitespace-nowrap">
                            <button type="button" onclick="bukaForm('jenis', {{ $j->id }})" class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg">Ubah</button>
                            <form action="{{ route('admin.limbah-b3.master.destroy', ['tipe' => 'jenis', 'id' => $j->id]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus jenis limbah ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada jenis limbah. Jenis baru juga dibuat otomatis saat import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pengelola --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Pengelola / penerima ({{ $pengelola->count() }})</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Nama</th>
                        <th class="px-5 py-3">Peran</th>
                        <th class="px-5 py-3 text-right">Dipakai</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pengelola as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3 font-medium text-slate-800">{{ $p->nama }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $p->peran ?: '-' }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ $p->transaksi_count }} transaksi</td>
                        <td class="px-5 py-3 text-center whitespace-nowrap">
                            <button type="button" onclick="bukaForm('pengelola', {{ $p->id }})" class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg">Ubah</button>
                            <form action="{{ route('admin.limbah-b3.master.destroy', ['tipe' => 'pengelola', 'id' => $p->id]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus pengelola ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada pengelola. Pengelola baru juga dibuat otomatis saat import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal tambah / ubah --}}
<div id="modalMaster" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="judulMaster" class="text-lg font-semibold text-slate-900"></h2>
            <button type="button" onclick="tutupForm()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formMaster" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="masterMethod" value="POST">

            <div id="kolomKode">
                <label class="{{ $lbl }}">Kode limbah</label>
                <input type="text" name="kode" maxlength="20" placeholder="mis. A337-1" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $lbl }}">Nama <span class="text-red-500">*</span></label>
                <input type="text" name="nama" required maxlength="200" class="{{ $input }}">
            </div>
            <div id="kolomMasa">
                <label class="{{ $lbl }}">Masa simpan (hari)</label>
                <input type="number" name="masa_simpan_hari" min="1" max="3650" placeholder="90 atau 365" class="{{ $input }}">
                <p class="text-xs text-slate-500 mt-1">Dipakai untuk pemeriksaan "masa simpan terlampaui". Kosong = tidak diperiksa.</p>
            </div>
            <div id="kolomPeran">
                <label class="{{ $lbl }}">Peran</label>
                <input type="text" name="peran" maxlength="100" placeholder="pengangkut / pengumpul / pengolah / pemanfaat" class="{{ $input }}">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupForm()" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const dataMaster = {
        jenis: @json($jenis->keyBy('id')),
        pengelola: @json($pengelola->keyBy('id')),
    };
    const urlMaster = {
        simpan: @json(route('admin.limbah-b3.master.store', ['tipe' => '__TIPE__'])),
        ubah: @json(route('admin.limbah-b3.master.update', ['tipe' => '__TIPE__', 'id' => '__ID__'])),
    };

    function bukaForm(tipe, id = null) {
        const f = document.getElementById('formMaster');
        const d = id ? dataMaster[tipe][id] : {};
        const nama = tipe === 'jenis' ? 'jenis limbah' : 'pengelola';
        f.action = (id ? urlMaster.ubah : urlMaster.simpan).replace('__TIPE__', tipe).replace('__ID__', id);
        document.getElementById('masterMethod').value = id ? 'PUT' : 'POST';
        document.getElementById('judulMaster').textContent = (id ? 'Ubah ' : 'Tambah ') + nama;
        document.getElementById('kolomKode').classList.toggle('hidden', tipe !== 'jenis');
        document.getElementById('kolomMasa').classList.toggle('hidden', tipe !== 'jenis');
        document.getElementById('kolomPeran').classList.toggle('hidden', tipe !== 'pengelola');
        f.nama.value = d.nama ?? '';
        f.kode.value = d.kode ?? '';
        f.masa_simpan_hari.value = d.masa_simpan_hari ?? '';
        f.peran.value = d.peran ?? '';
        document.getElementById('modalMaster').classList.remove('hidden');
    }
    function tutupForm() { document.getElementById('modalMaster').classList.add('hidden'); }
</script>
@endsection
