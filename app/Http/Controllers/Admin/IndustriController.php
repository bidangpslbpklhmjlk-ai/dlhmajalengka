<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Industri;
use App\Models\JenisDokumen;
use App\Models\JenisIndustri;
use App\Models\SektorIndustri;
use App\Models\NeracaSampahLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IndustriController extends Controller
{
    /** Judul kolom mengikuti file "Data Perusahaan" */
    private const HEADER = [
        'NO', 'NAMA PERUSAHAAN', 'LOKASI KEGIATAN', 'SEKTOR INDUSTRI', 'JENIS INDUSTRI',
        'JENIS DOKUMEN LINGKUNGAN', 'KODE KBLI', 'TELPON',
        'PENANGGUNG JAWAB 1', 'NO HP', 'EMAIL',
        'PENANGGUNG JAWAB 2', 'NO HP', 'EMAIL',
    ];

    /** Panjang maksimum tiap kolom (sesuai migration) */
    private const MAKS = [
        'nama' => 200, 'alamat' => 255, 'sektor' => 100, 'jenis_industri' => 100,
        'jenis_dokumen' => 50, 'kbli' => 150, 'telepon' => 20,
        'pj1_nama' => 150, 'pj1_hp' => 30, 'pj1_email' => 150,
        'pj2_nama' => 150, 'pj2_hp' => 30, 'pj2_email' => 150,
    ];

    public function index(Request $request)
    {
        $filter = $this->filter($request);
        $q = $filter['q'];

        $industris = $this->queryIndustri($filter)
            ->paginate(25)
            ->withQueryString();

        // Armada yang sudah terpasang ke industri (semua industri, bukan hanya halaman ini)
        $armadaMap = [];     // industri_id => [armada_id, ...]
        $armadaText = [];    // industri_id => [label, ...]
        $armadaTerpakai = []; // armada_id => industri_id
        $terpasang = DB::table('industri_armada as ia')
            ->join('armadas as a', 'a.id', '=', 'ia.armada_id')
            ->orderBy('a.nama')
            ->get(['ia.industri_id', 'a.id', 'a.nama', 'a.nomor_polisi', 'a.jenis_kendaraan']);

        foreach ($terpasang as $a) {
            $armadaMap[$a->industri_id][] = $a->id;
            $armadaText[$a->industri_id][] = $this->labelArmada($a);
            $armadaTerpakai[$a->id] = $a->industri_id;
        }

        return view('admin.industri.index', [
            'industris'      => $industris,
            'q'              => $q,
            'filter'         => $filter,
            'master'         => $this->dataMaster(),
            'kecamatanList'  => $this->kecamatanTerisi(),
            'wilayah'        => $this->wilayah(),
            'armadaList'     => $this->armadaTersedia()
                ->map(fn ($a) => ['id' => $a->id, 'label' => $this->labelArmada($a)])
                ->values(),
            'armadaMap'      => $armadaMap,
            'armadaText'     => $armadaText,
            'armadaTerpakai' => $armadaTerpakai,
        ]);
    }

    // ==========================================
    // FILTER
    // ==========================================

    /** Nilai filter dari query string. Nilai "-" berarti "belum diisi"; selain itu id master. */
    private function filter(Request $request): array
    {
        $ambil = fn ($k) => trim((string) $request->query($k, ''));
        $idAtauKosong = fn ($k) => ($v = $ambil($k)) === '-' || ctype_digit($v) ? $v : '';

        return [
            'q'         => $ambil('q'),
            'sektor'    => $idAtauKosong('sektor'),
            'jenis'     => $idAtauKosong('jenis'),
            'dokumen'   => $idAtauKosong('dokumen'),
            'kecamatan' => $ambil('kecamatan'),
            'status'    => in_array($ambil('status'), ['aktif', 'nonaktif'], true) ? $ambil('status') : '',
        ];
    }

    /** Query industri sesuai filter, dipakai oleh halaman dan ekspor */
    private function queryIndustri(array $f)
    {
        $idAtauKosong = function ($query, string $kolom, string $nilai) {
            return $nilai === '-' ? $query->whereNull($kolom) : $query->where($kolom, (int) $nilai);
        };

        return Industri::query()
            ->with(['sektor', 'jenisIndustri', 'jenisDokumen'])
            ->when($f['q'] !== '', fn ($query) => $query->where(function ($w) use ($f) {
                $q = $f['q'];
                $w->where('nama', 'like', "%{$q}%")
                  ->orWhere('alamat', 'like', "%{$q}%")
                  ->orWhere('kecamatan', 'like', "%{$q}%")
                  ->orWhere('kbli', 'like', "%{$q}%")
                  ->orWhere('pj1_nama', 'like', "%{$q}%")
                  ->orWhere('pj2_nama', 'like', "%{$q}%")
                  ->orWhereHas('jenisIndustri', fn ($j) => $j->where('nama', 'like', "%{$q}%"));
            }))
            ->when($f['sektor'] !== '', fn ($query) => $idAtauKosong($query, 'sektor_industri_id', $f['sektor']))
            ->when($f['jenis'] !== '', fn ($query) => $idAtauKosong($query, 'jenis_industri_id', $f['jenis']))
            ->when($f['dokumen'] !== '', fn ($query) => $idAtauKosong($query, 'jenis_dokumen_id', $f['dokumen']))
            ->when($f['kecamatan'] !== '', fn ($query) => $f['kecamatan'] === '-'
                ? $query->where(fn ($w) => $w->whereNull('kecamatan')->orWhere('kecamatan', ''))
                : $query->where('kecamatan', $f['kecamatan']))
            ->when($f['status'] === 'aktif', fn ($query) => $query->where('aktif', 1))
            ->when($f['status'] === 'nonaktif', fn ($query) => $query->where('aktif', 0))
            ->orderByDesc('aktif')
            ->orderBy('nama');
    }

    /**
     * Data master untuk dropdown form & filter:
     * sektor [{id, nama}], jenis {sektor_id: [{id, nama}]}, dokumen [{id, nama}]
     */
    private function dataMaster(): array
    {
        return [
            'sektor'  => SektorIndustri::orderBy('nama')->get(['id', 'nama']),
            'jenis'   => JenisIndustri::orderBy('nama')->get(['id', 'sektor_industri_id', 'nama'])
                ->groupBy('sektor_industri_id')
                ->map(fn ($g) => $g->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama])->values()),
            'dokumen' => JenisDokumen::orderBy('nama')->get(['id', 'nama']),
        ];
    }

    private function kecamatanTerisi(): array
    {
        return Industri::query()
            ->whereNotNull('kecamatan')->where('kecamatan', '!=', '')
            ->distinct()->orderBy('kecamatan')->pluck('kecamatan')->all();
    }

    /** Ringkasan filter untuk judul ekspor, mis. "Sektor: Manufaktur · Status: Aktif" */
    private function keteranganFilter(array $f): string
    {
        $nama = fn (string $model, string $v) => $v === '-' ? 'Belum diisi' : ($model::whereKey((int) $v)->value('nama') ?? $v);

        $bagian = [];
        if ($f['q'] !== '')         $bagian[] = 'Pencarian: ' . $f['q'];
        if ($f['sektor'] !== '')    $bagian[] = 'Sektor: ' . $nama(SektorIndustri::class, $f['sektor']);
        if ($f['jenis'] !== '')     $bagian[] = 'Jenis: ' . $nama(JenisIndustri::class, $f['jenis']);
        if ($f['dokumen'] !== '')   $bagian[] = 'Dokumen: ' . $nama(JenisDokumen::class, $f['dokumen']);
        if ($f['kecamatan'] !== '') $bagian[] = 'Kecamatan: ' . ($f['kecamatan'] === '-' ? 'Belum diisi' : $f['kecamatan']);
        if ($f['status'] !== '')    $bagian[] = 'Status: ' . ucfirst($f['status']);

        return implode(' · ', $bagian);
    }

    // ==========================================
    // MASTER SEKTOR / JENIS / DOKUMEN
    // ==========================================

    /** Id sektor; dibuat kalau belum ada (collation *_ci: "manufaktur" = "Manufaktur") */
    private function idSektor($nama): ?int
    {
        $nama = $this->bersih($nama);

        return $nama ? SektorIndustri::firstOrCreate(['nama' => mb_substr($nama, 0, 100)])->id : null;
    }

    /** Id jenis industri di dalam sektor tertentu; dibuat kalau belum ada */
    private function idJenis(?int $sektorId, $nama): ?int
    {
        $nama = $this->bersih($nama);

        return ($sektorId && $nama)
            ? JenisIndustri::firstOrCreate(['sektor_industri_id' => $sektorId, 'nama' => mb_substr($nama, 0, 100)])->id
            : null;
    }

    private function idDokumen($nama): ?int
    {
        $nama = $this->bersih($nama);

        return $nama ? JenisDokumen::firstOrCreate(['nama' => mb_substr($nama, 0, 50)])->id : null;
    }

    /**
     * Ubah isian form (id terpilih atau "baru" + nama baru) menjadi id master.
     * Pilihan "baru" langsung disimpan ke master.
     */
    private function pilihMaster(array $data): array
    {
        $sektor = $data['sektor_industri_id'] ?? null;
        $sektorId = $sektor === 'baru' ? $this->idSektor($data['sektor_baru'] ?? null) : ($sektor ? (int) $sektor : null);

        $jenis = $data['jenis_industri_id'] ?? null;
        if ($jenis === 'baru') {
            $jenisId = $this->idJenis($sektorId, $data['jenis_baru'] ?? null);
        } elseif ($jenis) {
            $jenisId = (int) $jenis;
            if ((int) JenisIndustri::whereKey($jenisId)->value('sektor_industri_id') !== $sektorId) {
                throw ValidationException::withMessages([
                    'jenis_industri_id' => 'Jenis industri tidak termasuk sektor yang dipilih.',
                ]);
            }
        } else {
            $jenisId = null;
        }

        $dokumen = $data['jenis_dokumen_id'] ?? null;
        $dokumenId = $dokumen === 'baru' ? $this->idDokumen($data['dokumen_baru'] ?? null) : ($dokumen ? (int) $dokumen : null);

        unset($data['sektor_baru'], $data['jenis_baru'], $data['dokumen_baru']);

        return array_merge($data, [
            'sektor_industri_id' => $sektorId,
            'jenis_industri_id'  => $jenisId,
            'jenis_dokumen_id'   => $dokumenId,
        ]);
    }

    // ==========================================
    // EKSPOR
    // ==========================================

    /** Ekspor Excel, format sama dengan template sehingga bisa diimpor ulang */
    public function exportExcel(Request $request)
    {
        $filter = $this->filter($request);
        $data = $this->queryIndustri($filter)->get();

        $ss = $this->bukuKerja($data, $this->keteranganFilter($filter));

        return $this->unduhExcel($ss, 'Data Industri ' . now()->format('Y-m-d') . '.xlsx');
    }

    public function exportPdf(Request $request)
    {
        $filter = $this->filter($request);
        $data = $this->queryIndustri($filter)->get();

        return Pdf::loadView('admin.industri.pdf', [
                'data'       => $data,
                'keterangan' => $this->keteranganFilter($filter),
            ])
            ->setPaper('a4', 'landscape')
            ->download('Data Industri ' . now()->format('Y-m-d') . '.pdf');
    }

    /**
     * Daftar wilayah dari master (php artisan wilayah:import): ['Kecamatan A' => ['Desa 1', ...], ...]
     * Kalau master belum diisi, memakai data Lokasi Angkut sebagai cadangan.
     */
    private function wilayah(): array
    {
        if (!Schema::hasTable('wilayah_kecamatan') || !DB::table('wilayah_kecamatan')->exists()) {
            return $this->wilayahDariLokasi();
        }

        $desa = DB::table('wilayah_desa')->orderBy('nama')->get(['kode_kecamatan', 'nama'])->groupBy('kode_kecamatan');
        $out = [];

        foreach (DB::table('wilayah_kecamatan')->orderBy('nama')->get(['kode', 'nama']) as $k) {
            $out[$k->nama] = isset($desa[$k->kode]) ? $desa[$k->kode]->pluck('nama')->all() : [];
        }

        return $out;
    }

    /** Cadangan: wilayah dari data Lokasi Angkut */
    private function wilayahDariLokasi(): array
    {
        $out = [];

        $rows = DB::table('lokasi_angkuts')
            ->whereNotNull('kecamatan')
            ->where('kecamatan', '!=', '')
            ->select('kecamatan', 'desa')
            ->distinct()
            ->orderBy('kecamatan')
            ->orderBy('desa')
            ->get();

        foreach ($rows as $r) {
            $out[$r->kecamatan] ??= [];
            if ($r->desa !== null && $r->desa !== '') {
                $out[$r->kecamatan][] = $r->desa;
            }
        }

        return $out;
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $armadaIds = $this->validatedArmada($request, null);

        DB::transaction(function () use ($data, $armadaIds) {
            $industri = Industri::create($data);
            $this->syncArmada($industri->id, $armadaIds);
        });

        return redirect()->route('admin.industri.index')->with('success', 'Industri ditambahkan');
    }

    public function update(Request $request, Industri $industri)
    {
        $data = $this->validated($request);
        $armadaIds = $this->validatedArmada($request, $industri->id);

        DB::transaction(function () use ($industri, $data, $armadaIds) {
            $industri->update($data);
            $this->syncArmada($industri->id, $armadaIds);
        });

        return redirect()->route('admin.industri.index')->with('success', 'Industri diperbarui');
    }

