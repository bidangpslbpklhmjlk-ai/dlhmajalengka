<?php
namespace App\Http\Controllers;

use App\Models\PendaftaranAdiwiyata;
use Illuminate\Http\Request;

Class AdiwiyataController extends Controller {
        // Menampilkan Halaman Form Client
        public function formAdiwiyata()
        {
            return view('Client.adiwiyata-form');
        }

        // Memproses Pengiriman Form & Upload File PDF
        public function storeAdiwiyata(Request $request)
        {
            $request->validate([
                'nama_sekolah'      => 'required|string|max:255',
                'npsn'              => 'required|numeric',
                'jenjang'           => 'required|in:SD/MI,SMP/MTs,SMA/SMK/MA',
                'kecamatan'         => 'required|string|max:255',
                'email'             => 'required|email|max:255',
                'kontak_pic'        => 'required|numeric',
                //'tanggal_daftar'    => 'required|date|before_or_equal:today',
                'file_surat_usulan' => 'required|mimes:pdf|max:5120', // Maksimal 5MB
                'file_sk_tim'       => 'required|mimes:pdf|max:5120', // Maksimal 5MB
            ], [
                'file_surat_usulan.mimes' => 'Surat Usulan harus berupa file PDF.',
                'file_sk_tim.mimes'       => 'SK Tim Adiwiyata harus berupa file PDF.',
            ]);

            // Upload File PDF ke Storage Public
            $pathSuratUsulan = $request->file('file_surat_usulan')->store('adiwiyata/surat_usulan', 'public');
            $pathSkTim       = $request->file('file_sk_tim')->store('adiwiyata/sk_tim', 'public');

            // Simpan ke MongoDB
            PendaftaranAdiwiyata::create([
                'nama_sekolah'      => $request->nama_sekolah,
                'npsn'              => $request->npsn,
                'jenjang'           => $request->jenjang,
                'kecamatan'         => $request->kecamatan,
                'email'             => $request->email,
                'kontak_pic'        => $request->kontak_pic,
                //'tanggal_daftar'    => $request->tanggal_daftar,
                'file_surat_usulan' => $pathSuratUsulan,
                'file_sk_tim'       => $pathSkTim,
                'status'            => 'Pending',
            ]);

            return redirect()->back()->with('success', 'Formulir Adiwiyata berhasil dikirim dan akan diverifikasi oleh Admin!');
        }
}