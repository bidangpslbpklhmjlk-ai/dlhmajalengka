<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Industri</title>
    <style>
        @page { margin: 22px 24px 34px 24px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7.5pt; color: #1e293b; }
        h1 { font-size: 12pt; margin: 0; text-align: center; }
        .sub { text-align: center; font-size: 8.5pt; margin-top: 2px; color: #475569; }
        .info { margin: 10px 0 6px; font-size: 7.5pt; color: #475569; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 0.6px solid #94a3b8; padding: 3px 4px; vertical-align: top; }
        th { background: #e2e8f0; font-weight: bold; text-align: center; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .c { text-align: center; }
        .kecil { font-size: 6.5pt; color: #64748b; }
        .tebal { font-weight: bold; }
        .footer { position: fixed; bottom: -20px; left: 0; right: 0; font-size: 6.5pt; color: #64748b; }
    </style>
</head>
<body>
    <h1>DATA PERUSAHAAN</h1>
    <div class="sub">Dinas Lingkungan Hidup Kabupaten Majalengka</div>

    <div class="info">
        {{ $keterangan !== '' ? 'Filter: ' . $keterangan . ' · ' : '' }}Jumlah: {{ $data->count() }} perusahaan
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 3%">No</th>
                <th style="width: 19%">Nama Perusahaan</th>
                <th style="width: 23%">Lokasi Kegiatan</th>
                <th style="width: 10%">Dokumen Lingkungan</th>
                <th style="width: 9%">Telepon</th>
                <th style="width: 15%">Penanggung Jawab 1</th>
                <th style="width: 15%">Penanggung Jawab 2</th>
                <th style="width: 6%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($data as $no => $i)
            <tr>
                <td class="c">{{ $no + 1 }}</td>
                <td>
                    <div class="tebal">{{ $i->nama }}</div>
                    @if($i->sektor || $i->jenisIndustri)
                        <div class="kecil">{{ collect([$i->sektor?->nama, $i->jenisIndustri?->nama])->filter()->implode(' · ') }}</div>
                    @endif
                </td>
                <td>
                    {{ $i->alamat ?: '-' }}
                    @if($i->desa || $i->kecamatan)
                        <div class="kecil">{{ collect([$i->desa, $i->kecamatan ? 'Kec. ' . $i->kecamatan : null])->filter()->implode(', ') }}</div>
                    @endif
                </td>
                <td class="c">
                    {{ $i->jenisDokumen?->nama ?? '-' }}
                    @if($i->kbli)
                        <div class="kecil">KBLI {{ $i->kbli }}</div>
                    @endif
                </td>
                <td>{{ $i->telepon ?: '-' }}</td>
                @foreach([1, 2] as $n)
                <td>
                    @if($i->{'pj'.$n.'_nama'})
                        {{ $i->{'pj'.$n.'_nama'} }}
                        <div class="kecil">{{ collect([$i->{'pj'.$n.'_hp'}, $i->{'pj'.$n.'_email'}])->filter()->implode(' · ') }}</div>
                    @else
                        -
                    @endif
                </td>
                @endforeach
                <td class="c">{{ $i->aktif ? 'Aktif' : 'Nonaktif' }}</td>
            </tr>
            @empty
            <tr><td colspan="8" class="c">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Dicetak {{ now()->translatedFormat('d F Y H:i') }}</div>

</body>
</html>