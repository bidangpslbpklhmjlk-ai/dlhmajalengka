@extends('layouts.admin')

@section('title', 'Master Industri')

@section('content')
@php
    $btn = 'px-2 py-1 text-xs font-medium rounded-md transition-colors';
    $sektorPilihan = $sektor->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama])->values();
    $dokumenPilihan = $dokumen->map(fn ($d) => ['id' => $d->id, 'nama' => $d->nama])->values();
@endphp

<div class="max-w-6xl mx-auto space-y-6">

    <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
            <a href="{{ route('admin.industri.index') }}" class="text-xs text-slate-500 hover:text-slate-700">&larr; Daftar industri</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Master Industri</h1>
            <p class="text-slate-500 mt-1">Sektor, jenis industri, dan jenis dokumen lingkungan yang dipakai di data industri</p>
        </div>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

        {{-- Sektor & jenis --}}
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <h2 class="text-lg font-semibold text-slate-900">Sektor &amp; Jenis Industri</h2>
                <button type="button" onclick="bukaNama('Tambah Sektor', @js(route('admin.master-industri.store', 'sektor')), 'POST')"
                        class="px-3 py-1.5 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">+ Sektor</button>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse($sektor as $s)
                <div>
                    <div class="px-5 py-3 flex items-center gap-3 bg-slate-50/60">
                        <span class="font-semibold text-slate-800 flex-1">{{ $s->nama }}</span>
                        <a href="{{ route('admin.industri.index', ['sektor' => $s->id]) }}" class="text-xs text-slate-500 hover:text-emerald-700 hover:underline">{{ $s->industri_count }} industri</a>
                        <span class="text-xs text-slate-400">{{ $s->jenis->count() }} jenis</span>
                        <span class="flex gap-1">
                            <button type="button" class="{{ $btn }} text-blue-600 hover:bg-blue-50"
                                    onclick="bukaNama('Ubah Sektor', @js(route('admin.master-industri.update', ['sektor', $s->id])), 'PUT', @js($s->nama))">Ubah</button>
                            <button type="button" class="{{ $btn }} text-amber-600 hover:bg-amber-50"
                                    onclick="bukaGabung('sektor', @js($s->nama), @js(route('admin.master-industri.gabung', ['sektor', $s->id])), daftarSektor, {{ $s->id }})">Gabung</button>
                            <form action="{{ route('admin.master-industri.destroy', ['sektor', $s->id]) }}" method="POST" onsubmit="return confirm('Hapus sektor {{ addslashes($s->nama) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                            </form>
                        </span>
                    </div>

                    <div class="pl-12 pr-5 pb-3 space-y-1">
                        @php $jenisPilihan = $s->jenis->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama])->values(); @endphp
                        @foreach($s->jenis as $j)
                        <div class="flex items-center gap-3 py-1.5 border-b border-slate-50 last:border-0">
                            <span class="text-sm text-slate-700 flex-1">{{ $j->nama }}</span>
                            <a href="{{ route('admin.industri.index', ['sektor' => $s->id, 'jenis' => $j->id]) }}" class="text-xs text-slate-500 hover:text-emerald-700 hover:underline">{{ $j->industri_count }} industri</a>
                            <span class="flex gap-1">
                                <button type="button" class="{{ $btn }} text-blue-600 hover:bg-blue-50"
                                        onclick="bukaNama('Ubah Jenis Industri', @js(route('admin.master-industri.update', ['jenis', $j->id])), 'PUT', @js($j->nama))">Ubah</button>
                                <button type="button" class="{{ $btn }} text-amber-600 hover:bg-amber-50"
                                        onclick="bukaGabung('jenis', @js($j->nama), @js(route('admin.master-industri.gabung', ['jenis', $j->id])), @js($jenisPilihan), {{ $j->id }})">Gabung</button>
                                <form action="{{ route('admin.master-industri.destroy', ['jenis', $j->id]) }}" method="POST" onsubmit="return confirm('Hapus jenis {{ addslashes($j->nama) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                                </form>
                            </span>
                        </div>
                        @endforeach
                        <button type="button" class="mt-1 text-xs font-medium text-emerald-700 hover:underline"
                                onclick="bukaNama(@js('Tambah Jenis · ' . $s->nama), @js(route('admin.master-industri.store', 'jenis')), 'POST', '', {{ $s->id }})">+ Tambah jenis</button>
                    </div>
                </div>
                @empty
                    <p class="px-5 py-10 text-center text-slate-500">Belum ada sektor.</p>
                @endforelse
            </div>
        </div>

        {{-- Jenis dokumen --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                <h2 class="text-lg font-semibold text-slate-900">Jenis Dokumen</h2>
                <button type="button" onclick="bukaNama('Tambah Jenis Dokumen', @js(route('admin.master-industri.store', 'dokumen')), 'POST')"
                        class="px-3 py-1.5 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">+ Dokumen</button>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($dokumen as $d)
                <div class="px-5 py-3 flex items-center gap-2">
                    <span class="text-sm font-medium text-slate-800 flex-1">{{ $d->nama }}</span>
                    <a href="{{ route('admin.industri.index', ['dokumen' => $d->id]) }}" class="text-xs text-slate-500 hover:text-emerald-700 hover:underline">{{ $d->industri_count }}</a>
                    <button type="button" class="{{ $btn }} text-blue-600 hover:bg-blue-50"
                            onclick="bukaNama('Ubah Jenis Dokumen', @js(route('admin.master-industri.update', ['dokumen', $d->id])), 'PUT', @js($d->nama))">Ubah</button>
                    <button type="button" class="{{ $btn }} text-amber-600 hover:bg-amber-50"
                            onclick="bukaGabung('dokumen', @js($d->nama), @js(route('admin.master-industri.gabung', ['dokumen', $d->id])), daftarDokumen, {{ $d->id }})">Gabung</button>
                    <form action="{{ route('admin.master-industri.destroy', ['dokumen', $d->id]) }}" method="POST" onsubmit="return confirm('Hapus jenis dokumen {{ addslashes($d->nama) }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                    </form>
                </div>
                @empty
                    <p class="px-5 py-10 text-center text-slate-500">Belum ada jenis dokumen.</p>
                @endforelse
            </div>
        </div>
    </div>

    <p class="text-xs text-slate-400">
        Hapus hanya bisa untuk isian yang tidak dipakai industri mana pun. Untuk ejaan ganda, pakai Gabung:
        industri dipindah ke isian tujuan lalu isian asal dihapus. Mengubah nama langsung berlaku untuk semua industri.
    </p>
</div>

{{-- Modal: tambah / ubah nama --}}
<div id="modalNama" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="namaJudul" class="text-lg font-semibold text-slate-900"></h2>
            <button type="button" onclick="tutup('modalNama')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formNama" method="POST" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="namaMethod" value="POST">
            <input type="hidden" name="sektor_industri_id" id="namaSektor">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide">Nama</label>
                <input type="text" name="nama" id="namaInput" required maxlength="100"
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutup('modalNama')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: gabung --}}
<div id="modalGabung" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Gabungkan</h2>
            <button type="button" onclick="tutup('modalGabung')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formGabung" method="POST" class="p-6 space-y-4"
              onsubmit="return confirm('Gabungkan? Isian asal akan dihapus dan tidak bisa dikembalikan.')">
            @csrf
            <p class="text-sm text-slate-600">Semua industri yang memakai <strong id="gabungAsal"></strong> akan dipindah ke:</p>
            <select name="tujuan_id" id="gabungTujuan" required
                    class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"></select>
            <p id="gabungCatatan" class="text-xs text-slate-500"></p>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="tutup('modalGabung')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-amber-600 hover:bg-amber-700 text-white rounded-lg">Gabungkan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const daftarSektor = @json($sektorPilihan);
    const daftarDokumen = @json($dokumenPilihan);

    function tutup(id) { document.getElementById(id).classList.add('hidden'); }

    function bukaNama(judul, action, method, nama = '', sektorId = '') {
        document.getElementById('namaJudul').textContent = judul;
        document.getElementById('formNama').action = action;
        document.getElementById('namaMethod').value = method;
        document.getElementById('namaSektor').value = sektorId;
        const input = document.getElementById('namaInput');
        input.value = nama;
        document.getElementById('modalNama').classList.remove('hidden');
        input.focus();
    }

    function bukaGabung(tipe, nama, action, daftar, idAsal) {
        document.getElementById('formGabung').action = action;
        document.getElementById('gabungAsal').textContent = '"' + nama + '"';
        const select = document.getElementById('gabungTujuan');
        select.innerHTML = '';
        select.add(new Option('- Pilih tujuan -', ''));
        daftar.filter(d => d.id !== idAsal).forEach(d => select.add(new Option(d.nama, d.id)));
        document.getElementById('gabungCatatan').textContent =
            tipe === 'sektor' ? 'Jenis industri di sektor ini ikut pindah. Jenis yang namanya sama di sektor tujuan disatukan.'
            : tipe === 'jenis' ? 'Hanya bisa digabung dengan jenis di sektor yang sama.' : '';
        document.getElementById('modalGabung').classList.remove('hidden');
    }
</script>
@endsection