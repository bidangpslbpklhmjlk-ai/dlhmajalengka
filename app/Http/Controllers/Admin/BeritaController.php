<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BeritaController extends Controller
{
    // Tampilkan daftar berita di panel admin
    public function index()
    {
        $beritas = Berita::orderBy('tanggal', 'desc')->paginate(10);

        return view('Admin.berita', compact('beritas'));
    }

    // Simpan berita baru
    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        Berita::create([
            'judul'   => $data['judul'],
            'slug'    => $this->uniqueSlug($data['judul']),
            'isi'     => $data['isi'],
            'penulis' => $data['penulis'],
            // tanggal dari form + jam saat ini, supaya berita di hari yang sama tetap berurutan
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom(now()),
            'foto'    => $request->file('foto')->store('berita', 'assets_img'),
            'views'   => 0,
        ]);

        return redirect()->route('admin.berita')->with('success', 'Berita berhasil dipublikasikan!');
    }

    // Simpan perubahan berita
    public function update(Request $request, $id)
    {
        $berita = Berita::findOrFail($id);
        $data = $request->validate($this->rules(false));

        $payload = [
            'judul'   => $data['judul'],
            'isi'     => $data['isi'],
            'penulis' => $data['penulis'],
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom($berita->tanggal ?? now()),
        ];
        // slug sengaja tidak diubah supaya link berita yang sudah dibagikan tidak rusak

        if ($request->hasFile('foto')) {
            if ($berita->foto) {
                Storage::disk('assets_img')->delete($berita->foto);
            }
            $payload['foto'] = $request->file('foto')->store('berita', 'assets_img');
        }

        $berita->update($payload);

        return redirect()->back()->with('success', 'Berita berhasil diperbarui!');
    }

    // Hapus berita
    public function destroy($id)
    {
        $berita = Berita::findOrFail($id);

        if ($berita->foto) {
            Storage::disk('assets_img')->delete($berita->foto);
        }
        $berita->delete();

        return redirect()->back()->with('success', 'Berita berhasil dihapus!');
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
        $base = Str::slug($judul) ?: 'berita';
        $slug = $base;
        $i = 2;

        while (Berita::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
