<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Lb3Laporan extends Model
{
    public const ROMAWI = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];

    protected $table = 'lb3_laporan';

    protected $guarded = ['id'];

    public function industri(): BelongsTo
    {
        return $this->belongsTo(Industri::class, 'industri_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Lb3Transaksi::class, 'laporan_id');
    }

    public function saldoAwal(): HasMany
    {
        return $this->hasMany(Lb3SaldoAwal::class, 'laporan_id');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lb3Lampiran::class, 'laporan_id')->latest();
    }

    public function periodeMulai(): Carbon
    {
        return Carbon::create($this->tahun, ($this->triwulan - 1) * 3 + 1, 1)->startOfDay();
    }

    public function periodeSelesai(): Carbon
    {
        return $this->periodeMulai()->addMonths(3)->subDay();
    }

    /** "Triwulan III 2026" */
    public function getLabelAttribute(): string
    {
        return 'Triwulan ' . self::ROMAWI[$this->triwulan] . ' ' . $this->tahun;
    }

    /** "Juli – September 2026" */
    public function getRentangAttribute(): string
    {
        return $this->periodeMulai()->translatedFormat('F') . ' – ' . $this->periodeSelesai()->translatedFormat('F Y');
    }
}