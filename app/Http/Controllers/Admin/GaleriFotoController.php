<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GaleriFoto;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriFotoController extends Controller
{
    public function index()
    {
        $fotos = GaleriFoto::orderBy('tanggal', 'desc')->paginate(10);

        return view('Admin.galeri-foto', compact('fotos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));

        GaleriFoto::create([
            'judul'   => $data['judul'],
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom(now()),
            'foto'    => $request->file('foto')->store('galeri/foto', 'assets_img'),
        ]);

        return redirect()->route('admin.galeri.foto.index')->with('success', 'Foto berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $foto = GaleriFoto::findOrFail($id);
        $data = $request->validate($this->rules(false));

        $payload = [
            'judul'   => $data['judul'],
            'tanggal' => Carbon::parse($data['tanggal'])->setTimeFrom($foto->tanggal ?? now()),
        ];

        if ($request->hasFile('foto')) {
            if ($foto->foto) {
                Storage::disk('assets_img')->delete($foto->foto);
            }
            $payload['foto'] = $request->file('foto')->store('galeri/foto', 'assets_img');
        }

        $foto->update($payload);

        return redirect()->back()->with('success', 'Foto berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $foto = GaleriFoto::findOrFail($id);

        if ($foto->foto) {
            Storage::disk('assets_img')->delete($foto->foto);
        }
        $foto->delete();

        return redirect()->back()->with('success', 'Foto berhasil dihapus!');
    }

    private function rules(bool $isCreate): array
    {
        return [
            'judul'   => 'required|string|max:255',
            'tanggal' => 'required|date',
            'foto'    => ($isCreate ? 'required' : 'nullable') . '|image|mimes:jpeg,png,jpg,webp|max:5120',
        ];
    }
}
