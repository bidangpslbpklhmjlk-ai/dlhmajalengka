@extends('layouts.admin')

@section('title', 'Limbah B3 - ' . $laporan->industri->nama)

@section('content')
@php
    $kg = fn ($v) => \App\Services\Lb3Analisis::kg($v);
    $final = $laporan->status === 'final';
    $mulai = $laporan->periodeMulai();
    $selesai = $laporan->periodeSelesai();
    $tglDefault = today()->between($mulai, $selesai) ? today() : $mulai;
    $input = 'w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500';
    $lbl = 'block text-xs font-medium text-slate-600 mb-1.5 uppercase tracking-wide';
    $btn = 'px-2.5 py-1 text-xs font-medium rounded-md transition-colors';
    $adaError = $errors->any();
        $teksOtomatis = (function () use ($laporan, $analisis, $kg) {
        $t = $analisis['total'];
        $baris = [];
        $baris[] = 'Hasil pemeriksaan ' . $laporan->label . ' (' . $laporan->rentang . ') untuk ' . $laporan->industri->nama . '.';
        $baris[] = '';
        $baris[] = 'Ringkasan: saldo awal ' . $kg($t['awal']) . ' kg, masuk ' . $kg($t['masuk'])
                 . ' kg, keluar ' . $kg($t['keluar']) . ' kg, sisa di TPS ' . $kg($t['sisa']) . ' kg.';

        $sisaJenis = collect($analisis['jenis'])->filter(fn ($d) => $d['sisa'] > 0.0005);
        if ($sisaJenis->isNotEmpty()) {
            $baris[] = '';
            $baris[] = 'Limbah yang masih ada di TPS:';
            foreach ($sisaJenis as $d) {
                $baris[] = '- ' . $d['jenis']->label . ': ' . $kg($d['sisa']) . ' kg'
                         . ($d['tertua'] ? ' (tertua ' . $d['tertua']->translatedFormat('d M Y') . ')' : '');
            }
        }

        $temuan = collect($analisis['peringatan'])->sortBy(fn ($p) => $p['tingkat'] === 'tinggi' ? 0 : 1)->values();
        $baris[] = '';
        if ($temuan->isEmpty()) {
            $baris[] = 'Temuan: tidak ada dari pemeriksaan otomatis.';
        } else {
            $baris[] = 'Temuan:';
            foreach ($temuan as $i => $p) {
                $baris[] = ($i + 1) . '. [' . ($p['tingkat'] === 'tinggi' ? 'Masalah' : 'Catatan') . '] ' . $p['pesan'];
            }
        }

        $baris[] = '';
        $baris[] = 'Tindak lanjut: ';

        return mb_substr(implode("\n", $baris), 0, 4900); // batas kolom catatan 5000 karakter
    })();
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    @include('admin.neraca-sampah._tab-jenis', ['aktif' => 'b3', 'industri' => $laporan->industri])

    {{-- Header --}}
    <div class="flex flex-wrap justify-between items-start gap-3">
        <div>
            <a href="{{ route('admin.neraca-sampah.b3.index', ['tahun' => $laporan->tahun, 'triwulan' => $laporan->triwulan]) }}" class="text-xs text-slate-500 hover:text-slate-700">&larr; Daftar {{ $laporan->label }}</a>
            <div class="flex items-center gap-2 mt-1">
                <h1 class="text-2xl font-bold text-slate-900">{{ $laporan->industri->nama }}</h1>
                @if($final)
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">Final · terkunci</span>
                @else
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-700">Draft</span>
                @endif
            </div>
            <p class="text-slate-500 mt-1">{{ $laporan->label }} · {{ $laporan->rentang }}
                @if($laporan->industri->sektor) · {{ $laporan->industri->sektor->nama }} @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.neraca-sampah.b3.cetak', $laporan) }}" target="_blank"
               class="px-4 py-2 text-sm font-medium text-red-700 bg-red-50 hover:bg-red-100 rounded-lg">Cetak PDF</a>
            <form action="{{ route('admin.neraca-sampah.b3.status', $laporan) }}" method="POST"
                  onsubmit="return confirm('{{ $final ? 'Kembalikan laporan ke draft?' : 'Tandai laporan final? Transaksi dan saldo akan terkunci.' }}')">
                @csrf @method('PATCH')
                <button type="submit" class="px-4 py-2 text-sm font-medium {{ $final ? 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-50' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }} rounded-lg">
                    {{ $final ? 'Kembalikan ke draft' : 'Tandai final' }}
                </button>
            </form>
            @unless($final)
            <form action="{{ route('admin.neraca-sampah.b3.destroy', $laporan) }}" method="POST"
                  onsubmit="return confirm('Hapus laporan ini beserta seluruh transaksi dan lampirannya?')">
                @csrf @method('DELETE')
                <button type="submit" class="px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg">Hapus</button>
            </form>
            @endunless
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
            <p class="font-medium mb-1">Baris yang perlu diperbaiki:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach(session('importErrors') as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif
    @if($adaError)
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
            <ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Pemeriksaan otomatis --}}
    @if(count($analisis['peringatan']))
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-200 bg-slate-50">
            <h2 class="font-semibold text-slate-800">Hasil pemeriksaan otomatis ({{ count($analisis['peringatan']) }})</h2>
        </div>
        <ul class="divide-y divide-slate-100 text-sm">
            @foreach(collect($analisis['peringatan'])->sortBy(fn ($p) => $p['tingkat'] === 'tinggi' ? 0 : 1) as $p)
                <li class="px-5 py-2.5 flex gap-3">
                    <span class="shrink-0 mt-0.5 inline-flex h-fit px-2 py-0.5 rounded-full text-xs font-medium {{ $p['tingkat'] === 'tinggi' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">
                        {{ $p['tingkat'] === 'tinggi' ? 'Masalah' : 'Catatan' }}
                    </span>
                    <span class="text-slate-700">{{ $p['pesan'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    @else
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg text-sm">Pemeriksaan otomatis: tidak ada temuan.</div>
    @endif

    {{-- Ringkasan per jenis --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Neraca per jenis limbah (kg)</h2>
            @unless($final)
                <button type="button" onclick="bukaModal('modalSaldo')" class="px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg">Ubah saldo awal</button>
            @endunless
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Jenis limbah</th>
                        <th class="px-5 py-3 text-right">Saldo awal</th>
                        <th class="px-5 py-3 text-right">Masuk</th>
                        <th class="px-5 py-3 text-right">Keluar</th>
                        <th class="px-5 py-3 text-right">Sisa di TPS</th>
                        <th class="px-5 py-3">Masa simpan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($analisis['jenis'] as $d)
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-800">{{ $d['jenis']->label }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ $kg($d['awal']) }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ $kg($d['masuk']) }}</td>
                        <td class="px-5 py-3 text-right text-slate-600">{{ $kg($d['keluar']) }}</td>
                        <td class="px-5 py-3 text-right font-semibold {{ $d['sisa'] < -0.0005 ? 'text-red-600' : 'text-slate-900' }}">{{ $kg($d['sisa']) }}</td>
                        <td class="px-5 py-3 text-xs text-slate-500">
                            {{ $d['jenis']->masa_simpan_hari ? $d['jenis']->masa_simpan_hari . ' hari' : 'belum diatur' }}
                            @if($d['tertua'] && $d['sisa'] > 0.0005) · tertua {{ $d['tertua']->translatedFormat('d M Y') }} @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
                @if(count($analisis['jenis']) > 1)
                <tfoot class="bg-slate-50 font-semibold text-slate-800 border-t border-slate-200">
                    <tr>
                        <td class="px-5 py-3">Total</td>
                        <td class="px-5 py-3 text-right">{{ $kg($analisis['total']['awal']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $kg($analisis['total']['masuk']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $kg($analisis['total']['keluar']) }}</td>
                        <td class="px-5 py-3 text-right">{{ $kg($analisis['total']['sisa']) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Transaksi --}}
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap justify-between items-center gap-3">
            <h2 class="text-lg font-semibold text-slate-900">Transaksi ({{ $transaksi->count() }})</h2>
            @unless($final)
            <div class="flex items-center gap-2">
                <button type="button" onclick="bukaModal('modalImport')" class="px-3 py-1.5 text-sm font-medium bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 rounded-lg">Import Excel</button>
                <button type="button" onclick="bukaTransaksi()" class="px-3 py-1.5 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">+ Transaksi</button>
            </div>
            @endunless
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Arah</th>
                        <th class="px-4 py-3">Jenis limbah</th>
                        <th class="px-4 py-3">Sumber</th>
                        <th class="px-4 py-3 text-right">Jumlah (kg)</th>
                        <th class="px-4 py-3">Pengelola / tujuan</th>
                        <th class="px-4 py-3">No. dokumen</th>
                        <th class="px-4 py-3 text-right">Sisa jenis ini</th>
                        @unless($final)<th class="px-4 py-3 text-center">Aksi</th>@endunless
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transaksi as $t)
                    @php
                        $dataT = [
                            'arah' => $t->arah, 'tanggal' => $t->tanggal->toDateString(), 'jenis_limbah_id' => $t->jenis_limbah_id,
                            'sumber' => $t->sumber, 'jumlah' => $t->jumlah_kg, 'pengelola_id' => $t->pengelola_id,
                            'no_dokumen' => $t->no_dokumen, 'keterangan' => $t->keterangan,
                        ];
                        $sisa = $analisis['sisaSetelah'][$t->id] ?? 0;
                    @endphp
                    <tr class="hover:bg-slate-50 transition-colors align-top">
                        <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ $t->tanggal->translatedFormat('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $t->arah === 'masuk' ? 'bg-blue-50 text-blue-700' : 'bg-violet-50 text-violet-700' }}">{{ ucfirst($t->arah) }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-800">{{ $t->jenis->label }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $t->sumber ?: '-' }}</td>
                        <td class="px-4 py-3 text-right font-medium text-slate-800">{{ $kg($t->jumlah_kg) }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $t->arah === 'keluar' ? ($t->pengelola?->nama ?? '-') : '' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $t->no_dokumen ?: ($t->arah === 'keluar' ? '-' : '') }}</td>
                        <td class="px-4 py-3 text-right {{ $sisa < -0.0005 ? 'text-red-600 font-medium' : 'text-slate-500' }}">{{ $kg($sisa) }}</td>
                        @unless($final)
                        <td class="px-4 py-3 text-center whitespace-nowrap">
                            <button type="button" class="{{ $btn }} text-blue-600 hover:bg-blue-50"
                                    onclick='bukaTransaksi(@json($dataT), @json(route('admin.neraca-sampah.b3.transaksi.update', [$laporan, $t])))'>Ubah</button>
                            <form action="{{ route('admin.neraca-sampah.b3.transaksi.destroy', [$laporan, $t]) }}" method="POST" class="inline" onsubmit="return confirm('Hapus transaksi ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                            </form>
                        </td>
                        @endunless
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-5 py-10 text-center text-slate-500">Belum ada transaksi. Tambahkan satu per satu atau import dari Excel.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Lampiran --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-lg font-semibold text-slate-900">Lampiran laporan asli</h2>
                <p class="text-xs text-slate-500 mt-0.5">Logbook, manifest, atau berita acara dari industri (PDF, gambar, Excel, Word; maks 20 MB per file)</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse($laporan->lampiran as $f)
                <li class="px-5 py-3 flex items-center gap-3 text-sm">
                    <a href="{{ route('admin.neraca-sampah.b3.lampiran.download', [$laporan, $f]) }}" target="_blank" class="flex-1 text-blue-600 hover:underline truncate">{{ $f->nama_asli }}</a>
                    <span class="text-xs text-slate-400 shrink-0">{{ number_format($f->ukuran / 1024, 0, ',', '.') }} KB</span>
                    @unless($final)
                    <form action="{{ route('admin.neraca-sampah.b3.lampiran.destroy', [$laporan, $f]) }}" method="POST" onsubmit="return confirm('Hapus lampiran ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="{{ $btn }} text-red-600 hover:bg-red-50">Hapus</button>
                    </form>
                    @endunless
                </li>
                @empty
                <li class="px-5 py-6 text-center text-sm text-slate-500">Belum ada lampiran.</li>
                @endforelse
            </ul>
            <form action="{{ route('admin.neraca-sampah.b3.lampiran.store', $laporan) }}" method="POST" enctype="multipart/form-data"
                  class="px-5 py-4 border-t border-slate-100 flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="berkas[]" multiple required accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.doc,.docx"
                       class="text-sm text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-medium hover:file:bg-slate-200">
                <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-800 hover:bg-slate-900 text-white rounded-lg">Unggah</button>
            </form>
        </div>

        {{-- Catatan pemeriksaan --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="text-lg font-semibold text-slate-900">Catatan pemeriksaan DLH</h2>
                <p class="text-xs text-slate-500 mt-0.5">Temuan, tindak lanjut, atau hasil konfirmasi ke industri. Tampil di cetakan.</p>
            </div>
            <form action="{{ route('admin.neraca-sampah.b3.catatan', $laporan) }}" method="POST" class="p-5 space-y-3">
                @csrf @method('PUT')
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="isiCatatan(false)" class="px-3 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg">Isi otomatis</button>
                    <button type="button" onclick="isiCatatan(true)" class="px-3 py-1.5 text-xs font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg">Tambahkan di bawah</button>
                    <span class="text-xs text-slate-400">Teks bisa diedit dulu. Belum tersimpan sampai Anda klik Simpan catatan.</span>
                </div>
                <textarea name="catatan" id="catatanDlh" rows="10" maxlength="5000" class="{{ $input }}"
                          placeholder="mis. Sisa fly ash tinggi, akan dimintakan jadwal penyerahan ke pengelola.">{{ old('catatan', $laporan->catatan) }}</textarea>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 text-sm font-medium bg-slate-800 hover:bg-slate-900 text-white rounded-lg">Simpan catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal: transaksi --}}
<div id="modalTransaksi" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 id="tJudul" class="text-lg font-semibold text-slate-900">Tambah Transaksi</h2>
            <button type="button" onclick="tutupModal('modalTransaksi')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form id="formTransaksi" method="POST" class="p-6 space-y-4 overflow-y-auto">
            @csrf
            <input type="hidden" name="_method" id="tMethod" value="POST">
            <input type="hidden" name="_modal" value="transaksi">
            <input type="hidden" name="_url" id="tUrl">

            <div class="flex gap-2">
                @foreach(['masuk' => 'Limbah masuk ke TPS', 'keluar' => 'Limbah keluar (diserahkan)'] as $v => $teks)
                <label class="flex-1 cursor-pointer">
                    <input type="radio" name="arah" value="{{ $v }}" class="peer sr-only" onchange="aturArah()" {{ $v === 'masuk' ? 'checked' : '' }}>
                    <span class="block text-center text-sm font-medium px-3 py-2 rounded-lg border border-slate-300 text-slate-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600">{{ $teks }}</span>
                </label>
                @endforeach
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="{{ $lbl }}">Tanggal <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal" id="tTanggal" required min="{{ $mulai->toDateString() }}" max="{{ $selesai->toDateString() }}" class="{{ $input }}">
                </div>
                <div>
                    <label class="{{ $lbl }}">Jumlah <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <input type="number" name="jumlah" id="tJumlah" required step="0.001" min="0.001" class="{{ $input }}">
                        <select name="satuan" id="tSatuan" class="border border-slate-300 rounded-lg px-2 py-2 text-sm">
                            <option value="kg">kg</option>
                            <option value="ton">ton</option>
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label class="{{ $lbl }}">Jenis limbah B3 <span class="text-red-500">*</span></label>
                <select name="jenis_limbah_id" id="tJenis" required onchange="aturBaru('tJenis', 'blokJenisBaru')" class="{{ $input }}">
                    <option value="">- Pilih jenis limbah -</option>
                    @foreach($jenisList as $j)
                        <option value="{{ $j->id }}">{{ $j->label }}</option>
                    @endforeach
                    <option value="baru">+ Tambah baru…</option>
                </select>
                <div id="blokJenisBaru" class="hidden mt-2 grid grid-cols-3 gap-2">
                    <input type="text" name="jenis_kode_baru" id="tJenisKodeBaru" maxlength="20" placeholder="Kode (opsional)" class="{{ $input }}">
                    <input type="text" name="jenis_nama_baru" id="tJenisNamaBaru" maxlength="200" placeholder="Nama jenis limbah baru" class="{{ $input }} col-span-2">
                </div>
            </div>

            <div id="blokMasuk">
                <label class="{{ $lbl }}">Sumber limbah</label>
                <input type="text" name="sumber" id="tSumber" maxlength="150" placeholder="mis. Produksi, IPAL, Boiler, Rawat inap" class="{{ $input }}">
            </div>

            <div id="blokKeluar" class="hidden space-y-4">
                <div>
                    <label class="{{ $lbl }}">Pengelola / tujuan penyerahan</label>
                    <select name="pengelola_id" id="tPengelola" onchange="aturBaru('tPengelola', 'blokPengelolaBaru')" class="{{ $input }}">
                        <option value="">- Pilih pengelola -</option>
                        @foreach($pengelolaList as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                        <option value="baru">+ Tambah baru…</option>
                    </select>
                    <div id="blokPengelolaBaru" class="hidden mt-2">
                        <input type="text" name="pengelola_baru" id="tPengelolaBaru" maxlength="200" placeholder="Nama pengelola baru" class="{{ $input }}">
                    </div>
                </div>
            </div>

            <div>
                <label class="{{ $lbl }}">No. dokumen / manifest</label>
                <input type="text" name="no_dokumen" id="tDokumen" maxlength="150" class="{{ $input }}">
            </div>
            <div>
                <label class="{{ $lbl }}">Keterangan</label>
                <input type="text" name="keterangan" id="tKet" maxlength="255" class="{{ $input }}">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModal('modalTransaksi')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: saldo awal --}}
<div id="modalSaldo" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Saldo awal {{ $laporan->label }}</h2>
            <button type="button" onclick="tutupModal('modalSaldo')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form action="{{ route('admin.neraca-sampah.b3.saldo', $laporan) }}" method="POST" class="p-6 space-y-3 overflow-y-auto">
            @csrf @method('PUT')
            <p class="text-xs text-slate-500">Limbah yang masih ada di TPS pada {{ $mulai->translatedFormat('d F Y') }}. Otomatis terisi dari sisa laporan sebelumnya saat laporan dibuat. Kosongkan jumlah untuk menghapus baris.</p>
            @php $saldoBaris = $laporan->saldoAwal->values(); $jumlahBaris = max($saldoBaris->count() + 2, 3); @endphp
            @for($i = 0; $i < $jumlahBaris; $i++)
                @php $s = $saldoBaris[$i] ?? null; @endphp
                <div class="grid grid-cols-12 gap-2">
                    <select name="saldo[{{ $i }}][jenis_limbah_id]" class="{{ $input }} col-span-7">
                        <option value="">- Jenis limbah -</option>
                        @foreach($jenisList as $j)
                            <option value="{{ $j->id }}" @selected($s && (int) $s->jenis_limbah_id === (int) $j->id)>{{ $j->label }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="saldo[{{ $i }}][jumlah]" step="0.001" min="0" value="{{ $s ? $s->jumlah_kg : '' }}" placeholder="Jumlah" class="{{ $input }} col-span-3">
                    <select name="saldo[{{ $i }}][satuan]" class="border border-slate-300 rounded-lg px-2 py-2 text-sm col-span-2">
                        <option value="kg">kg</option>
                        <option value="ton">ton</option>
                    </select>
                </div>
            @endfor
            <p class="text-xs text-slate-400">Jenis limbah yang belum ada ditambahkan dulu lewat tombol "+ Transaksi" atau menu Jenis Limbah &amp; Pengelola.</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModal('modalSaldo')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: import --}}
<div id="modalImport" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-lg font-semibold text-slate-900">Import transaksi dari Excel</h2>
            <button type="button" onclick="tutupModal('modalImport')" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
        </div>
        <form action="{{ route('admin.neraca-sampah.b3.import', $laporan) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4"
              onsubmit="this.querySelector('button[type=submit]').disabled = true">
            @csrf
            <p class="text-xs text-slate-500">
                Gunakan <a href="{{ route('admin.neraca-sampah.b3.template') }}" class="text-emerald-700 underline">template import</a>:
                satu baris satu kejadian masuk atau keluar, tanggal dd/mm/yyyy di dalam {{ $laporan->label }}.
                Kalau ada satu baris yang salah, seluruh import dibatalkan dan tidak ada data yang tersimpan.
            </p>
            <input type="file" name="excel_file" accept=".xlsx,.xls" required
                   class="text-sm text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-slate-100 file:text-slate-700 file:font-medium hover:file:bg-slate-200">
            <div class="space-y-1.5 text-sm text-slate-700">
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="tambah" checked class="text-emerald-600 focus:ring-emerald-500"> Tambahkan ke transaksi yang sudah ada</label>
                <label class="flex items-center gap-2"><input type="radio" name="mode" value="ganti" class="text-emerald-600 focus:ring-emerald-500"> Ganti seluruh transaksi laporan ini</label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModal('modalImport')" class="px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                <button type="submit" class="px-5 py-2 text-sm font-medium bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg disabled:opacity-60">Import</button>
            </div>
        </form>
    </div>
</div>

<script>
    const urlTransaksiBaru = @json(route('admin.neraca-sampah.b3.transaksi.store', $laporan));
    const tglDefault = @json($tglDefault->toDateString());
    const lama = @json(old());

    function bukaModal(id) { document.getElementById(id).classList.remove('hidden'); }
    function tutupModal(id) { document.getElementById(id).classList.add('hidden'); }

    function atur(id, nilai) { document.getElementById(id).value = nilai ?? ''; }

    /** Tampilkan kotak "tambah baru" kalau dipilih "+ Tambah baru…" */
    function aturBaru(selectId, blokId) {
        const baru = document.getElementById(selectId).value === 'baru';
        document.getElementById(blokId).classList.toggle('hidden', !baru);
        document.querySelectorAll('#' + blokId + ' input').forEach(i => { if (!baru) i.value = ''; });
        if (selectId === 'tJenis') document.getElementById('tJenisNamaBaru').required = baru;
        if (selectId === 'tPengelola') document.getElementById('tPengelolaBaru').required = baru;
    }

    /** Sumber hanya untuk limbah masuk; pengelola hanya untuk limbah keluar */
    function aturArah() {
        const keluar = document.querySelector('input[name=arah]:checked').value === 'keluar';
        document.getElementById('blokKeluar').classList.toggle('hidden', !keluar);
        document.getElementById('blokMasuk').classList.toggle('hidden', keluar);
    }

    function setArah(nilai) {
        document.querySelectorAll('input[name=arah]').forEach(r => r.checked = r.value === nilai);
        aturArah();
    }

    function bukaTransaksi(data = null, url = null) {
        document.getElementById('tJudul').textContent = data ? 'Ubah Transaksi' : 'Tambah Transaksi';
        document.getElementById('formTransaksi').action = url || urlTransaksiBaru;
        document.getElementById('tUrl').value = url || urlTransaksiBaru;
        document.getElementById('tMethod').value = data ? 'PUT' : 'POST';

        const d = data || {arah: 'masuk', tanggal: tglDefault, satuan: 'kg'};
        setArah(d.arah);
        atur('tTanggal', d.tanggal);
        atur('tJumlah', d.jumlah);
        atur('tSatuan', 'kg');
        atur('tJenis', d.jenis_limbah_id);
        atur('tSumber', d.sumber);
        atur('tPengelola', d.pengelola_id);
        atur('tDokumen', d.no_dokumen);
        atur('tKet', d.keterangan);
        aturBaru('tJenis', 'blokJenisBaru');
        aturBaru('tPengelola', 'blokPengelolaBaru');
        bukaModal('modalTransaksi');
    }

    // Setelah gagal validasi di form transaksi, buka lagi dengan isian tadi
    @if($adaError && old('_modal') === 'transaksi')
    (function () {
        bukaTransaksi(null, lama._url);
        document.getElementById('tJudul').textContent = lama._method === 'PUT' ? 'Ubah Transaksi' : 'Tambah Transaksi';
        document.getElementById('tMethod').value = lama._method || 'POST';
        setArah(lama.arah || 'masuk');
        atur('tTanggal', lama.tanggal);
        atur('tJumlah', lama.jumlah);
        atur('tSatuan', lama.satuan || 'kg');
        atur('tJenis', lama.jenis_limbah_id);
        atur('tJenisKodeBaru', lama.jenis_kode_baru);
        atur('tJenisNamaBaru', lama.jenis_nama_baru);
        atur('tSumber', lama.sumber);
        atur('tPengelola', lama.pengelola_id);
        atur('tPengelolaBaru', lama.pengelola_baru);
        atur('tDokumen', lama.no_dokumen);
        atur('tKet', lama.keterangan);
        // tampilkan kotak "baru" tanpa menghapus isiannya
        document.getElementById('blokJenisBaru').classList.toggle('hidden', lama.jenis_limbah_id !== 'baru');
        document.getElementById('blokPengelolaBaru').classList.toggle('hidden', lama.pengelola_id !== 'baru');
    })();
    @endif
        const teksOtomatis = @json($teksOtomatis);

    function isiCatatan(tambah) {
        const ta = document.getElementById('catatanDlh');
        const ada = ta.value.trim() !== '';
        if (!tambah && ada && !confirm('Isi catatan saat ini akan diganti. Lanjutkan?')) return;
        ta.value = (tambah && ada) ? ta.value.replace(/\s+$/, '') + "\n\n" + teksOtomatis : teksOtomatis;
        ta.focus();
        ta.setSelectionRange(ta.value.length, ta.value.length);
    }
</script>
@endsection