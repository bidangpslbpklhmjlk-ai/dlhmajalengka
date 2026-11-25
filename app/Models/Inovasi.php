<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use MongoDB\Laravel\Eloquent\Model;

class Inovasi extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'inovasi';

    protected $fillable = [
        'judul',
        'slug',
        'isi',
        'foto',
        'tanggal',
        'views',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'views'   => 'integer',
        ];
    }

    // URL foto inovasi (disimpan di public/assets/img/inovasi)
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto
            ? asset('assets/img/' . $this->foto)
            : asset('assets/img/logoMJL.png'));
    }
}
