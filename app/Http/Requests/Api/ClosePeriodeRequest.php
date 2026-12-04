<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Memvalidasi permintaan penutupan periode.
 */
class ClosePeriodeRequest extends ApiRequest
{
    /**
     * Aturan validasi untuk menutup periode.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period_id' => ['sometimes', 'nullable', 'max:64'],
            'date_key' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'title' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Pesan validasi khusus saat penutupan periode gagal.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => 'Judul periode maksimal 100 karakter.',
            'date_key.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ];
    }
}
