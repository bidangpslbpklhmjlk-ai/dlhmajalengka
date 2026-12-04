<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PermohonanPenyuluhan extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'permohonan_penyuluhan';

    protected $fillable = [
        'nama_pemohon',
        'nama_instansi',
        'alamat',
        'no_hp',
        'email',
        'tujuan_tema',
        'lokasi_kegiatan',
        'jumlah_peserta',
        'tanggal_usulan',
        'jam_usulan',
        'file_surat_permohonan',
        'status',
    ];
}
