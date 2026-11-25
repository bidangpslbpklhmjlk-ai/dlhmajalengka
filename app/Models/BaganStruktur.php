<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class BaganStruktur extends Model
{
    protected $connection = 'mongodb';

    // Package mongodb/laravel-mongodb v5 membaca $table, bukan $collection
    protected $table = 'bagan';

    protected $fillable = [
        'name',
        'nip',
        'position',
        'category',
        'parent_id',   // dipakai hanya oleh kategori fungsional_bidang
        'photo',
        'order',
    ];

    /**
     * Kategori posisi pada bagan (key => label di panel admin).
     */
    public const CATEGORIES = [
        'leader'            => 'Kepala Dinas (Pimpinan Utama)',
        'fungsional_dinas'  => 'Kelompok Jabatan Fungsional (langsung di bawah Kepala Dinas)',
        'sekretaris'        => 'Sekretaris',
        'sekretariat'       => 'Staf Sekretariat (Kasubag / Fungsional di bawah Sekretaris)',
        'bidang'            => 'Kepala Bidang',
        'fungsional_bidang' => 'Fungsional di bawah Bidang',
    ];
}
