<?php
namespace App\Http\Controllers;

use App\Models\TenagaKebersihan;
use Illuminate\Http\Request;

Class TenagaKebersihanController extends Controller {
        // Menampilkan Halaman Form Client
        public function formTenagaKebersihan()
        {
            return view('Client.tenaga-kebersihan-form');
        }

        // Memproses Pengiriman Form & Upload File PDF
        public function storeTenagaKebersihan(Request $request)
        {
            $request->validate([
                'nama_pemohon'          => 'required|string|max:255',
                'no_hp'                 => 'required|numeric|digits_between:8,15',
                'email'                 => ['required', 'string', 'email', 'max:255'],
                'alamat'                => 'required|string|max:500',
                'surat_permohonan'      => 'required|mimes:pdf|max:5120', // Maksimal 5MB
            ], [
                'surat_permohonan.mimes' => 'Surat Permohonan Harus format PDF.',
            ]);

            // Upload File PDF ke Storage Public
            $pathSuratPermohonan = $request->file('surat_permohonan')->store('Pengangkutan-Sampah/surat_permohonan', 'public');
            // Simpan ke MongoDB
            TenagaKebersihan::create([
                'nama_pemohon'              => $request->nama_pemohon,
                'no_hp'             => $request->no_hp,
                'email'             => $request->email,
                'alamat'            => $request->alamat,
                'surat_permohonan'  => $pathSuratPermohonan,
                'status'            => 'Pending',
            ]);

            return redirect()->back()->with('success', 'Formulir Permintaan Dukungan Tenaga Kebersihan berhasil dikirim dan akan diverifikasi oleh Admin!');
        }
}