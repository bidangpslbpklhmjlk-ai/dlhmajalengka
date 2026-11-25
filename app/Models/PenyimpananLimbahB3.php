<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PenyimpananLimbahB3 extends Model{
    protected $connection = 'mongodb';
    protected $table = 'penerbitan_penyimpanan_limbah_B3';

    protected $fillable = [
        'nama_pemohon',
        'no_hp',
        'alamat',
        'surat_permohonan',
        'dokumen_teknis'

    ];
}