<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use MongoDB\Laravel\Eloquent\Model;

class GaleriVideo extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'galeri_video';

    // sumber: 'lokal' (file diunggah) atau 'youtube' (link YouTube)
    protected $fillable = [
        'judul',
        'sumber',
        'file',
        'youtube_id',
        'thumbnail',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    public function isYoutube(): bool
    {
        return $this->sumber === 'youtube';
    }

    // Gambar sampul: thumbnail unggahan, atau sampul otomatis dari YouTube
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->thumbnail) {
                return asset('assets/img/' . $this->thumbnail);
            }
            if ($this->youtube_id) {
                return 'https://img.youtube.com/vi/' . $this->youtube_id . '/hqdefault.jpg';
            }
            return asset('assets/img/logoMJL.png');
        });
    }

    // URL file video untuk sumber 'lokal'
    protected function fileUrl(): Attribute
    {
        return Attribute::get(fn () => $this->file ? asset('assets/img/' . $this->file) : null);
    }
}
