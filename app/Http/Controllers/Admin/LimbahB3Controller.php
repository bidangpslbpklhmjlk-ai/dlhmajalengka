<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Industri;
use App\Models\JenisLimbahB3;
use App\Models\Lb3Lampiran;
use App\Models\Lb3Laporan;
use App\Models\Lb3SaldoAwal;
use App\Models\Lb3Transaksi;
use App\Models\PengelolaLb3;
use App\Services\Lb3Analisis;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Illuminate\Pagination\LengthAwarePaginator;

class LimbahB3Controller extends Controller
{
    private ?array $petaPengelola = null;

    // ==========================================
    // DAFTAR PER TRIWULAN
    // ==========================================
public function index(Request $request)
{
    $q      = trim((string) $request->query('q', ''));
    $status = in_array($request->query('status'), ['ada', 'belum'], true) ? $request->query('status') : '';

    // Semua laporan per industri, beserta saldo awal
    $laporan = Lb3Laporan::with('saldoAwal')->get()->groupBy('industri_id');

    // Total masuk/keluar per laporan, dan tanggal transaksi terakhir
    $total = Lb3Transaksi::selectRaw('laporan_id, arah, sum(jumlah_kg) as kg, max(tanggal) as terakhir')
        ->groupBy('laporan_id', 'arah')->get()->groupBy('laporan_id');

    $semua = Industri::with('sektor')->whereIn('id', $laporan->keys())->get()
        ->map(function ($i) use ($laporan, $total) {
            $lap = $laporan[$i->id];
            $masuk = $keluar = 0.0;
            $terakhir = null;
            foreach ($lap as $l) {
                foreach ($total[$l->id] ?? [] as $t) {
                    if ($t->arah === 'masuk') $masuk += (float) $t->kg; else $keluar += (float) $t->kg;
                    $terakhir = max($terakhir, $t->terakhir);
                }
            }
            // Saldo awal hanya dari laporan paling awal (saldo triwulan berikutnya dibawa otomatis)
            $pertama = $lap->sortBy(fn ($l) => $l->tahun * 10 + $l->triwulan)->first();
            $awal = (float) $pertama->saldoAwal->sum('jumlah_kg');

            return (object) [
                'id' => $i->id, 'nama' => $i->nama, 'aktif' => (bool) $i->aktif,
                'sektor' => $i->sektor?->nama,
                'jumlah' => $lap->count(),
                'draft' => $lap->where('status', 'draft')->count(),
                'final' => $lap->where('status', 'final')->count(),
                'masuk' => $masuk, 'keluar' => $keluar,
                'sisa' => $awal + $masuk - $keluar,
                'terakhir' => $terakhir ? Carbon::parse($terakhir) : null,
            ];
        });

    $ringkas = [
        'industri' => $semua->count(),
        'ada' => $semua->whereNotNull('terakhir')->count(),
        'masuk' => $semua->sum('masuk'),
        'keluar' => $semua->sum('keluar'),
        'sisa' => $semua->sum('sisa'),
    ];

    $daftar = $semua
        ->when($q !== '', fn ($c) => $c->filter(fn ($b) => mb_stripos($b->nama, $q) !== false))
        ->when($status === 'ada', fn ($c) => $c->whereNotNull('terakhir'))
        ->when($status === 'belum', fn ($c) => $c->whereNull('terakhir'))
        ->sort(function ($x, $y) {
            if ($x->terakhir && $y->terakhir) return $y->terakhir <=> $x->terakhir;
            if ($x->terakhir) return -1;
            if ($y->terakhir) return 1;
            return strcasecmp($x->nama, $y->nama);
        })->values();

    $perHalaman = 25;
    $halaman = LengthAwarePaginator::resolveCurrentPage();
    $baris = new LengthAwarePaginator(
        $daftar->forPage($halaman, $perHalaman)->values(), $daftar->count(),
        $perHalaman, $halaman, ['path' => $request->url(), 'query' => $request->query()]
    );

    return view('admin.limbah-b3.index', [
        'baris' => $baris, 'ringkas' => $ringkas, 'q' => $q, 'status' => $status,
        'industriList' => Industri::where('aktif', true)->orderBy('nama')->get(),
    ]);
}

