<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisDokumen extends Model
{
    protected $table = 'jenis_dokumen';

    protected $guarded = ['id'];

    public function industri(): HasMany
    {
        return $this->hasMany(Industri::class, 'jenis_dokumen_id');
    }
}