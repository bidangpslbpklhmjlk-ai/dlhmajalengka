<?php

namespace App\Services;

use App\Models\Lb3Laporan;
use Illuminate\Support\Collection;

/**
 * Hitung neraca limbah B3 satu laporan dan pemeriksaan otomatis:
 * stok minus, tanggal di luar periode, penyerahan tanpa tujuan/dokumen,
 * masa simpan terlampaui (FIFO), dan lampiran belum ada.
 */
class Lb3Analisis
{
    /** 1234.5 -> "1.234,5" */
    public static function kg($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    }

    /** Urutan kronologis: tanggal, masuk sebelum keluar, lalu urutan input */
    public static function urut(Collection $transaksi): Collection
    {
        return $transaksi->sortBy(fn ($t) => $t->tanggal->format('Ymd')
            . ($t->arah === 'masuk' ? '0' : '1')
            . str_pad((string) $t->id, 12, '0', STR_PAD_LEFT))->values();
    }

    /**
     * @return array{
     *   jenis: array<int, array{jenis: \App\Models\JenisLimbahB3, awal: float, masuk: float, keluar: float, sisa: float, tertua: ?\Illuminate\Support\Carbon}>,
     *   total: array{awal: float, masuk: float, keluar: float, sisa: float},
     *   peringatan: array<int, array{tingkat: string, pesan: string}>,
     *   tinggi: int,
     *   sisaSetelah: array<int, float>
     * }
     */
    public static function hitung(Lb3Laporan $laporan): array
    {
        $laporan->loadMissing(['transaksi.jenis', 'transaksi.pengelola', 'saldoAwal.jenis', 'lampiran']);

        $mulai = $laporan->periodeMulai();
        $selesai = $laporan->periodeSelesai();
        // Masa simpan diperiksa per akhir periode, atau hari ini kalau periode masih berjalan
        $acuan = today()->lt($selesai) ? today() : $selesai;

        $jenis = [];
        $peringatan = [];
        $sisaSetelah = [];
        $tambah = function (string $tingkat, string $pesan) use (&$peringatan) {
            $peringatan[] = ['tingkat' => $tingkat, 'pesan' => $pesan];
        };
        $siapkan = function ($j) use (&$jenis) {
            $jenis[$j->id] ??= [
                'jenis' => $j, 'awal' => 0.0, 'masuk' => 0.0, 'keluar' => 0.0, 'sisa' => 0.0,
                'lot' => [], 'minus' => false, 'tertua' => null,
            ];
        };

        foreach ($laporan->saldoAwal as $s) {
            $siapkan($s->jenis);
            $jenis[$s->jenis_limbah_id]['awal'] += $s->jumlah_kg;
            $jenis[$s->jenis_limbah_id]['sisa'] += $s->jumlah_kg;
            $jenis[$s->jenis_limbah_id]['lot'][] = ['tanggal' => $mulai->copy(), 'sisa' => $s->jumlah_kg, 'awal' => true];
        }

        foreach (self::urut($laporan->transaksi) as $t) {
            $siapkan($t->jenis);
            $d = &$jenis[$t->jenis_limbah_id];
            $kg = $t->jumlah_kg;
            $tgl = $t->tanggal->translatedFormat('d M Y');
            $nama = $t->jenis->nama;

            if ($t->tanggal->lt($mulai) || $t->tanggal->gt($selesai)) {
                $tambah('tinggi', "{$tgl}: tanggal di luar {$laporan->label} ({$nama}).");
            }

            if ($t->arah === 'masuk') {
                $d['masuk'] += $kg;
                $d['sisa'] += $kg;
                $d['lot'][] = ['tanggal' => $t->tanggal->copy(), 'sisa' => $kg, 'awal' => false];
            } else {
                $d['keluar'] += $kg;
                $d['sisa'] -= $kg;

                // Keluar mengambil limbah yang paling lama disimpan (FIFO)
                $ambil = $kg;
                foreach ($d['lot'] as &$lot) {
                    if ($ambil <= 0) {
                        break;
                    }
                    $pakai = min($lot['sisa'], $ambil);
                    $lot['sisa'] -= $pakai;
                    $ambil -= $pakai;
                }
                unset($lot);
                $d['lot'] = array_values(array_filter($d['lot'], fn ($l) => $l['sisa'] > 0.0005));

                if ($d['sisa'] < -0.0005 && !$d['minus']) {
                    $d['minus'] = true;
                    $tambah('tinggi', "{$tgl}: {$nama} keluar melebihi stok di TPS (sisa minus " . self::kg(-$d['sisa'])
                        . ' kg). Periksa saldo awal atau jumlah keluar.');
                }
                if (!$t->pengelola_id) {
                    $tambah('sedang', "{$tgl}: penyerahan {$nama} " . self::kg($kg) . ' kg tanpa tujuan/pengelola.');
                }
                if (!$t->no_dokumen) {
                    $tambah('sedang', "{$tgl}: penyerahan {$nama} " . self::kg($kg) . ' kg tanpa nomor manifest/dokumen.');
                }
            }

            $sisaSetelah[$t->id] = $d['sisa'];
            unset($d);
        }

        foreach ($jenis as &$d) {
            $lot = $d['lot'][0] ?? null;
            $d['tertua'] = $lot['tanggal'] ?? null;
            $masa = $d['jenis']->masa_simpan_hari;

            if ($masa && $lot) {
                $batas = $lot['tanggal']->copy()->addDays($masa);
                if ($batas->lte($acuan)) {
                    $asal = $lot['awal']
                        ? 'dari saldo awal, sudah ada sebelum ' . $lot['tanggal']->translatedFormat('d M Y')
                        : 'masuk ' . $lot['tanggal']->translatedFormat('d M Y');
                    $tambah('tinggi', "{$d['jenis']->nama}: limbah tertua di TPS ({$asal}) melewati masa simpan {$masa} hari sejak "
                        . $batas->translatedFormat('d M Y') . '. Sisa ' . self::kg($d['sisa']) . ' kg.');
                }
            }
            unset($d['lot'], $d['minus']);
        }
        unset($d);

        if (!$jenis) {
            $tambah('sedang', 'Belum ada transaksi maupun saldo awal.');
        }
        if ($laporan->lampiran->isEmpty()) {
            $tambah('sedang', 'Belum ada lampiran laporan asli dari industri.');
        }

        $total = ['awal' => 0.0, 'masuk' => 0.0, 'keluar' => 0.0, 'sisa' => 0.0];
        foreach ($jenis as $d) {
            foreach ($total as $k => $_) {
                $total[$k] += $d[$k];
            }
        }

        uasort($jenis, fn ($a, $b) => strcmp($a['jenis']->nama, $b['jenis']->nama));

        return [
            'jenis'       => $jenis,
            'total'       => $total,
            'peringatan'  => $peringatan,
            'tinggi'      => count(array_filter($peringatan, fn ($p) => $p['tingkat'] === 'tinggi')),
            'sisaSetelah' => $sisaSetelah,
        ];
    }
}