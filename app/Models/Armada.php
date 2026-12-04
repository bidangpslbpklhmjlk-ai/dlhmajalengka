<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Armada extends Model
{
    protected $table = 'armada';

    protected $fillable = [
        'id',
        'namaArmada',
        'noPolisi',
        'jenisTruk',
        'namaSopir',
        'kontakSopir',
        'foto',
    ];
}
