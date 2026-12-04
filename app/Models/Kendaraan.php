<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Kendaraan extends Model
{
    protected $table = 'kendaraan';

    protected $fillable = [
        'id',
        'kodeKendaraan',
        'noPolisi',
        'jenisKendaraan',
        'merkKendaraan',
    ];
}
