<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Rute extends Model
{
    protected $table = 'rute';

    protected $fillable = [
        'id',
        'kodeRute',
        'namaRute',
        'armadaAssigned',
        'jadwal',
        'estimasiJarak',
        'estimasiMenit',
        'warnaJalur',
        'tpsIds',
    ];
}