public function destroy(Industri $industri)
{
    // Industri yang sudah punya laporan (Non B3 atau B3) tidak boleh dihapus, cukup dinonaktifkan
    $punyaLaporan = NeracaSampahLaporan::where('industri_id', $industri->id)->exists()
        || \App\Models\Lb3Laporan::where('industri_id', $industri->id)->exists();

    if ($punyaLaporan) {
        return redirect()->route('admin.industri.index')
            ->with('error', 'Industri sudah punya laporan dan tidak bisa dihapus. Nonaktifkan lewat tombol Ubah.');
    }

    $industri->delete();

    return redirect()->route('admin.industri.index')->with('success', 'Industri dihapus');
}

    // ==========================================
    // IMPORT & TEMPLATE
    // ==========================================

    /** Template kosong, format sama dengan file "Data Perusahaan" */
    public function template()
    {
        return $this->unduhExcel($this->bukuKerja(null), 'Template Data Perusahaan.xlsx');
    }

    /**
     * Susun workbook format "Data Perusahaan".
     * $data null  -> template kosong 200 baris (nomor otomatis + dropdown).
     * $data diisi -> ekspor, ditambah kolom Kecamatan, Desa/Kel., dan Status di kanan
     *               (kolom tambahan ini diabaikan saat diimpor ulang).
     */
    private function bukuKerja($data, string $keterangan = ''): Spreadsheet
    {
        $ekspor = $data !== null;
        $header = $ekspor ? array_merge(self::HEADER, ['KECAMATAN', 'DESA/KELURAHAN', 'STATUS']) : self::HEADER;
        $kolomAkhir = Coordinate::stringFromColumnIndex(count($header));
        $jumlah = $ekspor ? max(count($data), 1) : 200;
        $akhir = 3 + $jumlah;

        $ss = new Spreadsheet();
        $ss->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
        $ws = $ss->getActiveSheet()->setTitle('Data Perusahaan');

        // Judul
        $ws->setCellValue('A1', 'DATA PERUSAHAAN' . ($keterangan !== '' ? ' (' . $keterangan . ')' : ''));
        $ws->mergeCells("A1:{$kolomAkhir}2");
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(15);

        // Judul kolom
        $ws->fromArray($header, null, 'A3');
        $ws->getStyle("A3:{$kolomAkhir}3")->getFont()->setBold(true);
        $ws->getStyle("A3:{$kolomAkhir}3")->getAlignment()->setWrapText(true);
        $ws->getRowDimension(3)->setRowHeight(30);
        $ws->getStyle("A1:{$kolomAkhir}3")->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        $ws->getStyle("A1:{$kolomAkhir}{$akhir}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getStyle("A4:{$kolomAkhir}{$akhir}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $ws->getStyle("A4:A{$akhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // KBLI, telepon, HP sebagai teks supaya angka 0 di depan tidak hilang
        foreach (['G', 'H', 'J', 'M'] as $c) {
            $ws->getStyle("{$c}4:{$c}{$akhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        if ($ekspor) {
            $r = 4;
            foreach ($data as $no => $i) {
                $baris = [
                    $i->nama, $i->alamat, $i->sektor?->nama, $i->jenisIndustri?->nama, $i->jenisDokumen?->nama, $i->kbli, $i->telepon,
                    $i->pj1_nama, $i->pj1_hp, $i->pj1_email, $i->pj2_nama, $i->pj2_hp, $i->pj2_email,
                    $i->kecamatan, $i->desa, $i->aktif ? 'Aktif' : 'Nonaktif',
                ];
                $ws->setCellValue("A{$r}", $no + 1);
                foreach ($baris as $k => $v) {
                    if ($v !== null && $v !== '') {
                        // Selalu teks, supaya nomor telepon/KBLI tidak berubah jadi angka
                        $ws->setCellValueExplicit(Coordinate::stringFromColumnIndex($k + 2) . $r, (string) $v, DataType::TYPE_STRING);
                    }
                }
                $r++;
            }
        } else {
            // Nomor urut otomatis (muncul kalau nama diisi)
            for ($r = 4; $r <= $akhir; $r++) {
                $ws->setCellValue("A{$r}", "=IF(B{$r}=\"\",\"\",ROW()-3)");
            }

            // Pilihan dropdown, tetap boleh diketik bebas
            $pilihan = [
                'D' => SektorIndustri::orderBy('nama')->pluck('nama')->all(),
                'F' => JenisDokumen::orderBy('nama')->pluck('nama')->all(),
            ];
            foreach ($pilihan as $c => $daftar) {
                // Batas Excel untuk daftar dropdown: 255 karakter (tanpa koma di dalam nama)
                $daftar = array_values(array_filter($daftar, fn ($n) => !str_contains($n, ',')));
                while ($daftar && mb_strlen(implode(',', $daftar)) > 253) {
                    array_pop($daftar);
                }
                if (!$daftar) {
                    continue;
                }
                $dv = (new DataValidation())
                    ->setType(DataValidation::TYPE_LIST)
                    ->setAllowBlank(true)
                    ->setShowDropDown(true)
                    ->setShowErrorMessage(false)
                    ->setFormula1('"' . implode(',', $daftar) . '"');
                for ($r = 4; $r <= $akhir; $r++) {
                    $ws->getCell("{$c}{$r}")->setDataValidation(clone $dv);
                }
            }
        }

        // Lebar kolom mengikuti file asli
        $lebar = ['A' => 5, 'B' => 35, 'C' => 50, 'D' => 35, 'E' => 28, 'F' => 18, 'G' => 18,
                  'H' => 16, 'I' => 30, 'J' => 16, 'K' => 30, 'L' => 30, 'M' => 16, 'N' => 30,
                  'O' => 20, 'P' => 22, 'Q' => 12];
        foreach ($lebar as $c => $w) {
            if (Coordinate::columnIndexFromString($c) <= count($header)) {
                $ws->getColumnDimension($c)->setWidth($w);
            }
        }

        $ws->freezePane('A4');
        $ws->setSelectedCell('B4');

        return $ss;
    }

    private function unduhExcel(Spreadsheet $ss, string $namaFile)
    {
        return response()->streamDownload(
            fn () => (new Xlsx($ss))->save('php://output'),
            $namaFile,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /**
     * Import file "Data Perusahaan". Baris judul kolom dicari otomatis.
     * Nama yang sudah ada (tanpa beda huruf besar/kecil & tanda baca) diperbarui, sisanya dibuat baru.
     * Kecamatan/desa ditebak dari Lokasi Kegiatan memakai master wilayah.
     */
    public function import(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:5120',
        ], [
            'excel_file.required' => 'Pilih file Excel terlebih dahulu.',
            'excel_file.mimes'    => 'File harus berformat .xlsx atau .xls.',
            'excel_file.max'      => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $rows = IOFactory::load($request->file('excel_file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->with('error', 'File tidak bisa dibaca: ' . $e->getMessage());
        }

        [$headerIdx, $col] = $this->petaKolom($rows);
        if ($headerIdx === null) {
            return back()->with('error', 'Kolom "NAMA PERUSAHAAN" tidak ditemukan. Gunakan format Data Perusahaan atau unduh template.');
        }

        $wilayah = $this->wilayah();
        $ada = Industri::all()->keyBy(fn ($i) => $this->kunciNama($i->nama));
        $baru = 0;
        $ubah = 0;

        DB::transaction(function () use ($rows, $headerIdx, $col, $wilayah, $ada, &$baru, &$ubah) {
            foreach (array_slice($rows, $headerIdx + 1) as $row) {
                $data = [];
                foreach ($col as $field => $c) {
                    $data[$field] = $this->potong($field, $this->bersih($row[$c] ?? null));
                }
                if (empty($data['nama'])) {
                    continue;
                }

                foreach (['pj1_email', 'pj2_email'] as $f) {
                    if (!empty($data[$f])) {
                        $data[$f] = mb_strtolower($data[$f]);
                        if (!filter_var($data[$f], FILTER_VALIDATE_EMAIL)) {
                            $data[$f] = null;
                        }
                    }
                }

                [$data['kecamatan'], $data['desa']] = $this->tebakWilayah($data['alamat'] ?? null, $wilayah);

                // Teks sektor/jenis/dokumen dicocokkan ke master (dibuat kalau belum ada)
                $sektorId = $this->idSektor($data['sektor'] ?? null);
                $data['sektor_industri_id'] = $sektorId;
                $data['jenis_industri_id'] = $this->idJenis($sektorId, $data['jenis_industri'] ?? null);
                $data['jenis_dokumen_id'] = $this->idDokumen($data['jenis_dokumen'] ?? null);
                unset($data['sektor'], $data['jenis_industri'], $data['jenis_dokumen']);

                $kunci = $this->kunciNama($data['nama']);
                $industri = $ada->get($kunci);

                if ($industri) {
                    // Hanya isi yang ada di file; sel kosong tidak menghapus data lama
                    $isi = array_filter($data, fn ($v) => $v !== null && $v !== '');
                    unset($isi['nama']);
                    // Kecamatan/desa yang sudah diisi manual tidak ditimpa hasil tebakan
                    if ($industri->kecamatan) {
                        unset($isi['kecamatan'], $isi['desa']);
                    }

                    $industri->fill($isi);
                    if ($industri->isDirty()) {
                        $industri->save();
                        $ubah++;
                    }
                } else {
                    $ada->put($kunci, Industri::create($data + ['aktif' => true]));
                    $baru++;
                }
            }
        });

        return redirect()->route('admin.industri.index')
            ->with('success', "Import selesai: {$baru} industri baru, {$ubah} diperbarui.");
    }

    /** Cari baris judul kolom dan petakan ke field tabel industri */
    private function petaKolom(array $rows): array
    {
        foreach (array_slice($rows, 0, 15, true) as $i => $row) {
            $judul = array_map(fn ($v) => mb_strtoupper((string) $this->bersih($v)), $row);
            if (!in_array('NAMA PERUSAHAAN', $judul, true)) {
                continue;
            }

            $col = [];
            $pj = null; // NO HP & EMAIL mengikuti penanggung jawab di kirinya

            foreach ($judul as $c => $j) {
                if (preg_match('/^PENANGGUNG JAWAB ([12])$/', $j, $m)) {
                    $pj = 'pj' . $m[1];
                    $col[$pj . '_nama'] = $c;
                    continue;
                }

                $field = match (true) {
                    $j === 'NAMA PERUSAHAAN'                         => 'nama',
                    str_starts_with($j, 'LOKASI'), $j === 'ALAMAT'   => 'alamat',
                    str_starts_with($j, 'SEKTOR')                    => 'sektor',
                    str_starts_with($j, 'JENIS DOKUMEN')             => 'jenis_dokumen',
                    str_starts_with($j, 'JENIS IN')                  => 'jenis_industri', // juga "JENIS INSDUSTRI"
                    str_contains($j, 'KBLI')                         => 'kbli',
                    in_array($j, ['TELPON', 'TELEPON', 'TELP', 'NO TELP'], true) => 'telepon',
                    $pj !== null && $j === 'NO HP'                   => $pj . '_hp',
                    $pj !== null && $j === 'EMAIL'                   => $pj . '_email',
                    default                                          => null,
                };

                if ($field && !isset($col[$field])) {
                    $col[$field] = $c;
                }
            }

            return [$i, $col];
        }

        return [null, []];
    }

    /** Rapikan isi sel: angka jadi teks utuh, spasi ganda/baris baru dirapatkan, "-" dianggap kosong */
    private function bersih($v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) && floor($v) == $v) {
            $v = sprintf('%.0f', $v);
        }

        $v = trim(preg_replace('/\s+/u', ' ', ltrim((string) $v, "'")));

        return ($v === '' || $v === '-') ? null : $v;
    }

    private function potong(string $field, ?string $v): ?string
    {
        return $v === null ? null : mb_substr($v, 0, self::MAKS[$field] ?? 255);
    }

    /** "PT. Cahaya Surya" dan "PT Cahaya  Surya" dianggap sama */
    private function kunciNama(string $nama): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($nama));
    }

    /** Pola regex nama wilayah yang toleran spasi: "Sumberjaya" cocok dengan "Sumber Jaya" */
    private function polaInti(string $nama): string
    {
        $huruf = mb_str_split($this->kunciNama($nama));

        return implode(' ?', array_map(fn ($h) => preg_quote($h, '/'), $huruf));
    }

    /**
     * Tebak [kecamatan, desa] dari teks alamat bebas.
     * Prioritas: nama yang diawali "Kec"/"Desa"/"Kel", lalu nama terpanjang.
     */
    private function tebakWilayah(?string $alamat, array $wilayah): array
    {
        if (!$alamat || !$wilayah) {
            return [null, null];
        }

        $teks = ' ' . trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($alamat))) . ' ';
        $teks = preg_replace('/\b(kab|kabupaten)\s+majalengka\b/', ' ', $teks);

        $cocok = function (string $nama, string $awalan = '') use ($teks) {
            $inti = $this->polaInti($nama);
            if ($inti === '') {
                return false;
            }
            $depan = $awalan !== '' ? '(?:' . $awalan . ') ' : '';

            return (bool) preg_match('/\b' . $depan . $inti . '\b/', $teks);
        };

        $pilih = function (array $daftar, string $awalan) use ($cocok) {
            $kandidat = array_values(array_filter($daftar, fn ($n) => $cocok($n, $awalan)))
                ?: array_values(array_filter($daftar, fn ($n) => $cocok($n)));
            usort($kandidat, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

            return $kandidat;
        };

        $awalanDesa = 'desa|ds|kel|kelurahan';

        $kecList = $pilih(array_keys($wilayah), 'kec|kecamatan');
        if (count($kecList) > 1) {
            // "Majalengka" sering hanya nama kabupaten
            $kecList = array_values(array_filter($kecList, fn ($k) => $this->kunciNama($k) !== 'majalengka')) ?: $kecList;
        }
        $kec = $kecList[0] ?? null;

        if ($kec) {
            return [$kec, $pilih($wilayah[$kec], $awalanDesa)[0] ?? null];
        }

        // Kecamatan tidak tertulis: pakai desa kalau namanya hanya ada di satu kecamatan
        $temu = [];
        foreach ($wilayah as $k => $desaList) {
            if ($d = $pilih($desaList, $awalanDesa)[0] ?? null) {
                $temu[] = [$k, $d];
            }
        }

        return count($temu) === 1 ? $temu[0] : [null, null];
    }

    // ==========================================
    // ARMADA
    // ==========================================

    /**
     * Armada yang boleh dikaitkan ke industri: aktif dan bukan armada dinas (tipe dinas_lh, mis. "Kantor DLH").
     */
    private function armadaTersedia()
    {
        return DB::table('armadas')
            ->where('aktif', 1)
            ->where(fn ($q) => $q->whereNull('tipe')->orWhere('tipe', '!=', 'dinas_lh'))
            ->orderBy('nama')
            ->orderBy('nomor_polisi')
            ->get(['id', 'nama', 'nomor_polisi', 'jenis_kendaraan']);
    }

    private function labelArmada($a): string
    {
        $label = $a->nama . ' · ' . ($a->nomor_polisi ?: 'tanpa nopol');

        return $a->jenis_kendaraan ? $label . ' · ' . $a->jenis_kendaraan : $label;
    }

    /** Validasi ulang di server: bukan armada dinas, dan belum dipakai industri lain */
    private function validatedArmada(Request $request, ?int $industriId): array
    {
        $request->validate([
            'armada_ids'   => 'nullable|array',
            'armada_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('armadas', 'id')->where(fn ($q) => $q
                    ->where('aktif', 1)
                    ->where(fn ($w) => $w->whereNull('tipe')->orWhere('tipe', '!=', 'dinas_lh'))),
                Rule::unique('industri_armada', 'armada_id')->where(fn ($q) => $q
                    ->when($industriId, fn ($w) => $w->where('industri_id', '!=', $industriId))),
            ],
        ], [
            'armada_ids.*.exists'   => 'Armada yang dipilih tidak valid.',
            'armada_ids.*.unique'   => 'Ada armada yang sudah terpasang ke industri lain.',
            'armada_ids.*.distinct' => 'Armada dipilih lebih dari sekali.',
        ]);

        return array_map('intval', $request->input('armada_ids', []));
    }

    private function syncArmada(int $industriId, array $armadaIds): void
    {
        DB::table('industri_armada')->where('industri_id', $industriId)->delete();

        if ($armadaIds) {
            $now = now();
            DB::table('industri_armada')->insert(array_map(fn ($id) => [
                'industri_id' => $industriId,
                'armada_id'   => $id,
                'created_at'  => $now,
                'updated_at'  => $now,
            ], $armadaIds));
        }
    }

    private function validated(Request $request): array
    {
        // Dropdown bisa berisi id master atau "baru"
        $pilihan = fn (string $field, string $tabel) => [
            'nullable',
            Rule::when($request->input($field) !== 'baru', ['integer', Rule::exists($tabel, 'id')]),
        ];

        $data = $request->validate([
            'nama'               => 'required|string|max:200',
            'alamat'             => 'nullable|string|max:255',
            'kecamatan'          => 'nullable|string|max:100',
            'desa'               => 'nullable|string|max:100',
            'telepon'            => 'nullable|string|max:20',
            'aktif'              => 'nullable|boolean',
            'sektor_industri_id' => $pilihan('sektor_industri_id', 'sektor_industri'),
            'sektor_baru'        => 'nullable|required_if:sektor_industri_id,baru|string|max:100',
            'jenis_industri_id'  => $pilihan('jenis_industri_id', 'jenis_industri'),
            'jenis_baru'         => 'nullable|required_if:jenis_industri_id,baru|string|max:100',
            'jenis_dokumen_id'   => $pilihan('jenis_dokumen_id', 'jenis_dokumen'),
            'dokumen_baru'       => 'nullable|required_if:jenis_dokumen_id,baru|string|max:50',
            'kbli'               => 'nullable|string|max:150',
            'pj1_nama'           => 'nullable|string|max:150',
            'pj1_hp'             => 'nullable|string|max:30',
            'pj1_email'          => 'nullable|email|max:150',
            'pj2_nama'           => 'nullable|string|max:150',
            'pj2_hp'             => 'nullable|string|max:30',
            'pj2_email'          => 'nullable|email|max:150',
        ], [
            'sektor_baru.required_if'  => 'Isi nama sektor baru.',
            'jenis_baru.required_if'   => 'Isi nama jenis industri baru.',
            'dokumen_baru.required_if' => 'Isi nama jenis dokumen baru.',
        ]);

        // Checkbox yang tidak dicentang tidak terkirim
        $data['aktif'] = $request->boolean('aktif');

        return $this->pilihMaster($data);
    }

}