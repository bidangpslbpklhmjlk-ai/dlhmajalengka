<?php

namespace App\Http\Controllers;

use App\Models\PengelolaanBankSampah;
use Illuminate\Http\Request;

class PengelolaanBankSampahController extends Controller
{
    // Halaman form permohonan (publik)
    public function form()
    {
        return view('Client.pengelolaan-bank-sampah-form');
    }
 
    // Simpan permohonan
    public function store(Request $request)
    {
        $request->validate([
            'nama_pemohon'          => 'required|string|max:255',
            'no_hp'                 => 'required|numeric|digits_between:8,15',
            'email'                 => ['required', 'string', 'email', 'max:255'], // unique:users dihapus agar publik bisa isi
            'alamat'                => 'required|string|max:255',
            'file_surat_permohonan' => 'required|mimes:pdf|max:5120', // Maksimal 5MB
            'foto_ktp'              => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
        ], 
        [
            'file_surat_permohonan.mimes'    => 'Surat Permohonan harus berupa file PDF.',
            'foto_ktp.max'                   => 'Ukuran foto ktp maksimal 2 MB.',
         ]);

        // 1. Upload File Surat Permohonan (PDF)
        $pathSurat = $request->file('file_surat_permohonan')->store('pendampingan_tps3r/surat_permohonan', 'public');
        $pathFotoKtp = $request->file('foto_ktp')->store('foto_ktp', 'public');

        // 5. Simpan ke Database
        PengelolaanBankSampah::create([
            'nama_pemohon'          => $request->nama_pemohon,
            'no_hp'                 => $request->no_hp,
            'email'                 => $request->email,
            'alamat'                => $request->alamat, 
            'file_surat_permohonan' => $pathSurat,
            'foto_ktp'              => $pathFotoKtp, // Ditambahkan agarhg
            'status'                => 'Pending',
        ]);

        return redirect()->back()->with('success', 'Permohonan Penebangan/Pemangkasan Pohon berhasil dikirim dan akan diverifikasi oleh Admin!');
    }
}