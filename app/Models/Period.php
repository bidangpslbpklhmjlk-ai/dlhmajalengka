<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model periode ritasi harian milik user.
 */
class Period extends Model
{
    /** @var string */
    protected $table = 'periods';

    // Tabel periods tidak punya created_at — pasangannya adalah saved_at & updated_at.
    const CREATED_AT = 'saved_at';

    const UPDATED_AT = 'updated_at';

    /** @var list<string> */
    protected $fillable = ['title', 'date_key', 'is_closed', 'user_id'];

    /**
     * Cast atribut model ke tipe native.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_key' => 'date',
            'is_closed' => 'boolean',
        ];
    }

    /**
     * Ambil transaksi ritasi yang tercatat pada periode ini.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(RitasiTransaction::class, 'period_id');
    }

    /**
     * Pemilik/petugas pencatat periode.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