    /** Riwayat limbah B3 satu industri: empat triwulan dalam setahun */
    public function industri(Request $request, Industri $industri)
    {
        $tahun = (int) $request->query('tahun', now()->year);

        $laporans = Lb3Laporan::where('industri_id', $industri->id)->where('tahun', $tahun)
            ->with(['transaksi.jenis', 'transaksi.pengelola', 'saldoAwal.jenis', 'lampiran'])
            ->get()
            ->keyBy('triwulan');

        $kartu = collect(range(1, 4))->map(function ($tw) use ($laporans) {
            $l = $laporans->get($tw);

            return ['triwulan' => $tw, 'laporan' => $l, 'analisis' => $l ? Lb3Analisis::hitung($l) : null];
        });

        $tahunList = Lb3Laporan::where('industri_id', $industri->id)->pluck('tahun')
            ->push(now()->year)->unique()->sortDesc()->values();

        return view('admin.limbah-b3.industri', compact('industri', 'tahun', 'kartu', 'tahunList'));
    }

    /** Buat laporan (atau buka kalau sudah ada). Sisa laporan sebelumnya jadi saldo awal. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'industri_id' => 'required|integer|exists:industri,id',
            'tahun'       => 'required|integer|min:2000|max:2100',
            'triwulan'    => 'required|integer|between:1,4',
        ]);

        $laporan = Lb3Laporan::where($data)->first();
        if ($laporan) {
            return redirect()->route('admin.neraca-sampah.b3.show', $laporan);
        }

        $dibawa = 0;
        $laporan = DB::transaction(function () use ($data, &$dibawa) {
            $laporan = Lb3Laporan::create($data + ['status' => 'draft']);
            $dibawa = $this->bawaSaldo($laporan);

            return $laporan;
        });

        return redirect()->route('admin.neraca-sampah.b3.show', $laporan)->with('success', "Laporan {$laporan->label} dibuat."
            . ($dibawa ? " Saldo awal {$dibawa} jenis limbah dibawa dari laporan sebelumnya." : ''));
    }

    private function bawaSaldo(Lb3Laporan $laporan): int
    {
        $sebelum = Lb3Laporan::where('industri_id', $laporan->industri_id)
            ->where(fn ($w) => $w->where('tahun', '<', $laporan->tahun)
                ->orWhere(fn ($x) => $x->where('tahun', $laporan->tahun)->where('triwulan', '<', $laporan->triwulan)))
            ->orderByDesc('tahun')
            ->orderByDesc('triwulan')
            ->first();

        if (!$sebelum) {
            return 0;
        }

        $n = 0;
        foreach (Lb3Analisis::hitung($sebelum)['jenis'] as $jenisId => $d) {
            if ($d['sisa'] > 0.0005) {
                Lb3SaldoAwal::create([
                    'laporan_id'      => $laporan->id,
                    'jenis_limbah_id' => $jenisId,
                    'jumlah_kg'       => round($d['sisa'], 3),
                ]);
                $n++;
            }
        }

        return $n;
    }

    // ==========================================
    // SATU LAPORAN
    // ==========================================

    public function show(Lb3Laporan $laporan)
    {
        $laporan->load(['industri.sektor', 'transaksi.jenis', 'transaksi.pengelola', 'saldoAwal.jenis', 'lampiran']);

        return view('admin.limbah-b3.show', [
            'laporan'       => $laporan,
            'analisis'      => Lb3Analisis::hitung($laporan),
            'transaksi'     => Lb3Analisis::urut($laporan->transaksi),
            'jenisList'     => JenisLimbahB3::orderBy('nama')->get(),
            'pengelolaList' => PengelolaLb3::orderBy('nama')->get(),
        ]);
    }

    /** Final <-> draft. Laporan final terkunci dari perubahan transaksi dan saldo. */
    public function status(Lb3Laporan $laporan)
    {
        $laporan->update(['status' => $laporan->status === 'final' ? 'draft' : 'final']);

        return back()->with('success', $laporan->status === 'final'
            ? 'Laporan ditandai final dan terkunci.'
            : 'Laporan dikembalikan ke draft.');
    }

