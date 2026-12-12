<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Industri extends Model
{
    protected $table = 'industri';

    protected $guarded = ['id'];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function laporan(): HasMany
    {
        return $this->hasMany(NeracaSampahLaporan::class, 'industri_id');
    }

    public function sektor(): BelongsTo
    {
        return $this->belongsTo(SektorIndustri::class, 'sektor_industri_id');
    }

    public function jenisIndustri(): BelongsTo
    {
        return $this->belongsTo(JenisIndustri::class, 'jenis_industri_id');
    }

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class, 'jenis_dokumen_id');
    }
}