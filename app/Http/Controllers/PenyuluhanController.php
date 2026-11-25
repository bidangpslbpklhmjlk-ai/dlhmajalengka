<?php

namespace App\Http\Controllers;

use App\Models\PermohonanPenyuluhan;
use Illuminate\Http\Request;

class PenyuluhanController extends Controller
{
    // Halaman form permohonan (publik)
    public function form()
    {
        return view('Client.penyuluhan-form');
    }

    // Simpan permohonan
    public function store(Request $request)
    {
        $request->validate([
            'nama_pemohon'          => 'required|string|max:255',
            'nama_instansi'         => 'required|string|max:255',
            'alamat'                => 'required|string|max:500',
            'no_hp'                 => 'required|numeric|digits_between:8,15',
            'email'                 => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'tujuan_tema'           => 'required|string|max:500',
            'lokasi_kegiatan'       => 'required|string|max:255',
            'jumlah_peserta'        => 'required|integer|min:1|max:100000',
            'tanggal_usulan'        => 'required|date|after_or_equal:today',
            'jam_usulan'            => 'required|date_format:H:i',
            'file_surat_permohonan' => 'required|mimes:pdf|max:5120', // Maksimal 5MB
        ], [
            'file_surat_permohonan.mimes'    => 'Surat Permohonan harus berupa file PDF.',
            'file_surat_permohonan.max'      => 'Ukuran Surat Permohonan maksimal 5 MB.',
            'tanggal_usulan.after_or_equal'  => 'Tanggal usulan tidak boleh sebelum hari ini.',
        ]);

        $path = $request->file('file_surat_permohonan')->store('penyuluhan/surat_permohonan', 'public');

        PermohonanPenyuluhan::create([
            'nama_pemohon'          => $request->nama_pemohon,
            'nama_instansi'         => $request->nama_instansi,
            'alamat'                => $request->alamat,
            'no_hp'                 => $request->no_hp,
            'email'                 => $request->email,
            'tujuan_tema'           => $request->tujuan_tema,
            'lokasi_kegiatan'       => $request->lokasi_kegiatan,
            'jumlah_peserta'        => (int) $request->jumlah_peserta,
            'tanggal_usulan'        => $request->tanggal_usulan,
            'jam_usulan'            => $request->jam_usulan,
            'file_surat_permohonan' => $path,
            'status'                => 'Pending',
        ]);

        return redirect()->back()->with('success', 'Permohonan penyuluhan berhasil dikirim dan akan diverifikasi oleh Admin!');
    }
}
