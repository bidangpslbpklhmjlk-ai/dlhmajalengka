<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lb3SaldoAwal extends Model
{
    protected $table = 'lb3_saldo_awal';

    protected $guarded = ['id'];

    protected $casts = [
        'jumlah_kg' => 'float',
    ];

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisLimbahB3::class, 'jenis_limbah_id');
    }
}