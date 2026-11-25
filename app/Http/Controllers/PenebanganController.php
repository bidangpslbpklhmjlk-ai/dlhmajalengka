<?php

namespace App\Http\Controllers;

use App\Models\PermohonanPenebangan;
use Illuminate\Http\Request;

class PenebanganController extends Controller
{
    // Halaman form permohonan (publik)
    public function form()
    {
        return view('Client.penebangan-form');
    }
 
    // Simpan permohonan
    public function store(Request $request)
    {
        $request->validate([
            'nama_pemohon'          => 'required|string|max:255',
            'no_hp'                 => 'required|numeric|digits_between:8,15',
            'email'                 => ['required', 'string', 'email', 'max:255'], // unique:users dihapus agar publik bisa isi
            'lokasi_pohon'          => 'required|string|max:500',
            'jumlah_pohon'          => 'required|integer|min:1|max:100000',
            'jenis_pohon'           => 'required|string|max:255',
            'alasan_penebangan'     => 'required|string|max:255',
            'foto_ktp'              => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
            'foto_kondisi_pohon'    => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
            'denah_lokasi_pohon'    => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maks 2MB
            'tanggal_usulan'        => 'required|date|after_or_equal:today',
            'jam_usulan'            => 'required|date_format:H:i',
            'file_surat_permohonan' => 'required|mimes:pdf|max:5120', // Maksimal 5MB
        ], [
            'file_surat_permohonan.mimes'    => 'Surat Permohonan harus berupa file PDF.',
            'tanggal_usulan.after_or_equal'  => 'Tanggal usulan tidak boleh sebelum hari ini.',
            'foto_ktp.max'                   => 'Ukuran foto ktp maksimal 2 MB.',
            'foto_kondisi_pohon.max'         => 'Ukuran foto kondisi pohon maksimal 2 MB.',
            'denah_lokasi_pohon.max'         => 'Ukuran denah lokasi maksimal 2 MB.',
        ]);

        // 1. Upload File Surat Permohonan (PDF)
        $pathSurat = $request->file('file_surat_permohonan')->store('penyuluhan/surat_permohonan', 'public');

        // 2. Upload foto ktp
           $pathFotoKtp = $request->file('foto_ktp')->store('penyuluhan/foto_kondisi', 'public');
        
        // 3. Upload Foto Kondisi Pohon
        $pathFotoKondisi = $request->file('foto_kondisi_pohon')->store('penyuluhan/foto_kondisi', 'public');

        // 4. Upload Denah Lokasi Pohon
        $pathDenah = $request->file('denah_lokasi_pohon')->store('penyuluhan/denah_lokasi', 'public');

        // 5. Simpan ke Database
        PermohonanPenebangan::create([
            'nama_pemohon'          => $request->nama_pemohon,
            'no_hp'                 => $request->no_hp,
            'email'                 => $request->email,
            'lokasi_pohon'          => $request->lokasi_pohon,
            'jumlah_pohon'          => (int) $request->jumlah_pohon, // Diperbaiki dari jumlah_peserta
            'jenis_pohon'           => $request->jenis_pohon,
            'alasan_penebangan'     => $request->alasan_penebangan,
            'foto_ktp'    => $pathFotoKtp, // Ditambahkan agar tersimpan
            'foto_kondisi_pohon'    => $pathFotoKondisi, // Ditambahkan agar tersimpan
            'denah_lokasi_pohon'    => $pathDenah, 
            'tanggal_usulan'        => $request->tanggal_usulan,
            'jam_usulan'            => $request->jam_usulan,
            'file_surat_permohonan' => $pathSurat,
            'status'                => 'Pending',
        ]);

        return redirect()->back()->with('success', 'Permohonan Penebangan/Pemangkasan Pohon berhasil dikirim dan akan diverifikasi oleh Admin!');
    }
}