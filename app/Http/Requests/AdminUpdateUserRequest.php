<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi pembaruan akun pengguna oleh administrator.
 */
class AdminUpdateUserRequest extends ApiRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isSelf = (int) $this->route('id') === (int) $this->user()?->id;
        $passwordOnly = $this->boolean('password_only');
        $passwordFilled = trim((string) $this->input('password', '')) !== '';

        if ($isSelf || $passwordOnly) {
            return [
                'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
                'password_confirmation' => ['required', 'string', 'same:password'],
                'fullname' => ['sometimes', 'string', 'max:100'],
                'email' => ['sometimes', 'email', 'max:100'],
                'phone' => ['sometimes', 'string', 'max:20'],
                'role' => ['sometimes', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
                'password_only' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'password_only' => ['sometimes', 'boolean'],
            'fullname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'password' => ['sometimes', 'nullable', 'string', Password::min(8)->mixedCase()->numbers()->symbols()],
            'password_confirmation' => [
                Rule::requiredIf($passwordFilled),
                'nullable',
                'string',
                'same:password',
            ],
            'phone' => ['required', 'string', 'max:20'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
        ];
    }

    public function messages(): array
    {
        return [
            'fullname.required' => 'Nama lengkap wajib diisi.',
            'fullname.max' => 'Nama lengkap maksimal 120 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password_confirmation.required' => 'Konfirmasi kata sandi wajib diisi.',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak sama dengan kata sandi.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'role.required' => 'Jenis peran wajib dipilih.',
            'role.in' => 'Peran pengguna tidak valid.',
        ];
    }
}
