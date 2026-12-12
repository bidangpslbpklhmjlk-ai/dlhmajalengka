@extends('layouts.admin')

@section('title', 'Industri')

@section('content')
@php
    // Error import tidak boleh membuka modal Tambah/Ubah
    $formError = $errors->any() && !$errors->has('excel_file');
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Industri</h1>
            <p class="text-slate-500 mt-1">Data induk industri untuk Neraca Sampah dan B3</p>
        </div>
        <div class="flex items-center gap-2">
                        <a href="{{ route('admin.master-industri.index') }}"
               class="inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors">
                Kelola Master
            </a>
            <a href="{{ route('admin.industri.template') }}"
               class="inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                Template
            </a>
            <button type="button" onclick="openImport()"
                    class="inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4"/></svg>
                Import Excel
            </button>
            <button type="button" onclick="openForm()"
                    class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Tambah Industri
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif
    @error('excel_file')
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ $message }}</div>
    @enderror

    @include('admin.neraca-sampah._analisis-pelaporan')

    {{-- Filter & ekspor --}}
    @php
        $adaFilter = collect($filter)->contains(fn ($v) => $v !== '');
        $pilihFilter = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
        $paramEkspor = collect($filter)->filter(fn ($v) => $v !== '')->all();
    @endphp
    <form method="GET" action="{{ route('admin.industri.index') }}"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-medium text-slate-500 mb-1">Cari</label>
                <input type="text" name="q" value="{{ $filter['q'] }}" placeholder="Nama, alamat, KBLI, penanggung jawab"
                       class="{{ $pilihFilter }}">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Sektor Industri</label>
                <select name="sektor" onchange="this.form.jenis.value = ''; this.form.submit()" class="{{ $pilihFilter }}">
                    <option value="">Semua sektor</option>
                    @foreach($master['sektor'] as $s)
                        <option value="{{ $s->id }}" @selected($filter['sektor'] === (string) $s->id)>{{ $s->nama }}</option>
                    @endforeach
                    <option value="-" @selected($filter['sektor'] === '-')>(Belum diisi)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Jenis Industri</label>
                <select name="jenis" onchange="this.form.submit()" class="{{ $pilihFilter }}">
                    <option value="">Semua jenis</option>
                    @foreach($master['sektor'] as $s)
                        @continue(ctype_digit($filter['sektor']) && $filter['sektor'] !== (string) $s->id)
                        @if(!empty($master['jenis'][$s->id]))
                        <optgroup label="{{ $s->nama }}">
                            @foreach($master['jenis'][$s->id] as $j)
                                <option value="{{ $j['id'] }}" @selected($filter['jenis'] === (string) $j['id'])>{{ $j['nama'] }}</option>
                            @endforeach
                        </optgroup>
                        @endif
                    @endforeach
                    <option value="-" @selected($filter['jenis'] === '-')>(Belum diisi)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Dokumen Lingkungan</label>
                <select name="dokumen" onchange="this.form.submit()" class="{{ $pilihFilter }}">
                    <option value="">Semua dokumen</option>
                    @foreach($master['dokumen'] as $d)
                        <option value="{{ $d->id }}" @selected($filter['dokumen'] === (string) $d->id)>{{ $d->nama }}</option>
                    @endforeach
                    <option value="-" @selected($filter['dokumen'] === '-')>(Belum diisi)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Kecamatan</label>
                <select name="kecamatan" onchange="this.form.submit()" class="{{ $pilihFilter }}">
                    <option value="">Semua kecamatan</option>
                    @foreach($kecamatanList as $k)
                        <option value="{{ $k }}" @selected($filter['kecamatan'] === $k)>{{ $k }}</option>
                    @endforeach
                    <option value="-" @selected($filter['kecamatan'] === '-')>(Belum diisi)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Status</label>
                <select name="status" onchange="this.form.submit()" class="{{ $pilihFilter }}">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($filter['status'] === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($filter['status'] === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg">Terapkan</button>
                @if($adaFilter)
                    <a href="{{ route('admin.industri.index') }}" class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">Reset filter</a>
                @endif
                <span class="text-sm text-slate-500">{{ $industris->total() }} industri</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs text-slate-400">{{ $adaFilter ? 'Ekspor sesuai filter:' : 'Ekspor semua:' }}</span>
                <a href="{{ route('admin.industri.export.excel', $paramEkspor) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                    Excel
                </a>
                <a href="{{ route('admin.industri.export.pdf', $paramEkspor) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                    PDF
                </a>
            </div>
        </div>
    </form>

    {{-- Tabel --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Industri</th>
                        <th class="px-5 py-3.5">Lokasi</th>
                        <th class="px-5 py-3.5">Dokumen Lingkungan</th>
                        <th class="px-5 py-3.5">Penanggung Jawab</th>
                        <th class="px-5 py-3.5">Armada</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($industris as $i)
                    <tr class="hover:bg-slate-50 transition-colors align-top">
                        <td class="px-5 py-4 min-w-[14rem]">
                            <div class="font-semibold text-slate-800">{{ $i->nama }}</div>
                            @if($i->sektor || $i->jenisIndustri)
                                <div class="text-xs text-slate-500 mt-0.5">{{ collect([$i->sektor?->nama, $i->jenisIndustri?->nama])->filter()->implode(' · ') }}</div>
                            @endif
                            @if($i->telepon)
                                <div class="text-xs text-slate-500 mt-0.5">Telp. {{ $i->telepon }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-slate-600 min-w-[14rem]">
                            <div>{{ $i->alamat ?: '-' }}</div>
                            @if($i->desa || $i->kecamatan)
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ collect([$i->desa, $i->kecamatan ? 'Kec. ' . $i->kecamatan : null])->filter()->implode(', ') }}
                                </div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-slate-600">
                            @if($i->jenisDokumen)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">{{ $i->jenisDokumen->nama }}</span>
                            @else
                                -
                            @endif
                            @if($i->kbli)
                                <div class="text-xs text-slate-500 mt-1">KBLI {{ $i->kbli }}</div>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-slate-600 min-w-[12rem]">
                            @forelse(array_filter([1, 2], fn ($n) => $i->{'pj'.$n.'_nama'}) as $n)
                                <div class="{{ $loop->first ? '' : 'mt-2' }}">
                                    <div class="text-slate-700">{{ $i->{'pj'.$n.'_nama'} }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ collect([$i->{'pj'.$n.'_hp'}, $i->{'pj'.$n.'_email'}])->filter()->implode(' · ') }}
                                    </div>
                                </div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="px-5 py-4 text-slate-600">
                            @forelse($armadaText[$i->id] ?? [] as $label)
                                <div class="text-xs">{{ $label }}</div>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td class="px-5 py-4 text-center">
                            @if($i->aktif)
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Aktif</span>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('admin.limbah-b3.industri', $i) }}"
   class="px-3 py-1.5 text-xs font-medium text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors">Limbah B3</a>
                                <button type="button" onclick='openForm(@json($i))'
                                        class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">Ubah</button>
                                <form action="{{ route('admin.industri.destroy', $i) }}" method="POST"
                                      onsubmit="return confirm('Hapus industri ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center text-slate-500">
                            {{ $adaFilter ? 'Tidak ada industri yang cocok dengan filter.' : 'Belum ada industri. Klik "Tambah Industri" atau "Import Excel" untuk menambahkan.' }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($industris->hasPages())
        <div class="px-5 py-4 border-t border-slate-200 bg-slate-50">
            {{ $industris->links('pagination::tailwind') }}
        </div>
        @endif
    </div>
</div>

{{-- Modal: Tambah / Ubah --}}
<div id="modalIndustri" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="modalJudul" class="text-lg font-semibold text-slate-900">Tambah Industri</h2>
            <button type="button" onclick="closeForm()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>

        <form id="formIndustri" action="{{ route('admin.industri.store') }}" method="POST" class="p-6 space-y-5 overflow-y-auto">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">

            @if($formError)
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @php
                $input = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
                $lbl = 'block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide';
            @endphp

            {{-- Identitas --}}
            <div class="space-y-4">
                <div>
                    <label class="{{ $lbl }}">Nama Perusahaan <span class="text-red-500">*</span></label>
                    <input type="text" name="nama" id="f_nama" value="{{ old('nama') }}" required maxlength="200" class="{{ $input }}">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Sektor Industri</label>
                        <select name="sektor_industri_id" id="f_sektor" onchange="toggleBaru(this); isiJenis()" class="{{ $input }}"></select>
                        <input type="text" name="sektor_baru" id="f_sektor_baru" value="{{ old('sektor_baru') }}" maxlength="100"
                               placeholder="Nama sektor baru" class="{{ $input }} mt-2 hidden">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Jenis Industri</label>
                        <select name="jenis_industri_id" id="f_jenis" onchange="toggleBaru(this)" class="{{ $input }} disabled:bg-slate-50 disabled:text-slate-400"></select>
                        <input type="text" name="jenis_baru" id="f_jenis_baru" value="{{ old('jenis_baru') }}" maxlength="100"
                               placeholder="Nama jenis industri baru" class="{{ $input }} mt-2 hidden">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Jenis Dokumen Lingkungan</label>
                        <select name="jenis_dokumen_id" id="f_dokumen" onchange="toggleBaru(this)" class="{{ $input }}"></select>
                        <input type="text" name="dokumen_baru" id="f_dokumen_baru" value="{{ old('dokumen_baru') }}" maxlength="50"
                               placeholder="Nama jenis dokumen baru" class="{{ $input }} mt-2 hidden">
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Kode KBLI</label>
                        <input type="text" name="kbli" id="f_kbli" value="{{ old('kbli') }}" maxlength="150" placeholder="mis. 15201, 15202" class="{{ $input }}">
                    </div>
                </div>
            </div>

            {{-- Lokasi --}}
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div>
                    <label class="{{ $lbl }}">Lokasi Kegiatan / Alamat</label>
                    <input type="text" name="alamat" id="f_alamat" value="{{ old('alamat') }}" maxlength="255" class="{{ $input }}">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="{{ $lbl }}">Kecamatan</label>
                        <select name="kecamatan" id="f_kecamatan" onchange="isiDesa()" class="{{ $input }}"></select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Desa/Kelurahan</label>
                        <select name="desa" id="f_desa" class="{{ $input }}"></select>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Telepon Kantor</label>
                        <input type="text" name="telepon" id="f_telepon" value="{{ old('telepon') }}" maxlength="20" class="{{ $input }}">
                    </div>
                </div>
            </div>

            {{-- Penanggung jawab --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                @foreach([1, 2] as $n)
                <div class="space-y-3">
                    <p class="text-sm font-semibold text-slate-700">Penanggung Jawab {{ $n }}</p>
                    <input type="text" name="pj{{ $n }}_nama" id="f_pj{{ $n }}_nama" value="{{ old('pj'.$n.'_nama') }}" maxlength="150" placeholder="Nama" class="{{ $input }}">
                    <input type="text" name="pj{{ $n }}_hp" id="f_pj{{ $n }}_hp" value="{{ old('pj'.$n.'_hp') }}" maxlength="30" placeholder="No. HP" class="{{ $input }}">
                    <input type="email" name="pj{{ $n }}_email" id="f_pj{{ $n }}_email" value="{{ old('pj'.$n.'_email') }}" maxlength="150" placeholder="Email" class="{{ $input }}">
                </div>
                @endforeach
            </div>

            {{-- Armada --}}
            <div class="pt-4 border-t border-slate-100">
                <label class="{{ $lbl }}">Armada pengangkut ke TPA</label>
                <div id="f_armada_list" class="border border-slate-300 rounded-lg p-3 max-h-44 overflow-y-auto space-y-1.5 text-sm"></div>
                <p class="text-xs text-slate-400 mt-1">Armada dinas (Kantor DLH) tidak ditampilkan. Armada yang sudah dipakai industri lain juga tidak muncul.</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="aktif" id="f_aktif" value="1" checked
                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Aktif (tampil di pilihan industri)
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeForm()"
                        class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit"
                        class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Import Excel --}}
<div id="modalImport" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Import Data Perusahaan</h2>
            <button type="button" onclick="closeImport()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form action="{{ route('admin.industri.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4"
              onsubmit="this.querySelector('button[type=submit]').disabled = true">
            @csrf
            <p class="text-xs text-slate-500">
                Unggah file "Data Perusahaan" apa adanya (.xlsx / .xls, maks 5 MB).
                Perusahaan yang namanya sudah ada akan diperbarui, yang belum ada ditambahkan.
                Kecamatan dan desa diisi otomatis dari Lokasi Kegiatan, cek kembali setelah import.
                Belum punya file? <a href="{{ route('admin.industri.template') }}" class="text-emerald-700 underline">Unduh template kosong</a>.
            </p>
            <input type="file" name="excel_file" accept=".xlsx,.xls" required
                   class="text-sm text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-medium hover:file:bg-slate-200">
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeImport()" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white rounded-lg">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlStore  = @json(route('admin.industri.store'));
    const urlUpdate = @json(route('admin.industri.update', ['industri' => '__ID__']));

    const wilayah = @json($wilayah);
    const oldKecamatan = @json(old('kecamatan'));
    const oldDesa = @json(old('desa'));

    // Field teks biasa yang diisi saat Ubah
    const fieldTeks = ['nama', 'alamat', 'telepon', 'kbli',
                       'pj1_nama', 'pj1_hp', 'pj1_email', 'pj2_nama', 'pj2_hp', 'pj2_email'];

    // ---- Sektor / jenis / dokumen dari tabel master ----
    const master = @json($master);
    const oldMaster = {
        sektor: @json(old('sektor_industri_id')),
        jenis: @json(old('jenis_industri_id')),
        dokumen: @json(old('jenis_dokumen_id')),
    };

    function isiPilihan(select, daftar, terpilih, kosong, bolehBaru = true) {
        select.innerHTML = '';
        select.add(new Option(kosong, ''));
        daftar.forEach(d => select.add(new Option(d.nama, d.id)));
        if (bolehBaru) select.add(new Option('+ Tambah baru…', 'baru'));
        select.value = terpilih ? String(terpilih) : '';
        toggleBaru(select, false);
    }

    /** Tampilkan kotak isian nama baru kalau dipilih "+ Tambah baru…" */
    function toggleBaru(select, fokus = true) {
        const input = document.getElementById(select.id + '_baru');
        const baru = select.value === 'baru';
        input.classList.toggle('hidden', !baru);
        input.required = baru;
        if (!baru) input.value = '';
        else if (fokus) input.focus();
    }

    function isiSektor(terpilih = '') {
        isiPilihan(document.getElementById('f_sektor'), master.sektor, terpilih, '- Pilih sektor -');
    }

    function isiJenis(terpilih = '') {
        const sektor = document.getElementById('f_sektor').value;
        const select = document.getElementById('f_jenis');
        select.disabled = !sektor;
        if (!sektor) {
            isiPilihan(select, [], '', '- Pilih sektor dulu -', false);
            return;
        }
        // Sektor baru belum punya jenis: hanya bisa tambah baru
        isiPilihan(select, sektor === 'baru' ? [] : (master.jenis[sektor] || []), terpilih, '- Pilih jenis industri -');
    }

    function isiDokumen(terpilih = '') {
        isiPilihan(document.getElementById('f_dokumen'), master.dokumen, terpilih, '- Pilih jenis dokumen -');
    }

    function opsi(select, daftar, terpilih, kosong) {
        const list = [...daftar];
        // Nilai lama yang tidak ada di daftar (data lama) tetap ditampilkan
        if (terpilih && !list.includes(terpilih)) list.push(terpilih);
        select.innerHTML = '';
        select.add(new Option(kosong, ''));
        list.forEach(v => select.add(new Option(v, v, false, v === terpilih)));
        select.value = terpilih || '';
    }

    function isiKecamatan(terpilih = '') {
        opsi(document.getElementById('f_kecamatan'), Object.keys(wilayah), terpilih, '- Pilih kecamatan -');
    }

    function isiDesa(terpilih = '') {
        const kec = document.getElementById('f_kecamatan').value;
        opsi(document.getElementById('f_desa'), wilayah[kec] || [], terpilih, kec ? '- Pilih desa/kelurahan -' : '- Pilih kecamatan dulu -');
    }

    const armadaList     = @json($armadaList);
    const armadaMap      = @json($armadaMap);
    const armadaTerpakai = @json($armadaTerpakai);
    const oldArmada      = @json(old('armada_ids', []));

    function isiArmada(terpilih = [], industriId = null) {
        const box = document.getElementById('f_armada_list');
        const pilih = (terpilih || []).map(Number);
        box.innerHTML = '';

        // Tersedia: belum dipakai industri mana pun, atau dipakai industri yang sedang diubah
        const tersedia = armadaList.filter(a =>
            !(a.id in armadaTerpakai) || armadaTerpakai[a.id] === industriId || pilih.includes(a.id));

        if (!tersedia.length) {
            box.textContent = 'Tidak ada armada yang tersedia.';
            return;
        }

        tersedia.forEach(a => {
            const label = document.createElement('label');
            label.className = 'flex items-center gap-2 text-slate-700';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.name = 'armada_ids[]';
            cb.value = a.id;
            cb.checked = pilih.includes(a.id);
            cb.className = 'rounded border-slate-300 text-emerald-600 focus:ring-emerald-500';
            label.append(cb, document.createTextNode(a.label));
            box.appendChild(label);
        });
    }

    function openForm(data = null) {
        const form = document.getElementById('formIndustri');
        document.getElementById('modalJudul').textContent = data ? 'Ubah Industri' : 'Tambah Industri';
        form.action = data ? urlUpdate.replace('__ID__', data.id) : urlStore;
        document.getElementById('formMethod').value = data ? 'PUT' : 'POST';

        if (data) {
            fieldTeks.forEach(f => document.getElementById('f_' + f).value = data[f] || '');
            isiSektor(data.sektor_industri_id);
            isiJenis(data.jenis_industri_id);
            isiDokumen(data.jenis_dokumen_id);
            isiKecamatan(data.kecamatan || '');
            isiDesa(data.desa || '');
            document.getElementById('f_aktif').checked = !!data.aktif;
            isiArmada(armadaMap[data.id] || [], data.id);
        } else if (!@json($formError)) {
            form.reset();
            fieldTeks.forEach(f => document.getElementById('f_' + f).value = '');
            isiSektor();
            isiJenis();
            isiDokumen();
            isiKecamatan();
            isiDesa();
            isiArmada();
            document.getElementById('f_aktif').checked = true;
        } else {
            // Kembalikan isian setelah gagal validasi, termasuk nama baru yang sudah diketik
            const ketikan = {
                sektor: @json(old('sektor_baru')),
                jenis: @json(old('jenis_baru')),
                dokumen: @json(old('dokumen_baru')),
            };
            isiSektor(oldMaster.sektor);
            isiJenis(oldMaster.jenis);
            isiDokumen(oldMaster.dokumen);
            ['sektor', 'jenis', 'dokumen'].forEach(k => {
                if (oldMaster[k] === 'baru') document.getElementById('f_' + k + '_baru').value = ketikan[k] || '';
            });
            isiKecamatan(oldKecamatan || '');
            isiDesa(oldDesa || '');
            isiArmada(oldArmada, null);
        }
        document.getElementById('modalIndustri').classList.remove('hidden');
    }
    function closeForm() { document.getElementById('modalIndustri').classList.add('hidden'); }

    function openImport() { document.getElementById('modalImport').classList.remove('hidden'); }
    function closeImport() { document.getElementById('modalImport').classList.add('hidden'); }

    @if($formError) openForm(); @endif
</script>
@endsection