<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class LokasiAngkut extends Model
{
    protected $table = 'lokasi_angkut';

    protected $fillable = [
        'id',
        'nama',
        'kec',
        'desa',
        'tipe',
        'coords',
        'alamat',
    ];
}
