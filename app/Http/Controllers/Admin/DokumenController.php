<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DokumenController extends Controller
{
    private const MESSAGES = [
        'file.uploaded' => 'File gagal diunggah. Ukuran kemungkinan melebihi batas server (cek upload_max_filesize dan post_max_size di php.ini).',
        'file.max'      => 'Ukuran file maksimal 20 MB.',
        'file.mimes'    => 'Format file harus PDF',
    ];

    public function index(Request $request)
    {
        $q = trim((string) $request->q);

        $query = Dokumen::orderBy('tahun', 'desc')->orderBy('created_at', 'desc');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('judul', 'like', '%' . $q . '%')
                  ->orWhere('nomor', 'like', '%' . $q . '%');
            });
        }

        $dokumens = $query->paginate(10)->withQueryString();

        return view('Admin.dokumen', [
            'dokumens'     => $dokumens,
            'q'            => $q,
            'kategoriList' => Dokumen::KATEGORI,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true), self::MESSAGES);
        $file = $request->file('file');

        Dokumen::create([
            'judul'      => $data['judul'],
            'nomor'      => $data['nomor'] ?? null,
            'kategori'   => $data['kategori'],
            'tahun'      => (int) $data['tahun'],
            'keterangan' => $data['keterangan'] ?? null,
            'file'       => $file->store('dokumen', 'local'),
            'ekstensi'   => 'pdf',
            'ukuran'     => $file->getSize(),
            'unduhan'    => 0,
        ]);

        return redirect()->route('admin.dokumen.index')->with('success', 'Dokumen berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $dokumen = Dokumen::findOrFail($id);
        $data = $request->validate($this->rules(false), self::MESSAGES);

        $payload = [
            'judul'      => $data['judul'],
            'nomor'      => $data['nomor'] ?? null,
            'kategori'   => $data['kategori'],
            'tahun'      => (int) $data['tahun'],
            'keterangan' => $data['keterangan'] ?? null,
        ];

        if ($request->hasFile('file')) {
            $file = $request->file('file');

            if ($dokumen->file) {
                Storage::disk('local')->delete($dokumen->file);
            }

            $payload['file']     = $file->store('dokumen', 'local');
            $payload['ekstensi'] = strtolower($file->getClientOriginalExtension());
            $payload['ukuran']   = $file->getSize();
        }

        $dokumen->update($payload);

        return redirect()->back()->with('success', 'Dokumen berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $dokumen = Dokumen::findOrFail($id);

        if ($dokumen->file) {
            Storage::disk('local')->delete($dokumen->file);
        }
        $dokumen->delete();

        return redirect()->back()->with('success', 'Dokumen berhasil dihapus!');
    }

    private function rules(bool $isCreate): array
    {
        return [
            'judul'      => 'required|string|max:255',
            'nomor'      => 'nullable|string|max:100',
            'kategori'   => ['required', Rule::in(Dokumen::KATEGORI)],
            'tahun'      => 'required|integer|min:1990|max:' . (now()->year + 1),
            'keterangan' => 'nullable|string|max:500',
            'file'       => ($isCreate ? 'required' : 'nullable') . '|file|mimes:pdf|max:20480',
        ];
    }
}
