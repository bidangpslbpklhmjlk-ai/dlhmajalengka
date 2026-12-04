<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PermohonanPenebangan extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'permohonan_penebangan';

    protected $fillable = [
        'nama_pemohon',
        'no_hp',
        'email',
        'lokasi_pohon',
        'jumlah_pohon',
        'jenis_pohon',
        'alasan_penebangan',
        'foto_ktp',
        'foto_kondisi_pohon',
        'denah_lokasi_pohon',
        'tanggal_usulan',
        'jam_usulan',
        'file_surat_permohonan',
        'status',
    ];
}
