<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use MongoDB\Laravel\Eloquent\Model;

class Artikel extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'artikel';

    protected $fillable = [
        'judul',
        'slug',
        'isi',
        'foto',
        'tanggal',
        'penulis',
        'views',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'views'   => 'integer',
        ];
    }

    // URL foto artikel (disimpan di public/assets/img/artikel)
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto
            ? asset('assets/img/' . $this->foto)
            : asset('assets/img/logoMJL.png'));
    }
}
