<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model master truk bersama yang dipakai transaksi ritasi operasional.
 *
 * Master armada bersifat global (shared): tidak memiliki user_id dan dipakai
 * bersama oleh seluruh pengguna. Data operasional (transaksi) yang menunjuk
 * ke sini tetap memiliki user_id masing-masing.
 */
class Truck extends Model
{
    /** @var string */
    protected $table = 'trucks';

    /** @var list<string> */
    protected $fillable = ['category_id', 'nopol', 'sopir', 'is_active'];

    /**
     * Cast atribut model ke tipe native.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Ambil kategori truk.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryTruck::class, 'category_id');
    }

    /**
     * Ambil transaksi yang mereferensikan truk ini.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(RitasiTransaction::class, 'truck_id');
    }
}
