<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisIndustri extends Model
{
    protected $table = 'jenis_industri';

    protected $guarded = ['id'];

    public function sektor(): BelongsTo
    {
        return $this->belongsTo(SektorIndustri::class, 'sektor_industri_id');
    }

    public function industri(): HasMany
    {
        return $this->hasMany(Industri::class, 'jenis_industri_id');
    }
}