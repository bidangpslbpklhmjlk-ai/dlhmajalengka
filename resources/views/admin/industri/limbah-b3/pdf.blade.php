<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Logbook Limbah B3 {{ $laporan->industri->nama }} {{ $laporan->label }}</title>
<style>
    @page { margin: 28px 32px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
    h1 { font-size: 14px; margin: 0 0 2px; }
    h2 { font-size: 10px; margin: 14px 0 4px; }
    .muted { color: #64748b; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #94a3b8; padding: 3px 4px; vertical-align: top; }
    th { background: #e2e8f0; text-align: center; }
    .r { text-align: right; }
    .c { text-align: center; }
    .minus { color: #b91c1c; font-weight: bold; }
    .ttd td { border: none; width: 50%; padding-top: 6px; }
</style>
</head>
<body>
@php
    $kg = fn ($v) => \App\Services\Lb3Analisis::kg($v);
@endphp

<h1>LOGBOOK LIMBAH B3</h1>
<div><strong>{{ $laporan->industri->nama }}</strong></div>
<div class="muted">{{ $laporan->label }} ({{ $laporan->rentang }}) · Status: {{ $laporan->status === 'final' ? 'Final' : 'Draft' }}</div>
@if($laporan->industri->alamat)<div class="muted">{{ $laporan->industri->alamat }}</div>@endif

<h2>Neraca per jenis limbah (kg)</h2>
<table>
    <thead>
        <tr>
            <th>Jenis limbah</th>
            <th>Saldo awal</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Sisa di TPS</th>
            <th>Masa simpan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($analisis['jenis'] as $d)
        <tr>
            <td>{{ $d['jenis']->label }}</td>
            <td class="r">{{ $kg($d['awal']) }}</td>
            <td class="r">{{ $kg($d['masuk']) }}</td>
            <td class="r">{{ $kg($d['keluar']) }}</td>
            <td class="r {{ $d['sisa'] < -0.0005 ? 'minus' : '' }}">{{ $kg($d['sisa']) }}</td>
            <td class="c">{{ $d['jenis']->masa_simpan_hari ? $d['jenis']->masa_simpan_hari . ' hari' : '-' }}</td>
        </tr>
        @empty
        <tr><td colspan="6" class="c muted">Belum ada data.</td></tr>
        @endforelse
        @if(count($analisis['jenis']))
        <tr>
            <td><strong>Total</strong></td>
            <td class="r"><strong>{{ $kg($analisis['total']['awal']) }}</strong></td>
            <td class="r"><strong>{{ $kg($analisis['total']['masuk']) }}</strong></td>
            <td class="r"><strong>{{ $kg($analisis['total']['keluar']) }}</strong></td>
            <td class="r"><strong>{{ $kg($analisis['total']['sisa']) }}</strong></td>
            <td></td>
        </tr>
        @endif
    </tbody>
</table>

<h2>Rincian transaksi</h2>
<table>
    <thead>
        <tr>
            <th style="width:4%">No</th>
            <th style="width:9%">Tanggal</th>
            <th style="width:7%">Arah</th>
            <th>Jenis limbah</th>
            <th>Sumber</th>
            <th style="width:9%">Masuk (kg)</th>
            <th style="width:9%">Keluar (kg)</th>
            <th>Pengelola / tujuan</th>
            <th>No. dokumen</th>
            <th style="width:9%">Sisa jenis ini (kg)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transaksi as $t)
        @php($sisa = $analisis['sisaSetelah'][$t->id] ?? 0)
        <tr>
            <td class="c">{{ $loop->iteration }}</td>
            <td class="c">{{ $t->tanggal->format('d/m/Y') }}</td>
            <td class="c">{{ $t->arah === 'masuk' ? 'Masuk' : 'Keluar' }}</td>
            <td>{{ $t->jenis->label }}</td>
            <td>{{ $t->arah === 'masuk' ? $t->sumber : '' }}</td>
            <td class="r">{{ $t->arah === 'masuk' ? $kg($t->jumlah_kg) : '' }}</td>
            <td class="r">{{ $t->arah === 'keluar' ? $kg($t->jumlah_kg) : '' }}</td>
            <td>{{ $t->arah === 'keluar' ? ($t->pengelola?->nama ?? '-') : '' }}</td>
            <td>{{ $t->no_dokumen }}</td>
            <td class="r {{ $sisa < -0.0005 ? 'minus' : '' }}">{{ $kg($sisa) }}</td>
        </tr>
        @empty
        <tr><td colspan="10" class="c muted">Belum ada transaksi.</td></tr>
        @endforelse
    </tbody>
</table>

@if(count($analisis['peringatan']))
<h2>Hasil pemeriksaan otomatis</h2>
<table>
    @foreach($analisis['peringatan'] as $p)
    <tr>
        <td style="width:9%" class="c">{{ $p['tingkat'] === 'tinggi' ? 'Penting' : 'Catatan' }}</td>
        <td>{{ $p['pesan'] }}</td>
    </tr>
    @endforeach
</table>
@endif

@if($laporan->catatan)
<h2>Catatan pemeriksaan</h2>
<div>{!! nl2br(e($laporan->catatan)) !!}</div>
@endif

<table class="ttd" style="margin-top:22px">
    <tr>
        <td></td>
        <td class="c">Majalengka, {{ now()->translatedFormat('d F Y') }}<br>Petugas pemeriksa<br><br><br><br>(....................................)</td>
    </tr>
</table>

</body>
</html>
