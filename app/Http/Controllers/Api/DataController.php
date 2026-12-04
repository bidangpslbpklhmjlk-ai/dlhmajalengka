<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Armada;
use App\Models\Cover;
use App\Models\Gangguan;
use App\Models\Kendaraan;
use App\Models\LokasiAngkut;
use App\Models\Publik;
use App\Models\Rute;
use App\Models\Supir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DataController extends Controller
{
    /**
     * Satu payload untuk seluruh halaman: armada, lokasi, rute, gangguan, cover, dan data publik.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'armada' => Armada::query()->get()->values(),
            'supir' => Supir::query()->get()->values(),
            'kendaraan' => Kendaraan::query()->get()->values(),
            'lokasi' => LokasiAngkut::query()->get()->values(),
            'rute' => Rute::query()->get()->values(),
            'gangguan' => Gangguan::query()->get()->values(),
            'cover' => Cover::query()->get()->values(),
            'publik' => Publik::query()->where('key', 'ringkasan')->first()?->data ?? [],
        ]);
    }

    /**
     * Simpan seluruh state aplikasi. Dipakai frontend menggantikan localStorage.
     */
    public function update(Request $request): JsonResponse
    {
        // Koleksi yang kosong boleh tidak dikirim frontend; Perlakukan sebagai array kosong.
        $input = $request->all();
        foreach (['armada', 'supir', 'kendaraan', 'lokasi', 'rute', 'gangguan', 'cover'] as $kunci) {
            $input[$kunci] ??= [];
        }

        $validator = Validator::make($input, [
            'armada' => ['present', 'array'],
            'armada.*.id' => ['required', 'integer', 'min:1'],
            'armada.*.namaArmada' => ['required', 'string', 'max:150'],
            'armada.*.noPolisi' => ['required', 'string', 'max:30'],
            'armada.*.jenisTruk' => ['required', 'string', 'max:80'],
            'armada.*.namaSopir' => ['required', 'string', 'max:120'],
            'armada.*.kontakSopir' => ['nullable', 'string', 'max:40'],
            'armada.*.foto' => ['nullable', 'string'],

            'supir' => ['present', 'array'],
            'supir.*.id' => ['required', 'integer', 'min:1'],
            'supir.*.namaLengkap' => ['required', 'string', 'max:150'],
            'supir.*.umur' => ['required', 'integer', 'min:17', 'max:80'],
            'supir.*.alamat' => ['required', 'string', 'max:255'],
            'supir.*.noHp' => ['required', 'string', 'max:30'],
            'supir.*.email' => ['nullable', 'email', 'max:150'],
            'supir.*.foto' => ['nullable', 'string'],

            'kendaraan' => ['present', 'array'],
            'kendaraan.*.id' => ['required', 'integer', 'min:1'],
            'kendaraan.*.kodeKendaraan' => ['required', 'string', 'max:60'],
            'kendaraan.*.noPolisi' => ['required', 'string', 'max:30'],
            'kendaraan.*.jenisKendaraan' => ['required', Rule::in(['Dump Truck', 'Compactor Truck', 'Armroll Truck'])],
            'kendaraan.*.merkKendaraan' => ['required', 'string', 'max:120'],

            'lokasi' => ['present', 'array'],
            'lokasi.*.id' => ['required', 'string', 'max:60'],
            'lokasi.*.nama' => ['required', 'string', 'max:150'],
            'lokasi.*.kec' => ['required', 'string', Rule::in(array_keys(config('wilayah', [])))],
            'lokasi.*.desa' => ['nullable', 'string', 'max:100'],
            'lokasi.*.tipe' => ['required', Rule::in(['POOL', 'TPS', 'TPA'])],
            'lokasi.*.coords' => ['required', 'array', 'size:2'],
            'lokasi.*.coords.0' => ['required', 'numeric'],
            'lokasi.*.coords.1' => ['required', 'numeric'],
            'lokasi.*.alamat' => ['nullable', 'string', 'max:255'],

            'rute' => ['present', 'array'],
            'rute.*.id' => ['required', 'integer', 'min:1'],
            'rute.*.kodeRute' => ['required', 'string', 'max:60'],
            'rute.*.namaRute' => ['nullable', 'string', 'max:180'],
            'rute.*.armadaAssigned' => ['nullable', 'string', 'max:220'],
            'rute.*.jadwal' => ['nullable', 'array'],
            'rute.*.jadwal.*.mingguKe' => ['nullable', Rule::in(['1', '2', 'semua'])],
            'rute.*.jadwal.*.minggu' => ['nullable', Rule::in(['1', '2', 'semua'])], // kompatibilitas data lama
            'rute.*.jadwal.*.hari' => ['required_with:rute.*.jadwal', Rule::in([
                'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu',
            ])],
            'rute.*.estimasiJarak' => ['nullable', 'numeric', 'min:0'],
            'rute.*.estimasiMenit' => ['nullable', 'numeric', 'min:0'],
            'rute.*.ritasi' => ['nullable', 'integer', 'min:0'],
            'rute.*.warnaJalur' => ['nullable', 'string', 'max:10'],
            'rute.*.tpsIds' => ['nullable', 'array'],
            'rute.*.tpsIds.*' => ['nullable', 'string', 'max:60'],

            'gangguan' => ['present', 'array'],
            'gangguan.*.id' => ['required', 'integer', 'min:1'],
            'gangguan.*.armada' => ['required', 'string', 'max:220'],
            'gangguan.*.jenis' => ['required', Rule::in(['Kecelakaan', 'Rusak / Mogok', 'Perawatan', 'Tidak Aktif'])],
            'gangguan.*.kategoriPenyebab' => ['nullable', Rule::in(['Mogok', 'Ban bocor', 'Kecelakaan', 'Cuaca/Jalan', 'Sakit', 'Perawatan', 'Lainnya', ''])],
            'gangguan.*.tanggal' => ['nullable', 'string', 'max:10'],
            'gangguan.*.waktuMulai' => ['nullable', 'string', 'max:5'],
            'gangguan.*.waktuSelesai' => ['nullable', 'string', 'max:5'],
            'gangguan.*.lokasiKejadian' => ['nullable', 'string', 'max:255'],
            'gangguan.*.titikTerdampak' => ['nullable', 'array'],
            'gangguan.*.titikTerdampak.*' => ['nullable', 'string', 'max:60'],
            'gangguan.*.keterangan' => ['nullable', 'string', 'max:500'],
            'gangguan.*.fotoBukti' => ['nullable', 'string'],
            'gangguan.*.status' => ['required', Rule::in(['Berlangsung', 'Selesai'])],
            'gangguan.*.selesaiTanggal' => ['nullable', 'string', 'max:10'],
            'gangguan.*.statusPersetujuanCover' => ['nullable', Rule::in(['Pending', 'Disetujui', 'Ditolak', ''])],

            'cover' => ['present', 'array'],
            'cover.*.id' => ['required', 'integer', 'min:1'],
            'cover.*.gangguanId' => ['required', 'integer', 'min:1'],
            'cover.*.ruteId' => ['required', 'integer', 'min:1'],
            'cover.*.pengganti' => ['required', 'string', 'max:220'],
            'cover.*.catatan' => ['nullable', 'string', 'max:500'],
            'cover.*.tanggal' => ['nullable', 'string', 'max:10'],

        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $data['rute'] = array_map(function ($r) {
            $jadwal = [];
            foreach (($r['jadwal'] ?? []) as $j) {
                if (!is_array($j)) continue;
                $mingguKe = (string) ($j['mingguKe'] ?? $j['minggu'] ?? '');
                $hari = (string) ($j['hari'] ?? '');
                if ($mingguKe === '' || $hari === '') continue;
                $jadwal[] = ['mingguKe' => $mingguKe, 'hari' => $hari];
            }
            $r['jadwal'] = $jadwal;
            return $r;
        }, $data['rute'] ?? []);

        $wilayah = config('wilayah', []);
        $errLokasi = [];
        foreach ($data['lokasi'] as $i => $lok) {
            $kec = (string) ($lok['kec'] ?? '');
            $desa = trim((string) ($lok['desa'] ?? ''));
            $daftarDesa = $wilayah[$kec] ?? [];
            if ($desa !== '' && !in_array($desa, $daftarDesa, true)) {
                $errLokasi["lokasi.$i.desa"][] = "Desa/kelurahan \"$desa\" tidak termasuk dalam Kecamatan $kec.";
            }
        }
        if ($errLokasi !== []) {
            return response()->json([
                'message' => 'Data lokasi tidak valid.',
                'errors' => $errLokasi,
            ], 422);
        }

        // MongoDB standalone tidak mendukung multi-document transaction, jadi tiap koleksi
        // diganti satu per satu. Frontend mengirim payload lengkap sehingga tidak ada state setengah jadi di UI.
        Armada::query()->delete();
        if ($data['armada'] !== []) Armada::query()->insert($this->kolom('armada', $data['armada']));

        Supir::query()->delete();
        if ($data['supir'] !== []) Supir::query()->insert($this->kolom('supir', $data['supir']));

        Kendaraan::query()->delete();
        if ($data['kendaraan'] !== []) Kendaraan::query()->insert($this->kolom('kendaraan', $data['kendaraan']));

        LokasiAngkut::query()->delete();
        if ($data['lokasi'] !== []) LokasiAngkut::query()->insert($this->kolom('lokasi', $data['lokasi']));

        Rute::query()->delete();
        if ($data['rute'] !== []) Rute::query()->insert($this->kolom('rute', $data['rute']));

        Gangguan::query()->delete();
        if ($data['gangguan'] !== []) Gangguan::query()->insert($this->kolom('gangguan', $data['gangguan']));

        Cover::query()->delete();
        if ($data['cover'] !== []) Cover::query()->insert($this->kolom('cover', $data['cover']));

        return response()->json([
            'message' => 'Data berhasil disimpan.',
            'jumlah' => [
                'armada' => count($data['armada']),
                'supir' => count($data['supir']),
                'kendaraan' => count($data['kendaraan']),
                'lokasi' => count($data['lokasi']),
                'rute' => count($data['rute']),
                'gangguan' => count($data['gangguan']),
                'cover' => count($data['cover']),
            ],
        ]);
    }

    /**
     * Ambil hanya kolom yang diizinkan model, agar field tambahan dari browser tidak masuk database.
     */
    private function kolom(string $kunci, array $baris): array
    {
        $diizinkan = match ($kunci) {
            'armada' => ['id', 'namaArmada', 'noPolisi', 'jenisTruk', 'namaSopir', 'kontakSopir', 'foto'],
            'supir' => ['id', 'namaLengkap', 'umur', 'alamat', 'noHp', 'email', 'foto'],
            'kendaraan' => ['id', 'kodeKendaraan', 'noPolisi', 'jenisKendaraan', 'merkKendaraan'],
            'lokasi' => ['id', 'nama', 'kec', 'desa', 'tipe', 'coords', 'alamat'],
            'rute' => ['id', 'kodeRute', 'namaRute', 'armadaAssigned', 'jadwal', 'estimasiJarak', 'estimasiMenit', 'ritasi', 'warnaJalur', 'tpsIds'],
            'gangguan' => ['id', 'armada', 'jenis', 'kategoriPenyebab', 'tanggal', 'waktuMulai', 'waktuSelesai', 'lokasiKejadian', 'titikTerdampak', 'keterangan', 'fotoBukti', 'status', 'selesaiTanggal', 'statusPersetujuanCover'],
            'cover' => ['id', 'gangguanId', 'ruteId', 'pengganti', 'catatan', 'tanggal'],
        };

        return array_map(
            fn (array $item) => array_intersect_key($item, array_flip($diizinkan)),
            $baris
        );
    }
}
