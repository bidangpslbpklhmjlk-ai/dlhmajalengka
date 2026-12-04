<?php

namespace App\Http\Requests;

/**
 * Memvalidasi data saat pengguna memperbarui profil.
 */
class ProfileRequest extends ApiRequest
{
    /** @var int Error validasi profil memakai HTTP 422. */
    protected int $errorCode = 422;

    /**
     * Aturan validasi untuk pembaruan profil.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'fullname' => ['required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
            'photo' => ['sometimes', 'nullable', 'string'],
            'remove_photo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Pesan validasi khusus saat pembaruan profil gagal.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Nama lengkap dan email wajib diisi.',
            'fullname.required' => 'Nama lengkap dan email wajib diisi.',
        ];
    }
}
