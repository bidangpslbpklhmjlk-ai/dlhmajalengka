<?php
namespace App\Models;

use MongoDB\Laravel\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Admin extends Authenticatable
{
    use Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const BIDANG_PPLH      = 'PPLH';
    public const BIDANG_PPKLH     = 'PPKLH';
    public const BIDANG_PSLB3PKLH = 'PSLB3PKLH';

    protected $connection = 'mongodb';
    protected $table = 'admin';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'push_subscriptions',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'push_subscriptions' => 'array',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    /** Role yang dipakai sebagai kode bidang (null untuk super admin). */
    public function bidang(): ?string
    {
        return $this->isSuperAdmin() ? null : $this->role;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // Otomatis mengamankan/hash password saat disimpan
        ];
    }
}