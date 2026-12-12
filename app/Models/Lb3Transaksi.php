<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lb3Transaksi extends Model
{
    protected $table = 'lb3_transaksi';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal'   => 'date',
        'jumlah_kg' => 'float',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Lb3Laporan::class, 'laporan_id');
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisLimbahB3::class, 'jenis_limbah_id');
    }

    public function pengelola(): BelongsTo
    {
        return $this->belongsTo(PengelolaLb3::class, 'pengelola_id');
    }
}