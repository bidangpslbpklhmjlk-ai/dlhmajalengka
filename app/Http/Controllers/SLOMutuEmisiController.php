<?php

namespace App\Http\Controllers;

use App\Models\PermohonanSLO_BakuEmisi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SLOMutuEmisiController extends Controller
{
    // Form baru (publik)
    public function form()
    {
        return view('Client.slo-baku-emisi-form', ['draft' => null]);
    }

    // Lanjutkan draf lewat tautan rahasia
    public function draft(string $token)
    {
        $draft =PermohonanSLO_BakuEmisi::where('draft_token', $token)->where('status', 'Draf')->firstOrFail();

        return view('Client.slo-baku-emisi-form', ['draft' => $draft]);
    }

    // "Simpan Draf" (aksi=draf) atau "Kirim Permohonan" (aksi=kirim)
    public function store(Request $request)
    {
        $kirim = $request->input('aksi') === 'kirim';

        // Muat draf yang sedang dilanjutkan (jika ada)
        $draft = null;
        if ($request->filled('draft_token')) {
            $draft =PermohonanSLO_BakuEmisi::where('draft_token', $request->draft_token)->where('status', 'Draf')->first();
            if (! $draft) {
                return redirect()->route('client.slo-baku-emisi.form')
                    ->withErrors(['draft' => 'Draf tidak ditemukan atau permohonan sudah dikirim.']);
            }
        }

        // Draf: semua isian boleh kosong, tetapi bila diisi formatnya tetap dicek.
        $wajib = $kirim ? 'required' : 'nullable';

        // Aturan bisnis: AMDAL => Kajian Teknis saja; UKL-UPL => Standar Teknis saja.
        $teknisBoleh =PermohonanSLO_BakuEmisi::TEKNIS_BY_LINGKUNGAN[$request->jenis_dokumen_lingkungan] ?? null;
        $aturanTeknis = $teknisBoleh
            ? Rule::in([$teknisBoleh])
            : Rule::in(array_values(PermohonanSLO_BakuEmisi::TEKNIS_BY_LINGKUNGAN));

        $rules = [
            'nama_penanggung_jawab' => [$wajib, 'string', 'max:255'],
            'nik'                   => [$wajib, 'digits:16'],
            'email'                 => [$wajib, 'email', 'max:255'],
            'no_hp'                 => [$wajib, 'numeric', 'digits_between:8,15'],
            'alamat_ktp'            => [$wajib, 'string', 'max:500'],
            'nama_badan_usaha'      => [$wajib, 'string', 'max:255'],
            'nomor_nib'             => [$wajib, 'digits:13'],

            'status_lahan'          => [$wajib, Rule::in(PermohonanSLO_BakuEmisi::STATUS_LAHAN)],
            'alamat_lokasi'         => [$wajib, 'string', 'max:500'],

            'jenis_dokumen_lingkungan' => [$wajib, Rule::in(array_keys(PermohonanSLO_BakuEmisi::TEKNIS_BY_LINGKUNGAN))],
            'jenis_dokumen_teknis'     => [$wajib, $aturanTeknis],

            'setuju' => $kirim ? ['accepted'] : ['nullable'],
        ];

        foreach (PermohonanSLO_BakuEmisi::BERKAS as $b) {
            $sudahAda = $draft && $draft->{$b['field']};
            $rules[$b['field']] = [
                ($kirim && ! $sudahAda) ? 'required' : 'nullable',
                'file', 'mimes:pdf', 'max:' . $b['max'],
            ];
        }

        $request->validate($rules, [
            'nik.digits'              => 'Nomor KTP harus 16 digit angka.',
            'nomor_nib.digits'        => 'Nomor NIB harus 13 digit angka.',
            'jenis_dokumen_teknis.in' => 'Jenis dokumen teknis tidak sesuai: AMDAL hanya dengan Kajian Teknis, UKL-UPL hanya dengan Standar Teknis.',
            'setuju.accepted'         => 'Anda harus menyetujui pernyataan keabsahan data sebelum mengirim.',
            '*.mimes'                 => 'Berkas harus berformat PDF.',
            'file_dokumen_teknis.max' => 'Ukuran Kajian/Standar Teknis maksimal 10 MB.',
            'file_surat_permohonan.max' => 'Ukuran Surat Permohonan maksimal 5 MB.',
            'file_ktp.max'            => 'Ukuran KTP maksimal 5 MB.',
            'file_legalitas.max'      => 'Ukuran Legalitas Badan Usaha maksimal 5 MB.',
            'file_nib.max'            => 'Ukuran NIB maksimal 5 MB.',
            'file_bukti_lahan.max'    => 'Ukuran Bukti Penguasaan Lahan maksimal 5 MB.',
            'file_dokumen_integrasi.max' => 'Ukuran Surat Pernyataan Integrasi maksimal 5 MB.',
        ]);

        $data = $request->only([
            'nama_penanggung_jawab', 'nik', 'email', 'no_hp', 'alamat_ktp',
            'nama_badan_usaha', 'nomor_nib',
            'status_lahan', 'alamat_lokasi',
            'jenis_dokumen_lingkungan', 'jenis_dokumen_teknis',
        ]);

        // Berkas disimpan di disk privat (storage/app/private); hanya admin yang bisa membukanya.
        // Berkas baru menggantikan berkas lama di draf.
        foreach (PermohonanSLO_BakuEmisi::BERKAS as $b) {
            if ($request->hasFile($b['field'])) {
                if ($draft && $draft->{$b['field']}) {
                    Storage::disk('local')->delete($draft->{$b['field']});
                }
                $data[$b['field']] = $request->file($b['field'])
                    ->store('persetujuan-teknis-slo/' . $b['dir'], 'local');
            }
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
            $item =PermohonanSLO_BakuEmisi::create($data);
        }

        if ($kirim) {
            return redirect()->route('client.slo-baku-emisi.form')
                ->with('success', 'Permohonan Persetujuan Teknis slo berhasil dikirim dan akan diperiksa oleh verifikator DLH.');
        }

        $link = route('client.slo-baku-emisi.draft', $item->draft_token);

        return redirect($link)
            ->with('success', 'Draf tersimpan. Simpan tautan di bawah ini untuk melanjutkan pengisian nanti.')
            ->with('draft_link', $link);
    }
}
