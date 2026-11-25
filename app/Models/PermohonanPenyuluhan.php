<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PermohonanPenyuluhan extends Model
{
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
