<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PendaftaranAdiwiyata extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'pendaftaran_adiwiyata';

    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'jenjang',
        'kecamatan',
        //'tanggal',
        'kontak_pic',
        'surat_usulan',
        'sk_tim',
        'file_surat_usulan',
        'file_sk_tim',
        'status',
    ];
}