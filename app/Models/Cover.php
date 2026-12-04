<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Cover extends Model
{
    protected $table = 'cover';

    protected $fillable = [
        'id',
        'gangguanId',
        'ruteId',
        'pengganti',
        'catatan',
        'tanggal',
    ];
}
