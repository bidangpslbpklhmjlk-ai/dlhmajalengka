<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model pengguna aplikasi untuk kebutuhan autentikasi dan data profil.
 */
#[Fillable(['fullname', 'email', 'phone', 'password', 'bio', 'photo_path'])]
#[Hidden(['password', 'api_token', 'api_token_hash'])]
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    /** Foto default bila user belum pernah mengunggah foto profil. */
    public const DEFAULT_PHOTO = 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=100&auto=format&fit=crop&q=80';

    public const ROLE_ADMIN = 'admin';

    public const ROLE_USER = 'user';

    /**
     * Cek apakah pengguna memiliki role administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Cek apakah akun dinonaktifkan oleh administrator.
     */
    public function isDisabled(): bool
    {
        return (bool) $this->is_disabled;
    }

    /**
     * Menentukan konversi tipe atribut pada model pengguna.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Password di-hash otomatis saat diset. Migration harden_auth_storage
            // mengonversi password plaintext lama, dan login memakai Hash::check.
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'is_disabled' => 'boolean',
            'disabled_at' => 'datetime',
        ];
    }
}
