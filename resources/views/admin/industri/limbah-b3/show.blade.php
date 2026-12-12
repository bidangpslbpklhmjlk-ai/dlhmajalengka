@extends('layouts.admin')

@section('title', 'Limbah B3 · ' . $laporan->industri->nama . ' · ' . $laporan->label)

@section('content')
@php
    $kg = fn ($v) => \App\Services\Lb3Analisis::kg($v);
    $draft = $laporan->status !== 'final';
    $input = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
    $lbl = 'block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide';
    $btnPutih = 'inline-flex items-center gap-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors';

    $trxData = $transaksi->mapWithKeys(fn ($t) => [$t->id => [
        'arah'            => $t->arah,
        'tanggal'         => $t->tanggal->toDateString(),
        'jenis_limbah_id' => $t->jenis_limbah_id,
        'sumber'          => $t->sumber,
        'jumlah'          => $t->jumlah_kg,
        'satuan'          => 'kg',
        'pengelola_id'    => $t->pengelola_id,
        'no_dokumen'      => $t->no_dokumen,
        'keterangan'      => $t->keterangan,
    ]]);
    $saldoRows = $laporan->saldoAwal->map(fn ($s) => [
        'jenis_limbah_id' => $s->jenis_limbah_id, 'jumlah' => $s->jumlah_kg, 'satuan' => 'kg',
    ])->values();
    $formTrxError = $errors->any() && old('arah') !== null;
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
            <a href="{{ route('admin.limbah-b3.industri', $laporan->industri_id) }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Semua laporan {{ $laporan->industri->nama }}</a>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">{{ $laporan->industri->nama }}</h1>
            <p class="text-slate-600 mt-1">
                Logbook Limbah B3 · {{ $laporan->label }} ({{ $laporan->rentang }})
                @if($draft)
                    <span class="ml-2 inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Draft</span>
                @else
                    <span class="ml-2 inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Final (terkunci)</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.limbah-b3.cetak', $laporan) }}" target="_blank" class="{{ $btnPutih }}">Cetak PDF</a>
            <a href="{{ route('admin.limbah-b3.template') }}" class="{{ $btnPutih }}">Template</a>
            @if($draft)
                <button type="button" onclick="document.getElementById('modalImport').classList.remove('hidden')" class="{{ $btnPutih }}">Import Excel</button>
                <button type="button" onclick="bukaTrx()"
                        class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors">+ Transaksi</button>
            @endif
            <form action="{{ route('admin.limbah-b3.status', $laporan) }}" method="POST"
                  onsubmit="return confirm('{{ $draft ? 'Tandai laporan final? Transaksi dan saldo akan terkunci.' : 'Kembalikan laporan ke draft?' }}')">
                @csrf
                @method('PATCH')
                <button type="submit" class="{{ $btnPutih }}">{{ $draft ? 'Tandai final' : 'Kembalikan ke draft' }}</button>
            </form>
            @if($draft)
            <form action="{{ route('admin.limbah-b3.destroy', $laporan) }}" method="POST"
                  onsubmit="return confirm('Hapus laporan ini beserta semua transaksi, saldo, dan lampirannya?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg">Hapus</button>
            </form>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif
    @if(session('importErrors'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside">@foreach(session('importErrors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach(['awal' => 'Saldo awal', 'masuk' => 'Masuk', 'keluar' => 'Keluar', 'sisa' => 'Sisa di TPS'] as $k => $judul)
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs text-slate-500">{{ $judul }}</div>
            <div class="text-2xl font-bold text-slate-900">{{ $kg($analisis['total'][$k]) }} <span class="text-sm font-normal text-slate-500">kg</span></div>
        </div>
        @endforeach
    </div>

    {{-- Peringatan --}}
    @if(count($analisis['peringatan']))
    <div class="bg-white rounded-xl shadow-sm border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Hasil pemeriksaan otomatis ({{ count($analisis['peringatan']) }})</div>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach($analisis['peringatan'] as $p)
            <li class="px-5 py-2.5 flex items-start gap-3">
                <span class="mt-0.5 inline-flex shrink-0 px-2 py-0.5 rounded-full text-xs font-medium {{ $p['tingkat'] === 'tinggi' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">
                    {{ $p['tingkat'] === 'tinggi' ? 'Penting' : 'Catatan' }}
                </span>
                <span class="text-slate-700">{{ $p['pesan'] }}</span>
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Neraca per jenis --}}
    @if(count($analisis['jenis']))
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Neraca per jenis limbah</div>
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
                    @foreach($analisis['jenis'] as $d)
                    <tr>
                        <td class="px-5 py-3 text-slate-800">{{ $d['jenis']->label }}</td>
                        <td class="px-5 py-3 text-right">{{ $kg($d['awal']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $kg($d['masuk']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $kg($d['keluar']) }}</td>
                        <td class="px-5 py-3 text-right font-semibold {{ $d['sisa'] < -0.0005 ? 'text-red-600' : '' }}">{{ $kg($d['sisa']) }}</td>
                        <td class="px-5 py-3 text-slate-600">
                            {{ $d['jenis']->masa_simpan_hari ? $d['jenis']->masa_simpan_hari . ' hari' : 'belum diatur' }}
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

    {{-- Saldo awal --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Saldo awal</div>
        @if($draft)
        <form action="{{ route('admin.limbah-b3.saldo', $laporan) }}" method="POST" class="p-5 space-y-3">
            @csrf
            @method('PUT')
            <p class="text-xs text-slate-500">Sisa limbah di TPS pada awal periode. Dibawa otomatis dari triwulan sebelumnya saat laporan dibuat, bisa diubah di sini.</p>
            <div id="daftarSaldo" class="space-y-2"></div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="tambahSaldo()" class="px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">+ Tambah baris</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan saldo awal</button>
            </div>
        </form>
        @else
        <div class="p-5 text-sm text-slate-700">
            @forelse($laporan->saldoAwal as $s)
                <div>{{ $s->jenis->label }}: <span class="font-semibold">{{ $kg($s->jumlah_kg) }} kg</span></div>
            @empty
                <span class="text-slate-500">Tidak ada saldo awal.</span>
            @endforelse
        </div>
        @endif
    </div>

    {{-- Transaksi --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Transaksi ({{ $transaksi->count() }})</div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Arah</th>
                        <th class="px-4 py-3">Jenis limbah</th>
                        <th class="px-4 py-3">Sumber / tujuan</th>
                        <th class="px-4 py-3">No. dokumen</th>
                        <th class="px-4 py-3 text-right">Masuk (kg)</th>
                        <th class="px-4 py-3 text-right">Keluar (kg)</th>
                        <th class="px-4 py-3 text-right">Sisa jenis ini (kg)</th>
                        @if($draft)<th class="px-4 py-3 text-center">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transaksi as $t)
                    @php($sisa = $analisis['sisaSetelah'][$t->id] ?? 0)
                    <tr class="hover:bg-slate-50 align-top">
                        <td class="px-4 py-3 whitespace-nowrap">{{ $t->tanggal->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $t->arah === 'masuk' ? 'bg-blue-100 text-blue-700' : 'bg-violet-100 text-violet-700' }}">{{ $t->arah === 'masuk' ? 'Masuk' : 'Keluar' }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-800">{{ $t->jenis->label }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $t->arah === 'masuk' ? ($t->sumber ?: '-') : ($t->pengelola?->nama ?: 'tanpa tujuan') }}
                            @if($t->keterangan)<div class="text-xs text-slate-400">{{ $t->keterangan }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $t->no_dokumen ?: '-' }}</td>
                        <td class="px-4 py-3 text-right">{{ $t->arah === 'masuk' ? $kg($t->jumlah_kg) : '' }}</td>
                        <td class="px-4 py-3 text-right">{{ $t->arah === 'keluar' ? $kg($t->jumlah_kg) : '' }}</td>
                        <td class="px-4 py-3 text-right font-medium {{ $sisa < -0.0005 ? 'text-red-600' : 'text-slate-700' }}">{{ $kg($sisa) }}</td>
                        @if($draft)
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <button type="button" onclick="bukaTrx({{ $t->id }})" class="px-2 py-1 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg">Ubah</button>
                            <form action="{{ route('admin.limbah-b3.transaksi.destroy', [$laporan, $t]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus transaksi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg">Hapus</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $draft ? 9 : 8 }}" class="px-5 py-10 text-center text-slate-500">
                            Belum ada transaksi. Klik "+ Transaksi" atau "Import Excel".
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Lampiran --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Lampiran laporan asli ({{ $laporan->lampiran->count() }})</div>
        <div class="p-5 space-y-4">
            @if($laporan->lampiran->isNotEmpty())
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach($laporan->lampiran as $f)
                <li class="py-2 flex items-center justify-between gap-3">
                    <a href="{{ route('admin.limbah-b3.lampiran.download', [$laporan, $f]) }}" target="_blank" class="text-blue-600 hover:underline break-all">{{ $f->nama_asli }}</a>
                    <span class="flex items-center gap-3 shrink-0">
                        <span class="text-xs text-slate-400">{{ number_format($f->ukuran / 1048576, 2, ',', '.') }} MB</span>
                        @if($draft)
                        <form action="{{ route('admin.limbah-b3.lampiran.destroy', [$laporan, $f]) }}" method="POST"
                              onsubmit="return confirm('Hapus lampiran ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-red-600 hover:bg-red-50 px-2 py-1 rounded-lg">Hapus</button>
                        </form>
                        @endif
                    </span>
                </li>
                @endforeach
            </ul>
            @endif
            <form action="{{ route('admin.limbah-b3.lampiran.store', $laporan) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="berkas[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx"
                       class="text-sm text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-medium hover:file:bg-slate-200">
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-800 hover:bg-slate-900 text-white rounded-lg">Unggah</button>
                <span class="text-xs text-slate-500">PDF logbook dan manifest asli dari industri. Maks 20 MB per file.</span>
            </form>
        </div>
    </div>

    {{-- Catatan pemeriksaan --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-200 font-semibold text-slate-700">Catatan pemeriksaan</div>
        <form action="{{ route('admin.limbah-b3.catatan', $laporan) }}" method="POST" class="p-5 space-y-3">
            @csrf
            @method('PUT')
            <textarea name="catatan" rows="3" maxlength="5000" class="{{ $input }}" placeholder="Temuan atau tindak lanjut dari pemeriksaan DLH">{{ old('catatan', $laporan->catatan) }}</textarea>
            <button type="submit" class="px-4 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan catatan</button>
        </form>
    </div>
</div>

{{-- Modal: Transaksi --}}
<div id="modalTrx" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="judulTrx" class="text-lg font-semibold text-slate-900">Tambah transaksi</h2>
            <button type="button" onclick="tutupTrx()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formTrx" method="POST" class="p-6 space-y-4 overflow-y-auto">
            @csrf
            <input type="hidden" name="_method" id="trxMethod" value="POST">
            <input type="hidden" name="_edit_id" id="trxEditId" value="">

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="{{ $lbl }}">Arah</label>
                    <select name="arah" onchange="aturForm()" class="{{ $input }}">
                        <option value="masuk">Masuk ke TPS</option>
                        <option value="keluar">Keluar (diserahkan)</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $lbl }}">Tanggal</label>
                    <input type="date" name="tanggal" required min="{{ $laporan->periodeMulai()->toDateString() }}" max="{{ $laporan->periodeSelesai()->toDateString() }}" class="{{ $input }}">
                </div>
            </div>

            <div>
                <label class="{{ $lbl }}">Jenis limbah</label>
                <select name="jenis_limbah_id" required onchange="aturForm()" class="{{ $input }}">
                    <option value="">- Pilih jenis limbah -</option>
                    @foreach($jenisList as $j)
                        <option value="{{ $j->id }}">{{ $j->label }}</option>
                    @endforeach
                    <option value="baru">+ Tambah jenis baru…</option>
                </select>
                <div id="boxJenisBaru" class="hidden grid grid-cols-3 gap-2 mt-2">
                    <input type="text" name="jenis_kode_baru" maxlength="20" placeholder="Kode" class="{{ $input }}">
                    <input type="text" name="jenis_nama_baru" maxlength="200" placeholder="Nama jenis limbah baru" class="{{ $input }} col-span-2">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <div class="col-span-2">
                    <label class="{{ $lbl }}">Jumlah</label>
                    <input type="number" name="jumlah" required step="any" min="0" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $lbl }}">Satuan</label>
                    <select name="satuan" class="{{ $input }}">
                        <option value="kg">kg</option>
                        <option value="ton">ton</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="{{ $lbl }}">Sumber limbah</label>
                <input type="text" name="sumber" maxlength="150" placeholder="mis. Ranap, Haemodialisa, Rajal" class="{{ $input }}">
            </div>

            <div id="boxPengelola" class="hidden space-y-2">
                <label class="{{ $lbl }}">Pengelola / tujuan</label>
                <select name="pengelola_id" onchange="aturForm()" class="{{ $input }}">
                    <option value="">- Belum diisi -</option>
                    @foreach($pengelolaList as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                    <option value="baru">+ Tambah pengelola baru…</option>
                </select>
                <input type="text" name="pengelola_baru" id="boxPengelolaBaru" maxlength="200" placeholder="Nama pengelola baru" class="{{ $input }} hidden">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="{{ $lbl }}">No. dokumen / manifest</label>
                    <input type="text" name="no_dokumen" maxlength="150" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $lbl }}">Keterangan</label>
                    <input type="text" name="keterangan" maxlength="255" class="{{ $input }}">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupTrx()" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Import --}}
