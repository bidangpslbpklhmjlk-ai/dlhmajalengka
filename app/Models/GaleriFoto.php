<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use MongoDB\Laravel\Eloquent\Model;

class GaleriFoto extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'galeri_foto';

    protected $fillable = [
        'judul',
        'foto',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    // URL foto (disimpan di public/assets/img/galeri/foto)
    protected function fotoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->foto
            ? asset('assets/img/' . $this->foto)
            : asset('assets/img/logoMJL.png'));
    }
}
