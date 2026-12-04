<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PengelolaanBankSampah extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'pengelolaan_bank_sampah';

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
   