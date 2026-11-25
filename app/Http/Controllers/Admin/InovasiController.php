<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inovasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InovasiController extends Controller
{
    // Tampilkan daftar inovasi di panel admin
    public function index()
    {
        $inovasis = Inovasi::orderBy('tanggal', 'desc')->paginate(10);

        return view('Admin.inovasi', compact('inovasis'));
    }

    // Simpan inovasi baru
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        Inovasi::create([
            'judul'   => $data['judul'],
            'slug'    => $this->uniqueSlug($data['judul']),
            'isi'     => $data['isi'],
            // tanggal dari form + jam saat ini, supaya inovasi di hari yang sama tetap berurutan
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom(now()),
            'foto'    => $request->file('foto')->store('inovasi', 'assets_img'),
            'views'   => 0,
        ]);

        return redirect()->route('admin.inovasi.index')->with('success', 'Inovasi berhasil dipublikasikan!');
    }

    // Simpan perubahan inovasi
    public function update(Request $request, $id)
    {
        $inovasi = Inovasi::findOrFail($id);
        $data = $request->validate($this->rules(false));

        $payload = [
            'judul'   => $data['judul'],
            'isi'     => $data['isi'],
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom($inovasi->tanggal ?? now()),
        ];
        // slug sengaja tidak diubah supaya link inovasi yang sudah dibagikan tidak rusak

        if ($request->hasFile('foto')) {
            if ($inovasi->foto) {
                Storage::disk('assets_img')->delete($inovasi->foto);
            }
            $payload['foto'] = $request->file('foto')->store('inovasi', 'assets_img');
        }

        $inovasi->update($payload);

        return redirect()->back()->with('success', 'Inovasi berhasil diperbarui!');
    }

    // Hapus inovasi
    public function destroy($id)
    {
        $inovasi = Inovasi::findOrFail($id);

        if ($inovasi->foto) {
            Storage::disk('assets_img')->delete($inovasi->foto);
        }
        $inovasi->delete();

        return redirect()->back()->with('success', 'Inovasi berhasil dihapus!');
    }

    private function rules(bool $isCreate): array
    {
        return [
            'judul'   => 'required|string|max:255',
            'isi'     => 'required|string',
            'tanggal' => 'required|date',
            'foto'    => ($isCreate ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg,webp|max:4096',
        ];
    }

    // Buat slug dari judul, tambahkan angka kalau sudah dipakai
    private function uniqueSlug(string $judul): string
    {
        $base = Str::slug($judul) ?: 'inovasi';
        $slug = $base;
        $i = 2;

        while (Inovasi::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
