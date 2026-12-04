<?php

namespace App\Http\Requests;

use Closure;

/**
 * Memvalidasi data kedatangan armada.
 */
class KedatanganRequest extends ApiRequest
{
    /** @var int Error validasi kedatangan memakai HTTP 422. */
    protected int $errorCode = 422;

    /** @var bool Alur native simpan_kedatangan menganggap payload kosong sebagai error format. */
    protected bool $emptyPayloadIsFormatError = true;

    /**
     * Aturan validasi untuk pencatatan kedatangan armada.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tanggal' => [
                'required',
                'regex:/^\d{4}-\d{2}-\d{2}$/',
                // Tanggal tidak boleh melebihi hari ini (banding string, sama seperti native)
                function (string $attribute, mixed $value, Closure $fail): void {
                    $todayKey = now()->toDateString();
                    if (is_string($value) && strlen($value) === 10 && $value > $todayKey) {
                        $fail('Tanggal tidak valid atau melebihi hari ini.');
                    }
                },
            ],
            'nopol' => ['required', 'string', 'max:15'],
            'sopir' => ['required', 'string', 'max:100'],
            'kategori' => ['sometimes', 'nullable', 'string', 'max:50'],
            'sumber' => ['sometimes', 'nullable', 'string', 'max:255'],
            'period_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tonase' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
        ];
    }

    /**
     * Pesan validasi khusus saat pencatatan kedatangan gagal.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        // Satu pesan gabungan sama seperti api/simpan_kedatangan.php native
        return [
            'tanggal.required' => 'Tanggal, Nomor Polisi, dan Nama Sopir wajib diisi.',
            'tanggal.regex' => 'Tanggal tidak valid atau melebihi hari ini.',
            'nopol.required' => 'Tanggal, Nomor Polisi, dan Nama Sopir wajib diisi.',
            'nopol.max' => 'Nomor polisi maksimal 15 karakter.',
            'sopir.required' => 'Tanggal, Nomor Polisi, dan Nama Sopir wajib diisi.',
            'sopir.max' => 'Nama sopir maksimal 100 karakter.',
            'kategori.max' => 'Kategori maksimal 50 karakter.',
            'sumber.max' => 'Sumber sampah maksimal 255 karakter.',
            'period_title.max' => 'Judul periode maksimal 100 karakter.',
            'tonase.numeric' => 'Tonase harus berupa angka.',
            'tonase.min' => 'Tonase tidak boleh negatif.',
            'tonase.max' => 'Tonase terlalu besar.',
        ];
    }
}
