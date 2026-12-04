<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PendampinganTPS3R extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'pendampingan_tps_3R';

    protected $fillable = [
        'nama_pemohon',
        'email',
        'no_hp',
        'alamat',
        'file_surat_permohonan',
        'foto_ktp',
        'status',
    ];
}
   