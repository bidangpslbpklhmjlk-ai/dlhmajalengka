<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Memvalidasi permintaan penghapusan periode.
 */
class DeletePeriodeRequest extends ApiRequest
{
    /**
     * Aturan validasi untuk menghapus periode.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period_id' => ['sometimes', 'nullable', 'max:64'],
            'id' => ['sometimes', 'nullable', 'max:64'],
            'db_id' => ['sometimes', 'nullable', 'max:64'],
            'date_key' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'dateKey' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Pesan validasi khusus saat penghapusan periode gagal.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_key.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'dateKey.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ];
    }
}
