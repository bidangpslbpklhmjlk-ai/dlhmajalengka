<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model sumber sampah yang terhubung ke transaksi ritasi.
 */
class RitasiSource extends Model
{
    /** @var string */
    protected $table = 'ritasi_sources';

    // Tabel ini tidak memiliki kolom timestamp sama sekali.
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['transaction_id', 'source_name', 'source_order', 'user_id'];

    /**
     * Cast atribut model ke tipe native.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_id' => 'integer',
            'user_id' => 'integer',
            'source_order' => 'integer',
        ];
    }

    /**
     * Ambil transaksi ritasi induk.
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(RitasiTransaction::class, 'transaction_id');
    }
}