    public function catatan(Request $request, Lb3Laporan $laporan)
    {
        $data = $request->validate(['catatan' => 'nullable|string|max:5000']);
        $laporan->update($data);

        return back()->with('success', 'Catatan pemeriksaan disimpan.');
    }

    public function destroy(Lb3Laporan $laporan)
    {
        $this->pastikanDraft($laporan);

        $kembali = ['tahun' => $laporan->tahun, 'triwulan' => $laporan->triwulan];
        DB::transaction(fn () => $laporan->delete()); // transaksi, saldo, lampiran ikut terhapus (cascade)
        Storage::disk('local')->deleteDirectory("lb3/{$laporan->id}");

        return redirect()->route('admin.neraca-sampah.b3.index', $kembali)->with('success', 'Laporan dihapus.');
    }

    public function saldo(Request $request, Lb3Laporan $laporan)
    {
        $this->pastikanDraft($laporan);

        $data = $request->validate([
            'saldo'                   => 'nullable|array',
            'saldo.*.jenis_limbah_id' => 'nullable|integer|exists:jenis_limbah_b3,id',
            'saldo.*.jumlah'          => 'nullable|numeric|min:0',
            'saldo.*.satuan'          => 'nullable|in:kg,ton',
        ]);

        $baris = collect($data['saldo'] ?? [])
            ->filter(fn ($r) => !empty($r['jenis_limbah_id']) && (float) ($r['jumlah'] ?? 0) > 0);

        if ($baris->pluck('jenis_limbah_id')->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['saldo' => 'Satu jenis limbah hanya boleh satu baris saldo awal.']);
        }

        DB::transaction(function () use ($laporan, $baris) {
            $laporan->saldoAwal()->delete();
            foreach ($baris as $r) {
                $laporan->saldoAwal()->create([
                    'jenis_limbah_id' => (int) $r['jenis_limbah_id'],
                    'jumlah_kg'       => round($r['jumlah'] * (($r['satuan'] ?? 'kg') === 'ton' ? 1000 : 1), 3),
                ]);
            }
        });

