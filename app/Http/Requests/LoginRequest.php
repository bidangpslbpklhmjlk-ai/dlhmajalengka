<?php

namespace App\Http\Requests;

/**
 * Memvalidasi data login yang dikirim ke endpoint autentikasi sesi.
 */
class LoginRequest extends ApiRequest
{
    /** @var int Error validasi login memakai HTTP 400 demi kompatibilitas lama. */
    protected int $errorCode = 400;

    /**
     * Aturan validasi untuk data login pengguna.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Pesan validasi khusus saat login gagal.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        // Satu pesan gabungan sama seperti api/login.php native
        return [
            'email.required' => 'Email dan password wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email terlalu panjang.',
            'password.required' => 'Email dan password wajib diisi.',
            'password.string' => 'Password tidak valid.',
        ];
    }
}
