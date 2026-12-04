<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Supir extends Model
{
    protected $table = 'supir';

    protected $fillable = [
        'id',
        'namaLengkap',
        'umur',
        'alamat',
        'noHp',
        'email',
        'foto',
    ];
}
