<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use MongoDB\Laravel\Eloquent\Model;
use Throwable;

class AdminNotifikasi extends Model
{
    protected $connection = 'mongodb';
    protected $table = 'notifikasi_admin';

    protected $fillable = [
        'bidang',
        'layanan',
        'judul',
        'pemohon',
        'email_pemohon',
        'ringkasan',
        'detail',
        'link',
        'dibaca_oleh',
    ];

    protected $casts = [
        'dibaca_oleh' => 'array',
        'detail'      => 'array',
    ];

    /** Notifikasi yang boleh dilihat oleh admin bersangkutan. */
    public function scopeUntukAdmin(Builder $query, Admin $admin): Builder
    {
        return $admin->isSuperAdmin()
            ? $query
            : $query->where('bidang', $admin->role);
    }

    /** Daftar notifikasi terbaru untuk admin bersangkutan. */
    public static function untukAdmin(Admin $admin): Builder
    {
        return self::query()->untukAdmin($admin)->latest();
    }

    public function dibacaOleh(Admin $admin): bool
    {
        $dibaca = array_map('strval', $this->dibaca_oleh ?? []);

        return in_array((string) $admin->getKey(), $dibaca, true);
    }

    public function tandaiDibaca(Admin $admin): void
    {
        $dibaca = array_map('strval', $this->dibaca_oleh ?? []);
        $dibaca[] = (string) $admin->getKey();

        $this->dibaca_oleh = array_values(array_unique($dibaca));
        $this->save();
    }

    public static function jumlahBelumDibaca(Admin $admin): int
    {
        try {
            return self::untukAdmin($admin)
                ->get()
                ->filter(fn (self $notifikasi) => ! $notifikasi->dibacaOleh($admin))
                ->count();
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }
}
