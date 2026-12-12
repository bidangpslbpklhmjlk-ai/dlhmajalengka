<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisLimbahB3 extends Model
{
    protected $table = 'jenis_limbah_b3';

    protected $guarded = ['id'];

    public function transaksi(): HasMany
    {
        return $this->hasMany(Lb3Transaksi::class, 'jenis_limbah_id');
    }

    public function saldoAwal(): HasMany
    {
        return $this->hasMany(Lb3SaldoAwal::class, 'jenis_limbah_id');
    }

    /** "A337-1 · Limbah medis" atau nama saja kalau kode kosong */
    public function getLabelAttribute(): string
    {
        return $this->kode ? $this->kode . ' · ' . $this->nama : $this->nama;
    }
}