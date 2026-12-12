<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Industri;
use App\Models\JenisDokumen;
use App\Models\JenisIndustri;
use App\Models\SektorIndustri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Kelola master Sektor Industri, Jenis Industri (turunan sektor), dan Jenis Dokumen Lingkungan.
 * {tipe} = sektor | jenis | dokumen
 */
class MasterIndustriController extends Controller
{
    private const TIPE = [
        'sektor'  => ['model' => SektorIndustri::class, 'label' => 'Sektor industri', 'fk' => 'sektor_industri_id', 'maks' => 100],
        'jenis'   => ['model' => JenisIndustri::class,  'label' => 'Jenis industri',  'fk' => 'jenis_industri_id',  'maks' => 100],
        'dokumen' => ['model' => JenisDokumen::class,   'label' => 'Jenis dokumen',   'fk' => 'jenis_dokumen_id',   'maks' => 50],
    ];

    public function index()
    {
        $sektor = SektorIndustri::withCount('industri')
            ->with(['jenis' => fn ($q) => $q->withCount('industri')])
            ->orderBy('nama')
            ->get();

        $dokumen = JenisDokumen::withCount('industri')->orderBy('nama')->get();

        return view('admin.industri.master', compact('sektor', 'dokumen'));
    }

    public function store(Request $request, string $tipe)
    {
        $t = self::TIPE[$tipe];
        $data = $this->validasi($request, $tipe);

        $t['model']::create($data);

        return back()->with('success', "{$t['label']} \"{$data['nama']}\" ditambahkan.");
    }

    public function update(Request $request, string $tipe, int $id)
    {
        $t = self::TIPE[$tipe];
        $item = $t['model']::findOrFail($id);
        $lama = $item->nama;
        $data = $this->validasi($request, $tipe, $item);

        $item->update(['nama' => $data['nama']]);

        return back()->with('success', "{$t['label']} \"{$lama}\" diubah menjadi \"{$data['nama']}\". Semua industri ikut berubah.");
    }

    public function destroy(string $tipe, int $id)
    {
        $t = self::TIPE[$tipe];
        $item = $t['model']::findOrFail($id);

        $dipakai = Industri::where($t['fk'], $item->id)->count();
        if ($dipakai) {
            return back()->with('error', "\"{$item->nama}\" masih dipakai {$dipakai} industri. Gunakan Gabung untuk memindahkannya ke isian lain.");
        }
        if ($tipe === 'sektor' && $item->jenis()->exists()) {
            return back()->with('error', "Sektor \"{$item->nama}\" masih punya jenis industri. Hapus atau gabungkan jenisnya dulu, atau gabungkan sektornya.");
        }

        $item->delete();

        return back()->with('success', "{$t['label']} \"{$item->nama}\" dihapus.");
    }

    /**
     * Gabungkan isian ke isian lain (untuk ejaan ganda, mis. "Laboratorium" dan "Laboratorium Kesehatan").
     * Industri yang memakai isian asal dipindah ke tujuan, lalu isian asal dihapus.
     */
    public function gabung(Request $request, string $tipe, int $id)
    {
        $t = self::TIPE[$tipe];
        $asal = $t['model']::findOrFail($id);

        $request->validate(['tujuan_id' => 'required|integer'], ['tujuan_id.required' => 'Pilih tujuan penggabungan.']);
        $tujuan = $t['model']::findOrFail($request->integer('tujuan_id'));

        if ($tujuan->id === $asal->id) {
            return back()->with('error', 'Tujuan penggabungan tidak boleh sama dengan asalnya.');
        }
        if ($tipe === 'jenis' && (int) $tujuan->sektor_industri_id !== (int) $asal->sektor_industri_id) {
            return back()->with('error', 'Jenis industri hanya bisa digabung dengan jenis di sektor yang sama.');
        }

        DB::transaction(function () use ($tipe, $t, $asal, $tujuan) {
            if ($tipe === 'sektor') {
                // Jenis milik sektor asal ikut pindah; yang namanya sudah ada di sektor tujuan disatukan
                foreach (JenisIndustri::where('sektor_industri_id', $asal->id)->get() as $j) {
                    $sama = JenisIndustri::where('sektor_industri_id', $tujuan->id)->where('nama', $j->nama)->first();
                    if ($sama) {
                        Industri::where('jenis_industri_id', $j->id)->update(['jenis_industri_id' => $sama->id]);
                        $j->delete();
                    } else {
                        $j->update(['sektor_industri_id' => $tujuan->id]);
                    }
                }
            }

            Industri::where($t['fk'], $asal->id)->update([$t['fk'] => $tujuan->id]);
            $asal->delete();
        });

        return back()->with('success', "\"{$asal->nama}\" digabung ke \"{$tujuan->nama}\".");
    }

    private function validasi(Request $request, string $tipe, $item = null): array
    {
        $t = self::TIPE[$tipe];

        // Rapikan spasi ganda
        $request->merge(['nama' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('nama')))]);

        $unik = Rule::unique((new $t['model'])->getTable(), 'nama')->ignore($item?->id);
        $aturan = ['nama' => ['required', 'string', 'max:' . $t['maks'], $unik]];

        if ($tipe === 'jenis') {
            // Nama jenis cukup unik di dalam sektornya
            $sektorId = $item ? (int) $item->sektor_industri_id : $request->integer('sektor_industri_id');
            $unik->where('sektor_industri_id', $sektorId);
            if (!$item) {
                $aturan['sektor_industri_id'] = 'required|integer|exists:sektor_industri,id';
            }
        }

        $data = $request->validate($aturan, [
            'nama.required' => 'Nama wajib diisi.',
            'nama.unique'   => 'Nama itu sudah ada.',
            'nama.max'      => 'Nama maksimal :max karakter.',
        ]);

        return $item ? ['nama' => $data['nama']] : $data;
    }
}