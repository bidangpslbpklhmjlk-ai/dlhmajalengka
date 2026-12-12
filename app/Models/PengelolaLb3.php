<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PengelolaLb3 extends Model
{
    protected $table = 'pengelola_lb3';

    protected $guarded = ['id'];

    public function transaksi(): HasMany
    {
        return $this->hasMany(Lb3Transaksi::class, 'pengelola_id');
    }
}