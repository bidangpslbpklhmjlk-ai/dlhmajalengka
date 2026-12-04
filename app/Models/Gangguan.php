<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Gangguan extends Model
{
    protected $table = 'gangguan';

    protected $fillable = [
        'id',
        'armada',
        'jenis',
        'kategoriPenyebab',
        'tanggal',
        'waktuMulai',
        'waktuSelesai',
        'lokasiKejadian',
        'titikTerdampak',
        'keterangan',
        'fotoBukti',
        'status',
        'selesaiTanggal',
        'statusPersetujuanCover',
    ];
}