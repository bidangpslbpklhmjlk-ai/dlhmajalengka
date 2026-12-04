<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Armada;
use App\Models\Cover;
use App\Models\Gangguan;
use App\Models\Kendaraan;
use App\Models\LokasiAngkut;
use App\Models\Rute;
use App\Models\Supir;
use Illuminate\Http\JsonResponse;

class PublikController extends Controller
{
    public function index(): JsonResponse
    {
        $lokasi = LokasiAngkut::query()->get(['id', 'nama', 'kec', 'desa', 'tipe', 'coords', 'koordinat'])->map(function ($item) {
            $koordinat = $item->coords ?? $item->koordinat;
            $lat = null;
            $lng = null;
            if (is_array($koordinat)) {
                $lat = isset($koordinat['lat']) ? (float) $koordinat['lat'] : (isset($koordinat[0]) ? (float) $koordinat[0] : null);
                $lng = isset($koordinat['lng']) ? (float) $koordinat['lng'] : (isset($koordinat[1]) ? (float) $koordinat[1] : null);
            }
            $validKoordinat = is_finite((float) $lat) && is_finite((float) $lng) && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;

            return [
                'id' => (string) ($item->id ?? ''),
                'nama' => trim((string) ($item->nama ?? '')),
                'kec' => trim((string) ($item->kec ?? '')),
                'desa' => trim((string) ($item->desa ?? '')),
                'tipe' => strtoupper(trim((string) ($item->tipe ?? ''))),
                'lat' => $validKoordinat ? $lat : null,
                'lng' => $validKoordinat ? $lng : null,
            ];
        });

        $lokasiById = $lokasi->keyBy('id');
        $armada = Armada::query()->get(['id', 'namaArmada', 'noPolisi', 'jenisTruk', 'namaSopir', 'kontakSopir']);
        $kendaraan = Kendaraan::query()->get(['id', 'noPolisi', 'jenisKendaraan', 'merkKendaraan']);
        $supir = Supir::query()->get(['id', 'namaLengkap', 'noHp']);
        $rute = Rute::query()->get(['id', 'kodeRute', 'namaRute', 'armadaAssigned', 'jadwal', 'tpsIds', 'estimasiJarak', 'estimasiMenit', 'ritasi']);
        $gangguanAktif = Gangguan::query()->where('status', 'Berlangsung')->get(['id', 'armada', 'jenis', 'status']);
        $covers = Cover::query()->get(['id', 'gangguanId', 'ruteId', 'pengganti', 'supirPengganti', 'supirKontak']);

        $coverByGangguanRute = [];
        foreach ($covers as $c) {
            $gid = (string) ($c->gangguanId ?? '');
            $rid = (string) ($c->ruteId ?? '');
            if ($gid !== '' && $rid !== '') $coverByGangguanRute[$gid . '|' . $rid] = $c;
        }
        $gangguanByNopol = [];
        foreach ($gangguanAktif as $g) {
            $label = trim((string) ($g->armada ?? ''));
            $nopol = '';
            if (preg_match('/^(.*)\s+-\s+([^-]+)$/', $label, $m)) $nopol = strtoupper(trim($m[2]));
            if ($nopol !== '') $gangguanByNopol[$nopol] = $g;
        }

        $isHeuleut = function ($lok) {
            $tipe = strtoupper(trim((string) ($lok['tipe'] ?? '')));
            if ($tipe !== 'TPA') return false;
            $identitas = strtolower(trim((string) ($lok['id'] ?? '') . ' ' . trim((string) ($lok['nama'] ?? ''))));
            return str_contains($identitas, 'heuleut');
        };

        $armadaByNopol = [];
        foreach ($armada as $a) {
            $nopol = strtoupper(trim((string) ($a->noPolisi ?? '')));
            if ($nopol !== '') $armadaByNopol[$nopol] = $a;
        }
        $kendaraanByNopol = [];
        foreach ($kendaraan as $k) {
            $nopol = strtoupper(trim((string) ($k->noPolisi ?? '')));
            if ($nopol !== '') $kendaraanByNopol[$nopol] = $k;
        }
        $supirByNama = [];
        foreach ($supir as $s) {
            $nama = strtolower(trim((string) ($s->namaLengkap ?? '')));
            if ($nama !== '') $supirByNama[$nama] = $s;
        }

        $parseArmada = function (string $label) use ($armadaByNopol, $kendaraanByNopol, $supirByNama) {
            $label = trim($label);
            $nama = $label;
            $nopol = '';
            if (preg_match('/^(.*)\s+-\s+([^-]+)$/', $label, $m)) {
                $nama = trim($m[1]);
                $nopol = trim($m[2]);
            }
            $nopolKey = strtoupper($nopol);
            $a = $armadaByNopol[$nopolKey] ?? null;
            $k = $kendaraanByNopol[$nopolKey] ?? null;
            $s = $supirByNama[strtolower($nama)] ?? null;

            $namaSupir = trim((string) ($s->namaLengkap ?? $a->namaSopir ?? $nama));
            $noHp = trim((string) ($s->noHp ?? $a->kontakSopir ?? ''));
            $jenisTruk = trim((string) ($k->jenisKendaraan ?? $a->jenisTruk ?? ''));
            return [
                'nama_supir' => $namaSupir !== '' ? $namaSupir : '-',
                'no_hp' => $noHp !== '' ? $noHp : '-',
                'jenis_truk' => $jenisTruk !== '' ? $jenisTruk : '-',
                'no_polisi' => $nopol !== '' ? $nopol : '-',
            ];
        };

        $kecamatanUnik = $lokasi->pluck('kec')->filter()->unique()->values();
        $desaUnik = $lokasi->pluck('desa')->filter()->unique()->values();

        $jadwalRute = $rute->map(function ($item) use ($lokasiById, $parseArmada, $gangguanByNopol, $coverByGangguanRute, $isHeuleut) {
            $tpsIds = is_array($item->tpsIds) ? $item->tpsIds : [];
            $titik = collect($tpsIds)
                ->map(fn ($id) => $lokasiById->get((string) $id))
                ->filter();

            $kecamatanRute = $titik->pluck('kec')->filter()->unique()->values();
            $desaRute = $titik->pluck('desa')->filter()->unique()->values();
            $namaTitik = $titik->pluck('nama')->filter()->unique()->values();

            $jadwal = collect(is_array($item->jadwal) ? $item->jadwal : [])
                ->map(fn ($j) => is_array($j) ? trim((string) ($j['hari'] ?? '')) : '')
                ->filter()
                ->unique()
                ->values();

            $cakupan = $desaRute->isNotEmpty() ? $desaRute->implode(', ') : ($namaTitik->implode(', '));

            $armadaLabel = trim((string) ($item->armadaAssigned ?? ''));
            $infoArmada = $parseArmada($armadaLabel);
            $estimasiMenit = is_numeric($item->estimasiMenit) ? (int) round((float) $item->estimasiMenit) : null;

            // Ritasi: hitung kunjungan ke TPA Heuleut, seperti admin.
            $ritasi = 0;
            foreach ($titik as $t) { if ($isHeuleut($t)) $ritasi++; }
            if ($ritasi === 0 && is_numeric($item->ritasi) && (int) $item->ritasi > 0) $ritasi = (int) $item->ritasi;

            // Status gangguan/cover, sinkron dengan logika admin.
            $nopolKey = strtoupper(trim((string) ($infoArmada['no_polisi'] ?? '')));
            $gangguan = ($nopolKey !== '' && isset($gangguanByNopol[$nopolKey])) ? $gangguanByNopol[$nopolKey] : null;
            $cover = null;
            $statusOperasional = 'aktif';
            $infoPengganti = null;
            $armadaTampil = $infoArmada;
            $armadaLabelTampil = $armadaLabel;
            $jumlahTruk = $armadaLabel !== '' && $armadaLabel !== '-' ? 1 : 0;

            if ($gangguan) {
                $gid = (string) ($gangguan->id ?? '');
                $rid = (string) ($item->id ?? '');
                $cover = $coverByGangguanRute[$gid . '|' . $rid] ?? null;
                if ($cover) {
                    $statusOperasional = 'dicover';
                    $penggantiLabel = trim((string) ($cover->pengganti ?? ''));
                    $infoPengganti = $parseArmada($penggantiLabel);
                    // Tampilkan armada pengganti yang beroperasi, tapi simpan info asli.
                    $armadaTampil = $infoPengganti;
                    $armadaLabelTampil = $penggantiLabel;
                    $jumlahTruk = $penggantiLabel !== '' && $penggantiLabel !== '-' ? 1 : 0;
                } else {
                    $statusOperasional = 'nonaktif';
                    $jumlahTruk = 0;
                }
            }

            $titikPeta = $titik->values()->map(function ($l, $idx) {
                return [
                    'urutan' => $idx + 1,
                    'id' => $l['id'],
                    'nama' => $l['nama'],
                    'kec' => $l['kec'],
                    'desa' => $l['desa'],
                    'tipe' => $l['tipe'],
                    'lat' => $l['lat'],
                    'lng' => $l['lng'],
                ];
            })->all();

            return [
                'id' => (string) ($item->id ?? ''),
                'kode_rute' => (string) ($item->kodeRute ?: ('RT-' . $item->id)),
                'nama_rute' => (string) ($item->namaRute ?: 'Rute ' . $item->id),
                'kecamatan' => $kecamatanRute->implode(', '),
                'cakupan_ringkas' => $cakupan,
                'hari_operasi' => $jadwal->all(),
                'rentang_waktu' => $estimasiMenit ? ('Estimasi ' . $estimasiMenit . ' menit / ritasi') : '-',
                'ritasi' => $ritasi . ' Ritasi / Hari',
                'ritasi_angka' => $ritasi,
                'jumlah_truk' => $jumlahTruk,
                'status_operasional' => $statusOperasional,
                'status_gangguan' => $gangguan ? (string) ($gangguan->jenis ?? 'Gangguan') : '',
                'armada_label' => $armadaLabelTampil,
                'armada_asli' => $armadaLabel,
                'nama_supir' => $armadaTampil['nama_supir'],
                'no_hp' => $armadaTampil['no_hp'],
                'jenis_truk' => $armadaTampil['jenis_truk'],
                'no_polisi' => $armadaTampil['no_polisi'],
                'pengganti_label' => $infoPengganti ? $armadaLabelTampil : '',
                'titik' => $titikPeta,
            ];
        })->values();

        $cakupanPerKecamatan = $lokasi
            ->filter(fn ($l) => $l['kec'] !== '')
            ->groupBy('kec')
            ->map(function ($items, $kec) use ($rute, $lokasiById) {
                $desa = $items->pluck('desa')->filter()->unique()->values();

                $jumlahTruk = $rute->filter(function ($item) use ($lokasiById, $kec) {
                    $tpsIds = is_array($item->tpsIds) ? $item->tpsIds : [];
                    return collect($tpsIds)->contains(function ($id) use ($lokasiById, $kec) {
                        $lok = $lokasiById->get((string) $id);
                        return $lok && $lok['kec'] === $kec;
                    });
                })->pluck('armadaAssigned')->filter(fn ($v) => trim((string) $v) !== '' && trim((string) $v) !== '-')->unique()->count();

                return [
                    'kecamatan' => $kec,
                    'jumlah_truk' => $jumlahTruk,
                    'jumlah_desa' => $desa->count(),
                    'desa_tercover' => $desa->values()->all(),
                    'status_layanan' => $rute->contains(function ($item) use ($lokasiById, $kec) {
                        $tpsIds = is_array($item->tpsIds) ? $item->tpsIds : [];
                        return collect($tpsIds)->contains(fn ($id) => ($lokasiById->get((string) $id)['kec'] ?? '') === $kec);
                    }) ? 'Aktif Rutin' : 'Terdaftar',
                ];
            })
            ->values();

        return response()->json([
            'total_truk' => $armada->count(),
            'total_titik_lokasi' => $lokasi->count(),
            'total_kecamatan' => $kecamatanUnik->count(),
            'total_desa' => $desaUnik->count(),
            'total_rute' => $rute->count(),
            'jadwal_rute' => $jadwalRute,
            'cakupan_per_kecamatan' => $cakupanPerKecamatan,
        ]);
    }
}