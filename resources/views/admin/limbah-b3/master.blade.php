@extends('layouts.admin')

@section('title', 'Jenis Limbah & Pengelola')

@section('content')
@php
    $btn = 'px-2 py-1 text-xs font-medium rounded-md transition-colors';
    $input = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
    $lbl = 'block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide';
@endphp

<div class="max-w-6xl mx-auto space-y-6">
    @include('admin.neraca-sampah._tab-jenis', ['aktif' => 'b3'])

    <div>
        <a href="{{ route('admin.neraca-sampah.b3.index') }}" class="text-xs text-slate-500 hover:text-slate-700">&larr; Pelaporan Limbah B3</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Jenis Limbah &amp; Pengelola</h1>
        <p class="text-slate-500 mt-1">Master yang dipakai di logbook limbah B3. Masa simpan dipakai untuk pemeriksaan otomatis.</p>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        {{-- Jenis limbah --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <h2 class="text-lg font-semibold text-slate-900">Jenis limbah B3</h2>
                <button type="button" onclick="bukaJenis()" class="px-3 py-1.5 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">+ Jenis</button>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($jenis as $j)
                <div class="px-5 py-3 flex items-center gap-2">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-slate-800">{{ $j->nama }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $j->kode ? 'Kode ' . $j->kode : 'Tanpa kode' }} ·
                            {{ $j->masa_simpan_hari ? 'masa simpan ' . $j->masa_simpan_hari . ' hari' : 'masa simpan belum diatur' }} ·
                            {{ $j->transaksi_count }} transaksi
                        </div>
                    </div>
                    <button type="button" class="{{ $btn }} text-blue-600 hover:bg-blue-50"
                            onclick='bukaJenis(@json(["id" => $j->id, "kode" => $j->kode, "nama" => $j->nama, "masa" => $j->masa_simpan_hari]), @json(route("admin.neraca-sampah.b3.master.update", ["jenis", $j->id])))'>Ubah</button>
                    <form action="{{ route('admin.neraca-sampah.b3.master.destroy', ['jenis', $j->id]) }}" method="POST" onsubmit="return confirm('Hapus jenis limbah ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                    </form>
                </div>
                @empty
                <p class="px-5 py-10 text-center text-slate-500">Belum ada jenis limbah. Akan terisi saat transaksi pertama diinput atau diimpor.</p>
                @endforelse
            </div>
        </div>

        {{-- Pengelola --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <h2 class="text-lg font-semibold text-slate-900">Pengelola / tujuan penyerahan</h2>
                <button type="button" onclick="bukaPengelola()" class="px-3 py-1.5 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">+ Pengelola</button>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($pengelola as $p)
                <div class="px-5 py-3 flex items-center gap-2">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-slate-800">{{ $p->nama }}</div>
                        <div class="text-xs text-slate-500">{{ $p->peran ?: 'Peran belum diisi' }} · {{ $p->transaksi_count }} penyerahan</div>
                    </div>
                    <button type="button" class="{{ $btn }} text-blue-600 hover:bg-blue-50"
                            onclick='bukaPengelola(@json(["nama" => $p->nama, "peran" => $p->peran]), @json(route("admin.neraca-sampah.b3.master.update", ["pengelola", $p->id])))'>Ubah</button>
                    <form action="{{ route('admin.neraca-sampah.b3.master.destroy', ['pengelola', $p->id]) }}" method="POST" onsubmit="return confirm('Hapus pengelola ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                    </form>
                </div>
                @empty
                <p class="px-5 py-10 text-center text-slate-500">Belum ada pengelola.</p>
                @endforelse
            </div>
        </div>
    </div>

    <p class="text-xs text-slate-400">Isian yang sudah dipakai laporan tidak bisa dihapus. Kalau namanya keliru, gunakan Ubah: semua laporan yang memakainya ikut berubah.</p>
</div>

{{-- Modal jenis --}}
<div id="modalJenis" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="jJudul" class="text-lg font-semibold text-slate-900"></h2>
            <button type="button" onclick="tutup('modalJenis')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formJenis" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="jMethod" value="POST">
            <div>
                <label class="{{ $lbl }}">Nama <span class="text-red-500">*</span></label>
                <input type="text" name="nama" id="jNama" required maxlength="200" class="{{ $input }}">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="{{ $lbl }}">Kode</label>
                    <input type="text" name="kode" id="jKode" maxlength="20" placeholder="mis. A337-1" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $lbl }}">Masa simpan (hari)</label>
                    <input type="number" name="masa_simpan_hari" id="jMasa" min="1" max="3650" list="dlMasa" placeholder="90 / 180 / 365" class="{{ $input }}">
                    <datalist id="dlMasa"><option value="90"><option value="180"><option value="365"></datalist>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutup('modalJenis')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal pengelola --}}
<div id="modalPengelola" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="pJudul" class="text-lg font-semibold text-slate-900"></h2>
            <button type="button" onclick="tutup('modalPengelola')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formPengelola" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="pMethod" value="POST">
            <div>
                <label class="{{ $lbl }}">Nama <span class="text-red-500">*</span></label>
                <input type="text" name="nama" id="pNama" required maxlength="200" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $lbl }}">Peran</label>
                <input type="text" name="peran" id="pPeran" maxlength="100" list="dlPeran" placeholder="mis. Pengangkut" class="{{ $input }}">
                <datalist id="dlPeran"><option value="Pengangkut"><option value="Pengumpul"><option value="Pengolah"><option value="Pemanfaat"></datalist>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutup('modalPengelola')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlJenisBaru = @json(route('admin.neraca-sampah.b3.master.store', 'jenis'));
    const urlPengelolaBaru = @json(route('admin.neraca-sampah.b3.master.store', 'pengelola'));

    function tutup(id) { document.getElementById(id).classList.add('hidden'); }

    function bukaJenis(d = null, url = null) {
        document.getElementById('jJudul').textContent = d ? 'Ubah Jenis Limbah' : 'Tambah Jenis Limbah';
        document.getElementById('formJenis').action = url || urlJenisBaru;
        document.getElementById('jMethod').value = d ? 'PUT' : 'POST';
        document.getElementById('jNama').value = d?.nama || '';
        document.getElementById('jKode').value = d?.kode || '';
        document.getElementById('jMasa').value = d?.masa || '';
        document.getElementById('modalJenis').classList.remove('hidden');
    }

    function bukaPengelola(d = null, url = null) {
        document.getElementById('pJudul').textContent = d ? 'Ubah Pengelola' : 'Tambah Pengelola';
        document.getElementById('formPengelola').action = url || urlPengelolaBaru;
        document.getElementById('pMethod').value = d ? 'PUT' : 'POST';
        document.getElementById('pNama').value = d?.nama || '';
        document.getElementById('pPeran').value = d?.peran || '';
        document.getElementById('modalPengelola').classList.remove('hidden');
    }
</script>
@endsection