<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model master kategori truk dengan urutan dan faktor tonase.
 */
class CategoryTruck extends Model
{
    /** @var string */
    protected $table = 'categories_truck';

    // Tabel ini hanya punya kolom created_at (tanpa updated_at) sesuai db_ritasi.
    const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['name', 'priority_order', 'tonase_factor'];

    /**
     * Cast atribut model ke tipe native.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority_order' => 'integer',
            'tonase_factor' => 'decimal:2',
        ];
    }

    /**
     * Ambil daftar truk yang termasuk kategori ini.
     */
    public function trucks(): HasMany
    {
        return $this->hasMany(Truck::class, 'category_id');
    }
}
