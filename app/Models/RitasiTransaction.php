<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Baris transaksi ritasi yang menyimpan snapshot truk, jumlah rit, tonase, dan sumber.
 */
class RitasiTransaction extends Model
{
    /** @var string */
    protected $table = 'ritasi_transactions';

    /** @var list<string> */
    protected $fillable = [
        'period_id', 'truck_id', 'nopol_snapshot', 'sopir_snapshot', 'rit', 'tonase', 'user_id',
    ];

    /**
     * Cast atribut model ke tipe native.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_id' => 'integer',
            'truck_id' => 'integer',
            'user_id' => 'integer',
            'rit' => 'integer',
            'tonase' => 'decimal:2',
        ];
    }

    /**
     * Ambil periode pemilik transaksi ini.
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class, 'period_id');
    }

    /**
     * Ambil pengguna pemilik transaksi ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Ambil truk yang direferensikan transaksi ini.
     *
     * truck_id nullable (FK SET NULL); withDefault menjaga akses $tx->truck tetap aman saat relasi truck kosong.
     */
    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class, 'truck_id')->withDefault();
    }

    /**
     * Ambil sumber sampah yang tercatat pada transaksi ini.
     */
    public function sources(): HasMany
    {
        return $this->hasMany(RitasiSource::class, 'transaction_id');
    }
}
