<?php

namespace App\Http\Controllers;

use App\Models\PenerbitanSLO_MutuAir;
use Illuminate\Http\Request;

class SLOMutuAir_Controller extends Controller
{
    // Halaman form permohonan (publik)
    public function form()
    {
        return view('Client.slo-mutu-air-form');
    }

    // Simpan permohonan
    public function store(Request $request)
    {
        $rules = [
            'nama_pemohon'          => 'required|string|max:255',
            'nama_usaha_instansi'   => 'required|string|max:255',
            'email'                 => ['required', 'string', 'email', 'max:255'],    
            'no_hp'        => 'required|numeric|digits_between:8,15',
            'alamat'                => 'required|string|max:500',
        ];
        $pesan = [];

        foreach (PenerbitanSLO_MutuAir::BERKAS as $b) {
            $rules[$b['field']] = 'required|file|mimes:pdf|max:10240'; // PDF, maks. 10 MB
            $pesan[$b['field'] . '.mimes'] = $b['label'] . ' harus berformat PDF.';
            $pesan[$b['field'] . '.max']   = 'Ukuran ' . $b['label'] . ' maksimal 10 MB.';
        }

        $request->validate($rules, $pesan);

        // Berkas disimpan di disk privat (storage/app/private); hanya admin yang bisa membukanya.
        $data = $request->only(['nama_pemohon', 'email', 'no_hp']);
        foreach (PenerbitanSLO_MutuAir::BERKAS as $b) {
            $data[$b['field']] = $request->file($b['field'])->store('slo-ipal/' . $b['dir'], 'local');
        }
        $data['status'] = 'Pending';

        PenerbitanSLO_MutuAir::create($data);

        return redirect()->back()->with('success', 'Permohonan SLO IPAL berhasil dikirim dan akan diverifikasi oleh Admin!');
    }
}
