<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Berita extends Model
{
    protected $connection = 'mongodb';

    // Package mongodb/laravel-mongodb v5 membaca $table (bukan $collection)
    protected $table = 'berita';

    protected $fillable = [
        'judul',
        'slug',
        'isi',
        'foto',
        'penulis',
        'tanggal',
        'views',
    ];

    protected $casts = [
        'tanggal' => 'datetime',
        'views'   => 'integer',
    ];

    /**
     * Alamat gambar berita. Foto disimpan di public/assets/img/berita/.
     * Kalau belum ada foto, dipakai logo sebagai pengganti.
     */
    public function getFotoUrlAttribute(): string
    {
        return $this->foto
            ? asset('assets/img/' . $this->foto)
            : asset('assets/img/logoMJL.png');
    }
}