<div id="modalImport" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Import transaksi {{ $laporan->label }}</h2>
            <button type="button" onclick="document.getElementById('modalImport').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form action="{{ route('admin.limbah-b3.import', $laporan) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4"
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
                <button type="button" onclick="document.getElementById('modalImport').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white rounded-lg">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
    const trx = @json($trxData);
    const urlTambah = @json(route('admin.limbah-b3.transaksi.store', $laporan));
    const urlUbah = @json(route('admin.limbah-b3.transaksi.update', ['laporan' => $laporan->id, 'transaksi' => '__ID__']));
    const jenisOpsi = @json($jenisList->map(fn ($j) => ['id' => $j->id, 'label' => $j->label])->values());
    const saldoAwal = @json(array_values(old('saldo', $saldoRows->all())));

    // ---- Transaksi ----
    function aturForm() {
        const f = document.getElementById('formTrx');
        if (f.arah.value !== 'keluar') f.pengelola_id.value = '';
        document.getElementById('boxJenisBaru').classList.toggle('hidden', f.jenis_limbah_id.value !== 'baru');
        document.getElementById('boxPengelola').classList.toggle('hidden', f.arah.value !== 'keluar');
        document.getElementById('boxPengelolaBaru').classList.toggle('hidden', f.pengelola_id.value !== 'baru');
    }

    function bukaTrx(id = null, nilai = null) {
        const f = document.getElementById('formTrx');
        const n = nilai || (id ? trx[id] : {});
        f.action = id ? urlUbah.replace('__ID__', id) : urlTambah;
        document.getElementById('trxMethod').value = id ? 'PUT' : 'POST';
        document.getElementById('trxEditId').value = id || '';
        document.getElementById('judulTrx').textContent = id ? 'Ubah transaksi' : 'Tambah transaksi';
        ['tanggal', 'sumber', 'jumlah', 'no_dokumen', 'keterangan', 'jenis_kode_baru', 'jenis_nama_baru', 'pengelola_baru']
            .forEach(k => f[k].value = n[k] ?? '');
        f.arah.value = n.arah || 'masuk';
        f.satuan.value = n.satuan || 'kg';
        f.jenis_limbah_id.value = n.jenis_limbah_id ?? '';
        f.pengelola_id.value = n.pengelola_id ?? '';
        aturForm();
        document.getElementById('modalTrx').classList.remove('hidden');
    }
    function tutupTrx() { document.getElementById('modalTrx').classList.add('hidden'); }

    // ---- Saldo awal ----
    let idxSaldo = 0;
    function tambahSaldo(r = {}) {
        const box = document.getElementById('daftarSaldo');
        if (!box) return;
        const i = idxSaldo++;
        const cls = @json($input);
        const row = document.createElement('div');
        row.className = 'flex flex-wrap items-center gap-2';
        row.innerHTML =
            `<select name="saldo[${i}][jenis_limbah_id]" class="${cls} sm:w-80"></select>` +
            `<input type="number" name="saldo[${i}][jumlah]" step="any" min="0" placeholder="Jumlah" class="${cls} sm:w-40">` +
            `<select name="saldo[${i}][satuan]" class="${cls} sm:w-24"><option value="kg">kg</option><option value="ton">ton</option></select>` +
            `<button type="button" class="px-2 py-1 text-sm text-red-600 hover:bg-red-50 rounded-lg">Hapus</button>`;
        const sel = row.querySelector('select');
        sel.add(new Option('- Pilih jenis limbah -', ''));
        jenisOpsi.forEach(j => sel.add(new Option(j.label, j.id)));
        sel.value = r.jenis_limbah_id ?? '';
        row.querySelector('input').value = r.jumlah ?? '';
        row.querySelectorAll('select')[1].value = r.satuan || 'kg';
        row.querySelector('button').onclick = () => row.remove();
        box.appendChild(row);
    }
    saldoAwal.forEach(r => tambahSaldo(r));
    if (!saldoAwal.length) tambahSaldo();

    @if($formTrxError)
        bukaTrx(@json(old('_edit_id') ?: null), @json(old()));
    @endif
</script>
@endsection
