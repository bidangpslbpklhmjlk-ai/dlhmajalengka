<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artikel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArtikelController extends Controller
{
    // Tampilkan daftar artikel di panel admin
    public function index()
    { 
        $artikels = Artikel::orderBy('tanggal', 'desc')->paginate(10);
 
        return view('Admin.artikel', compact('artikels'));
    }

    // Simpan artikel baru
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        Artikel::create([
            'judul'   => $data['judul'],
            'slug'    => $this->uniqueSlug($data['judul']),
            'isi'     => $data['isi'],
            'penulis' => $data['penulis'],
            // tanggal dari form + jam saat ini, supaya artikel di hari yang sama tetap berurutan
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom(now()),
            'foto'    => $request->file('foto')->store('artikel', 'assets_img'),
            'views'   => 0,
        ]);

        return redirect()->route('admin.artikel.index')->with('success', 'Artikel berhasil dipublikasikan!');
    }

    // Simpan perubahan artikel
    public function update(Request $request, $id)
    {
        $artikel = Artikel::findOrFail($id);
        $data = $request->validate($this->rules(false));

        $payload = [
            'judul'   => $data['judul'],
            'isi'     => $data['isi'],
            'penulis' => $data['penulis'],
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom($artikel->tanggal ?? now()),
        ];
        // slug sengaja tidak diubah supaya link artikel yang sudah dibagikan tidak rusak

        if ($request->hasFile('foto')) {
            if ($artikel->foto) {
                Storage::disk('assets_img')->delete($artikel->foto);
            }
            $payload['foto'] = $request->file('foto')->store('artikel', 'assets_img');
        }

        $artikel->update($payload);

        return redirect()->back()->with('success', 'Artikel berhasil diperbarui!');
    }

    // Hapus artikel
    public function destroy($id)
    {
        $artikel = Artikel::findOrFail($id);

        if ($artikel->foto) {
            Storage::disk('assets_img')->delete($artikel->foto);
        }
        $artikel->delete();

        return redirect()->back()->with('success', 'Artikel berhasil dihapus!');
    }

    private function rules(bool $isCreate): array
    {
        return [
            'judul'   => 'required|string|max:255',
            'isi'     => 'required|string',
            'penulis' => 'required|string|max:100',
            'tanggal' => 'required|date',
            'foto'    => ($isCreate ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg,webp|max:4096',
        ];
    }

    // Buat slug dari judul, tambahkan angka kalau sudah dipakai
    private function uniqueSlug(string $judul): string
    {
        $base = Str::slug($judul) ?: 'artikel';
        $slug = $base;
        $i = 2;

        while (Artikel::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
