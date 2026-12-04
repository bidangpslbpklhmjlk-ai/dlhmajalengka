<?php

namespace App\Models;

use App\Models\Concerns\NotifikasiLayanan;
use MongoDB\Laravel\Eloquent\Model;

class PendaftaranAdiwiyata extends Model
{
    use NotifikasiLayanan;

    protected $connection = 'mongodb';
    protected $table = 'pendaftaran_adiwiyata';

    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'jenjang',
        'kecamatan',
        'email',
        //'tanggal',
        'kontak_pic',
        'surat_usulan',
        'sk_tim',
        'file_surat_usulan',
        'file_sk_tim',
        'status',
    ];
}