<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\BaganStruktur;
use Illuminate\Support\Facades\Storage;

class BaganController extends Controller
{
    // Tampilkan data di panel admin
    public function index()
    {
        $bagans = BaganStruktur::orderBy('order', 'asc')->get();
        // Daftar Kepala Bidang untuk pilihan "di bawah bidang mana" pada kategori fungsional_bidang
        $bidangs = $bagans->where('category', 'bidang')->values();

        return view('Admin.bagan', compact('bagans', 'bidangs'));
    }

    private function rules(): array
    {
        return [
            'name'      => 'required|string|max:255',
            'nip'       => 'required|string|max:50',
            'position'  => 'required|string|max:255',
            'category'  => ['required', Rule::in(array_keys(BaganStruktur::CATEGORIES))],
            'parent_id' => 'nullable|required_if:category,fungsional_bidang|string',
            'photo'     => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ];
    }

    private function payload(Request $request): array
    {
        $data = $request->only(['name', 'nip', 'position', 'category', 'parent_id']);

        // parent_id hanya relevan untuk fungsional_bidang
        if ($data['category'] !== 'fungsional_bidang') {
            $data['parent_id'] = null;
        }

        return $data;
    }

    // Simpan data pejabat baru
    public function store(Request $request)
    {
        $request->validate($this->rules());

        $data = $this->payload($request);

        if ($request->hasFile('photo')) {
                $data['photo'] = $request->file('photo')->store('bagan', 'assets_img');
            }

        // Urutan default: ditaruh paling akhir
        $data['order'] = BaganStruktur::count() + 1;

        BaganStruktur::create($data);

        return redirect()->route('admin.bagan.index')->with('success', 'Data pejabat berhasil ditambahkan!');
    }

    // Perbarui data pejabat
    public function update(Request $request, $id)
    {
        $request->validate($this->rules());

        $bagan = BaganStruktur::findOrFail($id);
        $data = $this->payload($request);

       if ($request->hasFile('photo')) {
            if ($bagan->photo) {
                Storage::disk('assets_img')->delete($bagan->photo);
            }
            $data['photo'] = $request->file('photo')->store('bagan', 'assets_img');
        }

        $bagan->update($data);

        return redirect()->back()->with('success', 'Data pejabat berhasil diperbarui!');
    }

    // Hapus data pejabat
    public function destroy($id)
    {
        $bagan = BaganStruktur::findOrFail($id);

        // Jika yang dihapus adalah Kepala Bidang, lepaskan fungsional yang menempel padanya
        if ($bagan->category === 'bidang') {
            BaganStruktur::where('parent_id', (string) $bagan->_id)->update(['parent_id' => null]);
        }

        if ($bagan->photo) {
            Storage::disk('assets_img')->delete($bagan->photo);
        }
        $bagan->delete();

        return redirect()->back()->with('success', 'Data pejabat berhasil dihapus!');
    }
}
