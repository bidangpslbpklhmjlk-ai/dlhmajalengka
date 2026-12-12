<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SektorIndustri extends Model
{
    protected $table = 'sektor_industri';

    protected $guarded = ['id'];

    public function jenis(): HasMany
    {
        return $this->hasMany(JenisIndustri::class, 'sektor_industri_id')->orderBy('nama');
    }

    public function industri(): HasMany
    {
        return $this->hasMany(Industri::class, 'sektor_industri_id');
    }
}