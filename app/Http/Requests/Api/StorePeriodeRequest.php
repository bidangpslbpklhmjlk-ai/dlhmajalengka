<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\ApiRequest;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Memvalidasi data periode yang dikirim dari dashboard.
 */
class StorePeriodeRequest extends ApiRequest
{
    /**
     * Aturan validasi untuk penyimpanan data periode.
     *
     * Batas panjang mengikuti skema MySQL (title 100, nopol 15, sopir 100,
     * category name 50, source name 255, tonase decimal(8,2)).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['sometimes', 'nullable', 'max:64'],
            'db_id' => ['sometimes', 'nullable', 'max:64'],
            'period_id' => ['sometimes', 'nullable', 'max:64'],
            'title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'dateKey' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'date_key' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'is_closed' => ['sometimes', 'nullable'],
            'isClosed' => ['sometimes', 'nullable'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['required', 'array'],
            'categories.*.name' => ['sometimes', 'nullable', 'string', 'max:50'],
            'categories.*.trucks' => ['present', 'array'],
            'categories.*.trucks.*.nopol' => ['sometimes', 'nullable', 'string', 'max:15'],
            'categories.*.trucks.*.sopir' => ['sometimes', 'nullable', 'string', 'max:100'],
            'categories.*.trucks.*.rit' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'categories.*.trucks.*.tonase' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
            'categories.*.trucks.*.sources' => ['sometimes', 'array'],
            'categories.*.trucks.*.sources.*' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan validasi khusus saat penyimpanan periode gagal.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => 'Judul periode maksimal 100 karakter.',
            'dateKey.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'date_key.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'categories.required' => 'Data kategori periode wajib diisi.',
            'categories.array' => 'Data kategori periode wajib diisi.',
            'categories.min' => 'Data kategori periode wajib diisi.',
            'categories.*.required' => 'Data kategori periode tidak valid.',
            'categories.*.array' => 'Data kategori periode tidak valid.',
            'categories.*.trucks.present' => 'Data truk kategori wajib diisi.',
            'categories.*.trucks.array' => 'Data truk kategori tidak valid.',
            'categories.*.name.max' => 'Nama kategori maksimal 50 karakter.',
            'categories.*.trucks.*.nopol.max' => 'Nomor polisi maksimal 15 karakter.',
            'categories.*.trucks.*.sopir.max' => 'Nama sopir maksimal 100 karakter.',
            'categories.*.trucks.*.rit.integer' => 'Jumlah rit harus berupa bilangan bulat.',
            'categories.*.trucks.*.rit.min' => 'Jumlah rit tidak boleh negatif.',
            'categories.*.trucks.*.tonase.numeric' => 'Tonase harus berupa angka.',
            'categories.*.trucks.*.tonase.min' => 'Tonase tidak boleh negatif.',
            'categories.*.trucks.*.tonase.max' => 'Tonase melebihi batas yang didukung.',
            'categories.*.trucks.*.sources.*.max' => 'Nama sumber sampah maksimal 255 karakter.',
        ];
    }
}