        return back()->with('success', 'Saldo awal disimpan.');
    }

    // ==========================================
    // TRANSAKSI
    // ==========================================

    public function transaksiStore(Request $request, Lb3Laporan $laporan)
    {
        $this->pastikanDraft($laporan);
        $laporan->transaksi()->create($this->dataTransaksi($request, $laporan));

        return back()->with('success', 'Transaksi ditambahkan.');
    }

    public function transaksiUpdate(Request $request, Lb3Laporan $laporan, Lb3Transaksi $transaksi)
    {
        $this->pastikanDraft($laporan);
        abort_unless((int) $transaksi->laporan_id === (int) $laporan->id, 404);
        $transaksi->update($this->dataTransaksi($request, $laporan));

        return back()->with('success', 'Transaksi diperbarui.');
    }

    public function transaksiDestroy(Lb3Laporan $laporan, Lb3Transaksi $transaksi)
    {
        $this->pastikanDraft($laporan);
        abort_unless((int) $transaksi->laporan_id === (int) $laporan->id, 404);
        $transaksi->delete();

        return back()->with('success', 'Transaksi dihapus.');
    }

    private function dataTransaksi(Request $request, Lb3Laporan $laporan): array
    {
        $baru = fn (string $f) => $request->input($f) === 'baru';
        $mulai = $laporan->periodeMulai()->toDateString();
        $selesai = $laporan->periodeSelesai()->toDateString();

        $data = $request->validate([
            'arah'            => 'required|in:masuk,keluar',
            'tanggal'         => ['required', 'date', "after_or_equal:{$mulai}", "before_or_equal:{$selesai}"],
            'jenis_limbah_id' => ['required', Rule::when(!$baru('jenis_limbah_id'), ['integer', 'exists:jenis_limbah_b3,id'])],
            'jenis_kode_baru' => 'nullable|string|max:20',
            'jenis_nama_baru' => 'nullable|required_if:jenis_limbah_id,baru|string|max:200',
            'sumber'          => 'nullable|string|max:150',
            'jumlah'          => 'required|numeric|gt:0',
            'satuan'          => 'required|in:kg,ton',
            'pengelola_id'    => ['nullable', Rule::when(!$baru('pengelola_id'), ['integer', 'exists:pengelola_lb3,id'])],
            'pengelola_baru'  => 'nullable|required_if:pengelola_id,baru|string|max:200',
            'no_dokumen'      => 'nullable|string|max:150',
            'keterangan'      => 'nullable|string|max:255',
        ], [
            'tanggal.after_or_equal'      => "Tanggal harus di dalam {$laporan->label} ({$laporan->rentang}).",
            'tanggal.before_or_equal'     => "Tanggal harus di dalam {$laporan->label} ({$laporan->rentang}).",
            'jenis_nama_baru.required_if' => 'Isi nama jenis limbah baru.',
            'pengelola_baru.required_if'  => 'Isi nama pengelola baru.',
            'jumlah.gt'                   => 'Jumlah harus lebih dari 0.',
        ]);

        $keluar = $data['arah'] === 'keluar';
        $pengelola = $data['pengelola_id'] ?? null;

        return [
            'arah'            => $data['arah'],
            'tanggal'         => $data['tanggal'],
            'jenis_limbah_id' => $data['jenis_limbah_id'] === 'baru'
                ? $this->idJenis($data['jenis_kode_baru'] ?? null, $data['jenis_nama_baru'])
                : (int) $data['jenis_limbah_id'],
            'sumber'          => $data['sumber'] ?? null,
            'jumlah_kg'       => round($data['jumlah'] * ($data['satuan'] === 'ton' ? 1000 : 1), 3),
            'pengelola_id'    => $keluar ? ($pengelola === 'baru' ? $this->idPengelola($data['pengelola_baru']) : ($pengelola ? (int) $pengelola : null)) : null,
            'no_dokumen'      => $data['no_dokumen'] ?? null,
            'keterangan'      => $data['keterangan'] ?? null,
        ];
    }

    // ==========================================
    // IMPORT & TEMPLATE
    // ==========================================

    public function import(Request $request, Lb3Laporan $laporan)
    {
        $this->pastikanDraft($laporan);
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:5120',
            'mode'       => 'required|in:tambah,ganti',
        ], ['excel_file.mimes' => 'File harus berformat .xlsx atau .xls.']);

        try {
            $book = IOFactory::load($request->file('excel_file')->getRealPath());
            $rows = ($book->getSheetByName('Transaksi') ?? $book->getSheet(0))->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->with('error', 'File tidak bisa dibaca: ' . $e->getMessage());
        }

        [$headerIdx, $col] = $this->petaKolom($rows);
        if ($headerIdx === null) {
            return back()->with('error', 'Judul kolom TANGGAL dan JUMLAH tidak ditemukan. Gunakan template import limbah B3.');
        }

        $mulai = $laporan->periodeMulai();
        $selesai = $laporan->periodeSelesai();
        $siap = [];
        $salah = [];

        foreach (array_slice($rows, $headerIdx + 1, null, true) as $i => $row) {
            $sel = fn ($f) => isset($col[$f]) ? ($row[$col[$f]] ?? null) : null;
            $teks = fn ($f) => $this->rapi($sel($f));

            if (collect($col)->every(fn ($c) => $this->rapi($row[$c] ?? null) === null)) {
                continue; // baris kosong
            }

            $no = $i + 1; // nomor baris di Excel
            $err = [];

            $tanggal = $this->tanggal($sel('tanggal'));
            if (!$tanggal) {
                $err[] = 'tanggal tidak dikenali (pakai format dd/mm/yyyy)';
            } else {
                // Bandingkan tanggal kalender saja, tanpa jam dan zona waktu
                $tgl = $tanggal->format('Y-m-d');

                if ($tgl < $mulai->toDateString() || $tgl > $selesai->toDateString()) {
                    $err[] = 'tanggal ' . $tanggal->format('d/m/Y') . " di luar {$laporan->label}";
                }
            }

            $arah = match (mb_strtoupper((string) $teks('arah'))) {
                'MASUK', 'M', 'IN'    => 'masuk',
                'KELUAR', 'K', 'OUT'  => 'keluar',
                default               => null,
            };
            if (!$arah) {
                $err[] = 'kolom MASUK/KELUAR harus diisi MASUK atau KELUAR';
            }

            $jumlah = $this->angka($sel('jumlah'));
            if ($jumlah === null || $jumlah <= 0) {
                $err[] = 'jumlah harus angka lebih dari 0';
            }

            $satuan = match (mb_strtolower((string) $teks('satuan'))) {
                '', 'kg', 'kilogram' => 1,
                'ton', 't'           => 1000,
                default              => null,
            };
            if (!$satuan) {
                $err[] = 'satuan harus kg atau ton';
            }

            if (!$teks('kode') && !$teks('jenis')) {
                $err[] = 'kode atau jenis limbah harus diisi';
            }

            if ($err) {
                $salah[] = "Baris {$no}: " . implode('; ', $err) . '.';
                continue;
            }

            $siap[] = [
                'arah'       => $arah,
                'tanggal'    => $tanggal->toDateString(),
                'kode'       => $teks('kode'),
                'jenis'      => $teks('jenis'),
                'sumber'     => $teks('sumber'),
                'jumlah_kg'  => round($jumlah * $satuan, 3),
                'pengelola'  => $arah === 'keluar' ? $teks('pengelola') : null,
                'no_dokumen' => $teks('no_dokumen'),
                'keterangan' => $teks('keterangan'),
            ];
        }

        if ($salah) {
            return back()
                ->with('error', 'Import dibatalkan: ' . count($salah) . ' baris bermasalah. Perbaiki lalu impor ulang, tidak ada data yang disimpan.')
                ->with('importErrors', array_slice($salah, 0, 50));
        }
        if (!$siap) {
            return back()->with('error', 'Tidak ada baris data yang bisa diimpor.');
        }

        DB::transaction(function () use ($laporan, $siap, $request) {
            if ($request->input('mode') === 'ganti') {
                $laporan->transaksi()->delete();
            }
            foreach ($siap as $r) {
                $laporan->transaksi()->create([
                    'arah'            => $r['arah'],
                    'tanggal'         => $r['tanggal'],
                    'jenis_limbah_id' => $this->idJenis($r['kode'], $r['jenis']),
                    'sumber'          => $r['sumber'] ? mb_substr($r['sumber'], 0, 150) : null,
                    'jumlah_kg'       => $r['jumlah_kg'],
                    'pengelola_id'    => $this->idPengelola($r['pengelola']),
                    'no_dokumen'      => $r['no_dokumen'] ? mb_substr($r['no_dokumen'], 0, 150) : null,
                    'keterangan'      => $r['keterangan'] ? mb_substr($r['keterangan'], 0, 255) : null,
                ]);
            }
        });

        return back()->with('success', count($siap) . ' transaksi diimpor'
            . ($request->input('mode') === 'ganti' ? ' (transaksi lama diganti).' : '.'));
    }

    private function petaKolom(array $rows): array
    {
        foreach (array_slice($rows, 0, 15, true) as $i => $row) {
            $judul = array_map(fn ($v) => mb_strtoupper((string) $this->rapi($v)), $row);
            $ada = fn ($awal) => collect($judul)->contains(fn ($j) => str_starts_with($j, $awal));
            if (!$ada('TANGGAL') || !$ada('JUMLAH')) {
                continue;
            }

            $col = [];
            foreach ($judul as $c => $j) {
                $field = match (true) {
                    str_starts_with($j, 'TANGGAL')                                   => 'tanggal',
                    str_starts_with($j, 'MASUK/KELUAR'), str_starts_with($j, 'ARAH') => 'arah',
                    str_starts_with($j, 'KODE')                                      => 'kode',
                    str_starts_with($j, 'JENIS'), str_starts_with($j, 'NAMA LIMBAH') => 'jenis',
                    str_starts_with($j, 'SUMBER')                                    => 'sumber',
                    str_starts_with($j, 'JUMLAH')                                    => 'jumlah',
                    str_starts_with($j, 'SATUAN')                                    => 'satuan',
                    str_starts_with($j, 'PENGELOLA'), str_starts_with($j, 'TUJUAN')  => 'pengelola',
                    str_starts_with($j, 'NO DOK'), str_starts_with($j, 'BUKTI'),
                    str_contains($j, 'MANIFEST')                                     => 'no_dokumen',
                    str_starts_with($j, 'KETERANGAN')                                => 'keterangan',
                    default                                                          => null,
                };
                if ($field && !isset($col[$field])) {
                    $col[$field] = $c;
                }
            }

            return [$i, $col];
        }

        return [null, []];
    }

    public function template()
    {
        $akhir = 503; // 500 baris isian
        $ss = new Spreadsheet();
        $ss->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);

        // --- Sheet Transaksi ---
        $ws = $ss->getActiveSheet()->setTitle('Transaksi');
        $header = ['TANGGAL', 'MASUK/KELUAR', 'KODE LIMBAH', 'JENIS LIMBAH', 'SUMBER', 'JUMLAH', 'SATUAN',
                   'PENGELOLA / TUJUAN', 'NO DOKUMEN / MANIFEST', 'KETERANGAN'];

        $ws->setCellValue('A1', 'FORMAT IMPORT LOGBOOK LIMBAH B3');
        $ws->mergeCells('A1:J1');
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ws->setCellValue('A2', 'Satu baris = satu kejadian: limbah MASUK ke TPS atau KELUAR (diserahkan ke pengelola). Lihat sheet Petunjuk.');
        $ws->mergeCells('A2:J2');
        $ws->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('64748B');

        $ws->fromArray($header, null, 'A3');
        $ws->getStyle('A3:J3')->getFont()->setBold(true);
        $ws->getStyle('A3:J3')->getFill()->setFillType('solid')->getStartColor()->setRGB('E2E8F0');
        $ws->getStyle('A3:J3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $ws->getStyle("A3:J{$akhir}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $ws->getStyle("A4:A{$akhir}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $ws->getStyle("F4:F{$akhir}")->getNumberFormat()->setFormatCode('#,##0.###');
        foreach (['C', 'I'] as $c) {
            $ws->getStyle("{$c}4:{$c}{$akhir}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        $daftar = [
            'B' => '"MASUK,KELUAR"',
            'G' => '"kg,ton"',
        ];
        foreach ($daftar as $c => $formula) {
            $dv = (new DataValidation())
                ->setType(DataValidation::TYPE_LIST)
                ->setAllowBlank(true)
                ->setShowDropDown(true)
                ->setShowErrorMessage(true)
                ->setErrorTitle('Pilihan tidak valid')
                ->setError('Pilih dari daftar.')
                ->setFormula1($formula);
            for ($r = 4; $r <= $akhir; $r++) {
                $ws->getCell("{$c}{$r}")->setDataValidation(clone $dv);
            }
        }

        foreach (['A' => 13, 'B' => 14, 'C' => 13, 'D' => 40, 'E' => 24, 'F' => 12, 'G' => 9, 'H' => 32, 'I' => 26, 'J' => 30] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }
        $ws->freezePane('A4');

        // --- Sheet Petunjuk ---
        $p = $ss->createSheet()->setTitle('Petunjuk');
        $petunjuk = [
            ['PETUNJUK PENGISIAN'],
            [''],
            ['1. Isi di sheet "Transaksi" mulai baris 4. Jangan ubah judul kolom di baris 3.'],
            ['2. TANGGAL: format dd/mm/yyyy (contoh 09/09/2026 = 9 September 2026). Harus di dalam triwulan laporan.'],
            ['3. MASUK = limbah dihasilkan/masuk ke TPS. KELUAR = limbah diserahkan ke pengelola/pengangkut.'],
            ['4. Isi KODE LIMBAH (mis. A337-1) dan/atau JENIS LIMBAH. Pakai penulisan yang sama dengan daftar di bawah supaya tidak tercatat dobel.'],
            ['5. JUMLAH: angka saja. SATUAN kg atau ton (kosong = kg). Sistem menyimpan semuanya dalam kg.'],
            ['6. Untuk KELUAR, isi PENGELOLA / TUJUAN dan NO DOKUMEN / MANIFEST.'],
            ['7. Laporan rekap per bulan (tanpa tanggal harian): pakai tanggal penyerahan, atau tanggal terakhir bulan itu untuk limbah masuk.'],
            ['8. Sisa di TPS TIDAK perlu diisi: dihitung otomatis dari saldo awal + masuk - keluar.'],
            [''],
            ['CONTOH'],
            ['TANGGAL', 'MASUK/KELUAR', 'KODE LIMBAH', 'JENIS LIMBAH', 'SUMBER', 'JUMLAH', 'SATUAN', 'PENGELOLA / TUJUAN', 'NO DOKUMEN / MANIFEST'],
            ['01/07/2026', 'MASUK', 'A337-1', 'Limbah medis infeksius', 'Rawat inap', '257', 'kg', '', ''],
            ['01/07/2026', 'KELUAR', 'A337-1', 'Limbah medis infeksius', '', '257', 'kg', 'PT Trisna Aufa Buana', 'MNF-0001'],
            [''],
            ['JENIS LIMBAH DI SISTEM'],
            ['KODE', 'NAMA', 'MASA SIMPAN (HARI)'],
        ];
        foreach (JenisLimbahB3::orderBy('nama')->get() as $j) {
            $petunjuk[] = [$j->kode, $j->nama, $j->masa_simpan_hari];
        }
        $petunjuk[] = [''];
        $petunjuk[] = ['PENGELOLA DI SISTEM'];
        foreach (PengelolaLb3::orderBy('nama')->get() as $pg) {
            $petunjuk[] = [$pg->nama, $pg->peran];
        }

        foreach ($petunjuk as $r => $baris) {
            foreach ($baris as $c => $v) {
                $p->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 1) . ($r + 1), (string) $v, DataType::TYPE_STRING);
            }
        }
        foreach (['A1', 'A12', 'A17'] as $sel) {
            $p->getStyle($sel)->getFont()->setBold(true);
        }
        $p->getStyle('A13:I13')->getFont()->setBold(true);
        $p->getStyle('A18:C18')->getFont()->setBold(true);
        $p->getColumnDimension('A')->setWidth(28);
        $p->getColumnDimension('B')->setWidth(40);
        foreach (range('C', 'I') as $c) {
            $p->getColumnDimension($c)->setWidth(18);
        }

        $ss->setActiveSheetIndex(0);

        return response()->streamDownload(
            fn () => (new Xlsx($ss))->save('php://output'),
            'Template Import Limbah B3.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    // ==========================================
    // LAMPIRAN (file asli dari industri)
    // ==========================================

    public function lampiranStore(Request $request, Lb3Laporan $laporan)
    {
        $request->validate([
            'berkas'   => 'required|array|max:10',
            'berkas.*' => 'file|mimes:pdf,jpg,jpeg,png,xlsx,xls,doc,docx|max:20480',
        ], [
            'berkas.required' => 'Pilih file yang akan diunggah.',
            'berkas.*.mimes'  => 'Lampiran harus PDF, gambar, Excel, atau Word.',
            'berkas.*.max'    => 'Ukuran tiap file maksimal 20 MB.',
        ]);

        foreach ($request->file('berkas') as $f) {
            $laporan->lampiran()->create([
                'nama_asli' => mb_substr($f->getClientOriginalName(), 0, 255),
                'path'      => $f->store("lb3/{$laporan->id}", 'local'),
                'ukuran'    => $f->getSize(),
            ]);
        }

        return back()->with('success', count($request->file('berkas')) . ' lampiran diunggah.');
    }

    public function lampiranDownload(Lb3Laporan $laporan, Lb3Lampiran $lampiran)
    {
        abort_unless((int) $lampiran->laporan_id === (int) $laporan->id, 404);
        abort_unless(Storage::disk('local')->exists($lampiran->path), 404, 'File lampiran tidak ditemukan.');

        // PDF & gambar dibuka di browser, lainnya diunduh
        return Storage::disk('local')->response($lampiran->path, $lampiran->nama_asli);
    }

    public function lampiranDestroy(Lb3Laporan $laporan, Lb3Lampiran $lampiran)
    {
        $this->pastikanDraft($laporan);
        abort_unless((int) $lampiran->laporan_id === (int) $laporan->id, 404);

        Storage::disk('local')->delete($lampiran->path);
        $lampiran->delete();

        return back()->with('success', 'Lampiran dihapus.');
    }

    // ==========================================
    // CETAK
    // ==========================================

    public function cetak(Lb3Laporan $laporan)
    {
        $laporan->load(['industri', 'transaksi.jenis', 'transaksi.pengelola', 'saldoAwal.jenis', 'lampiran']);
        $nama = preg_replace('/[\\\\\/:*?"<>|]+/', '-', "Logbook LB3 {$laporan->industri->nama} {$laporan->label}");

        return Pdf::loadView('admin.limbah-b3.pdf', [
                'laporan'   => $laporan,
                'analisis'  => Lb3Analisis::hitung($laporan),
                'transaksi' => Lb3Analisis::urut($laporan->transaksi),
            ])
            ->setPaper('a4', 'landscape')
            ->stream($nama . '.pdf');
    }

    // ==========================================
    // BANTUAN
    // ==========================================

    private function pastikanDraft(Lb3Laporan $laporan): void
    {
        abort_if($laporan->status === 'final', 403, 'Laporan sudah final. Kembalikan ke draft untuk mengubahnya.');
    }

    private function rapi($v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) && floor($v) == $v) {
            $v = sprintf('%.0f', $v);
        }
        $v = trim(preg_replace('/\s+/u', ' ', (string) $v));

        return $v === '' || $v === '-' ? null : $v;
    }

    /** Angka Excel atau teks "4,93561" / "1.100" / "1.234,5" */
    private function angka($v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $v = str_replace(' ', '', trim((string) $v));
        if ($v === '') {
            return null;
        }
        if (str_contains($v, ',')) {
            $v = str_replace(['.', ','], ['', '.'], $v);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
            $v = str_replace('.', '', $v); // "1.100" = seribu seratus
        }

        return is_numeric($v) ? (float) $v : null;
    }

    /** Sel tanggal Excel, atau teks dd/mm/yyyy, dd-mm-yyyy, yyyy-mm-dd */
    private function tanggal($v): ?Carbon
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject($v))->startOfDay();
        }
        $v = trim((string) $v);
        if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->startOfDay();
        }
        if (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return Carbon::create((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        }

        return null;
    }

    /** Cari jenis limbah lewat kode, lalu nama; buat kalau belum ada */
    private function idJenis(?string $kode, ?string $nama): int
    {
        $kode = $this->rapi($kode);
        $nama = $this->rapi($nama);

        $ada = ($kode ? JenisLimbahB3::where('kode', $kode)->first() : null)
            ?? ($nama ? JenisLimbahB3::where('nama', $nama)->first() : null);

        if ($ada) {
            if ($kode && !$ada->kode) {
                $ada->update(['kode' => mb_substr($kode, 0, 20)]);
            }

            return $ada->id;
        }

        return JenisLimbahB3::create([
            'kode' => $kode ? mb_substr($kode, 0, 20) : null,
            'nama' => mb_substr($nama ?: $kode, 0, 200),
        ])->id;
    }

    /** Cari pengelola; "PT. Srikandi" dan "PT Srikandi" dianggap sama. Buat kalau belum ada. */
    private function idPengelola(?string $nama): ?int
    {
        $nama = $this->rapi($nama);
        if (!$nama) {
            return null;
        }

        $kunci = fn ($n) => preg_replace('/[^a-z0-9]/', '', mb_strtolower($n));
        $this->petaPengelola ??= PengelolaLb3::all(['id', 'nama'])
            ->mapWithKeys(fn ($p) => [$kunci($p->nama) => $p->id])
            ->all();

        return $this->petaPengelola[$kunci($nama)] ??= PengelolaLb3::create(['nama' => mb_substr($nama, 0, 200)])->id;
    }
}