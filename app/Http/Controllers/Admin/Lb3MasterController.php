<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisLimbahB3;
use App\Models\Lb3SaldoAwal;
use App\Models\Lb3Transaksi;
use App\Models\PengelolaLb3;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Master jenis limbah B3 dan pengelola/penerima limbah B3. {tipe} = jenis | pengelola */
class Lb3MasterController extends Controller
{
    public function index()
    {
        return view('admin.industri.limbah-b3.master', [
            'jenis'     => JenisLimbahB3::withCount('transaksi')->orderBy('nama')->get(),
            'pengelola' => PengelolaLb3::withCount('transaksi')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request, string $tipe)
    {
        $model = $tipe === 'jenis' ? JenisLimbahB3::class : PengelolaLb3::class;
        $model::create($this->validasi($request, $tipe));

        return back()->with('success', 'Data ditambahkan.');
    }

    public function update(Request $request, string $tipe, int $id)
    {
        $item = ($tipe === 'jenis' ? JenisLimbahB3::class : PengelolaLb3::class)::findOrFail($id);
        $item->update($this->validasi($request, $tipe, $item->id));

        return back()->with('success', 'Data diperbarui. Semua laporan yang memakainya ikut berubah.');
    }

    public function destroy(string $tipe, int $id)
    {
        if ($tipe === 'jenis') {
            $item = JenisLimbahB3::findOrFail($id);
            $dipakai = Lb3Transaksi::where('jenis_limbah_id', $id)->exists() || Lb3SaldoAwal::where('jenis_limbah_id', $id)->exists();
        } else {
            $item = PengelolaLb3::findOrFail($id);
            $dipakai = Lb3Transaksi::where('pengelola_id', $id)->exists();
        }

        if ($dipakai) {
            return back()->with('error', "\"{$item->nama}\" sudah dipakai di laporan sehingga tidak bisa dihapus. Ubah namanya kalau keliru.");
        }

        $item->delete();

        return back()->with('success', 'Data dihapus.');
    }

    private function validasi(Request $request, string $tipe, ?int $id = null): array
    {
        $request->merge(['nama' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('nama')))]);

        if ($tipe === 'jenis') {
            $request->merge(['kode' => trim((string) $request->input('kode')) ?: null]);

            return $request->validate([
                'kode'             => ['nullable', 'string', 'max:20', Rule::unique('jenis_limbah_b3', 'kode')->ignore($id)],
                'nama'             => ['required', 'string', 'max:200', Rule::unique('jenis_limbah_b3', 'nama')->ignore($id)],
                'masa_simpan_hari' => 'nullable|integer|min:1|max:3650',
            ], [
                'kode.unique' => 'Kode itu sudah dipakai jenis limbah lain.',
                'nama.unique' => 'Nama jenis limbah itu sudah ada.',
            ]);
        }

        return $request->validate([
            'nama'  => ['required', 'string', 'max:200', Rule::unique('pengelola_lb3', 'nama')->ignore($id)],
            'peran' => 'nullable|string|max:100',
        ], ['nama.unique' => 'Nama pengelola itu sudah ada.']);
    }
}