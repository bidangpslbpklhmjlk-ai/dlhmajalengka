<?php

namespace App\Http\Controllers;

use App\Models\PermohonanUklUpl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UklUplController extends Controller
{
    // Form baru (publik)
    public function form()
    {
        return view('Client.permohonan-ukl-upl-form', ['draft' => null]);
    }

    // Lanjutkan draf lewat tautan rahasia
    public function draft(string $token)
    {
        $draft = PermohonanUklUpl::where('draft_token', $token)->where('status', 'Draf')->firstOrFail();

        return view('Client.permohonan-ukl-upl-form', ['draft' => $draft]);
    }

    // "Simpan Draf" (aksi=draf) atau "Kirim Permohonan" (aksi=kirim)
    public function store(Request $request)
    {
        $kirim = $request->input('aksi') === 'kirim';

        // Muat draf yang sedang dilanjutkan (jika ada)
        $draft = null;
        if ($request->filled('draft_token')) {
            $draft = PermohonanUklUpl::where('draft_token', $request->draft_token)->where('status', 'Draf')->first();
            if (! $draft) {
                return redirect()->route('client.permohonan-ukl-upl.form')
                    ->withErrors(['draft' => 'Draf tidak ditemukan atau permohonan sudah dikirim.']);
            }
        }

        // Draf: semua isian boleh kosong, tetapi bila diisi formatnya tetap dicek.
        $wajib = $kirim ? 'required' : 'nullable';

        $rules = [
            'nama_penanggung_jawab' => [$wajib, 'string', 'max:255'],
            'email'                 => [$wajib, 'email', 'max:255'],
            'no_hp'                 => [$wajib, 'numeric', 'digits_between:8,15'],
            'nama_kegiatan'         => [$wajib, 'string', 'max:255'],
            'alamat_lokasi'         => [$wajib, 'string', 'max:500'],
            'nomor_nib'             => [$wajib, 'digits:13'],
            'setuju'                => $kirim ? ['accepted'] : ['nullable'],
        ];

        $pesan = [
            'nomor_nib.digits' => 'Nomor NIB harus 13 digit angka.',
            'setuju.accepted'  => 'Anda harus menyetujui pernyataan keabsahan data sebelum mengirim.',
        ];

        foreach (PermohonanUklUpl::BERKAS as $b) {
            $sudahAda = $draft && $draft->{$b['field']};
            $f        = $b['field'];
            $mb       = $b['max'] / 1024;

            if (! empty($b['multiple'])) {
                // Banyak PDF dalam satu kolom
                $rules[$f] = [($kirim && $b['wajib'] && ! $sudahAda) ? 'required' : 'nullable', 'array', 'max:' . $b['maks_berkas']];
                $rules[$f . '.*'] = ['file', 'mimes:pdf', 'max:' . $b['max']];
                $pesan[$f . '.required']   = $b['label'] . ' wajib diunggah (minimal 1 berkas PDF).';
                $pesan[$f . '.max']        = 'Maksimal ' . $b['maks_berkas'] . ' berkas pada ' . $b['label'] . '.';
                $pesan[$f . '.*.mimes']    = 'Semua berkas pada ' . $b['label'] . ' harus berformat PDF.';
                $pesan[$f . '.*.max']      = 'Setiap berkas pada ' . $b['label'] . ' maksimal ' . $mb . ' MB.';
                $pesan[$f . '.*.uploaded'] = 'Salah satu berkas gagal diunggah. Periksa ukuran berkas (maksimal ' . $mb . ' MB per berkas).';
                continue;
            }

            $rules[$f] = [
                ($kirim && $b['wajib'] && ! $sudahAda) ? 'required' : 'nullable',
                'file', 'mimes:pdf', 'max:' . $b['max'],
            ];
            $pesan[$f . '.mimes'] = $b['label'] . ' harus berformat PDF.';
            $pesan[$f . '.max']   = $b['label'] . ' maksimal ' . $mb . ' MB.';
        }

        $request->validate($rules, $pesan);

        $data = $request->only([
            'nama_penanggung_jawab', 'email', 'no_hp', 'nama_kegiatan', 'alamat_lokasi', 'nomor_nib',
        ]);

        // Berkas disimpan di disk privat (storage/app/private); hanya admin yang bisa membukanya.
        // Berkas baru menggantikan berkas lama di draf.
        foreach (PermohonanUklUpl::BERKAS as $b) {
            $f = $b['field'];
            if (! $request->hasFile($f)) {
                continue;
            }

            if (! empty($b['multiple'])) {
                // Memilih berkas lagi mengganti seluruh berkas lama di draf.
                foreach (($draft?->{$f}) ?? [] as $lama) {
                    Storage::disk('local')->delete($lama['path'] ?? '');
                }
                $tersimpan = [];
                foreach ($request->file($f) as $berkas) {
                    $tersimpan[] = [
                        'path' => $berkas->store('ukl-upl/' . $b['dir'], 'local'),
                        'nama' => Str::limit($berkas->getClientOriginalName(), 150, ''),
                    ];
                }
                $data[$f] = $tersimpan;
                continue;
            }

            if ($draft && $draft->{$f}) {
                Storage::disk('local')->delete($draft->{$f});
            }
            $data[$f] = $request->file($f)->store('ukl-upl/' . $b['dir'], 'local');
        }

        if ($kirim) {
            $data['status']           = 'Pending';
            $data['draft_token']      = null;
            $data['pernyataan_benar'] = true;
            $data['tanggal_kirim']    = now();
        } else {
            $data['status']      = 'Draf';
            $data['draft_token'] = $draft->draft_token ?? Str::random(40);
        }

        if ($draft) {
            $draft->update($data);
            $item = $draft;
        } else {
            $item = PermohonanUklUpl::create($data);
        }

        if ($kirim) {
            return redirect()->route('client.permohonan-ukl-upl.form')
                ->with('success', 'Permohonan Pemeriksaan UKL-UPL berhasil dikirim dan akan diperiksa oleh verifikator DLH.');
        }

        $link = route('client.permohonan-ukl-upl.draft', $item->draft_token);

        return redirect($link)
            ->with('success', 'Draf tersimpan. Simpan tautan di bawah ini untuk melanjutkan pengisian nanti.')
            ->with('draft_link', $link);
    }
}
