<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Form request dasar API yang menjaga format respons validasi JSON milik SIPERIT.
 *
 * Kegagalan validasi tetap memakai envelope {success, message} milik SIPERIT
 * (bukan envelope bawaan Laravel) supaya kontrak frontend tidak berubah.
 */
abstract class ApiRequest extends FormRequest
{
    /** @var int HTTP status code used when validation fails. */
    protected int $errorCode = 422;

    /**
     * @var bool Whether an empty JSON payload should be treated as a format error.
     *
     * Endpoint kedatangan mengembalikan 400 format; login & profile tidak.
     */
    protected bool $emptyPayloadIsFormatError = false;

    /**
     * Mengirim respons error validasi JSON yang tetap sesuai format SIPERIT.
     *
     * @throws HttpResponseException
     */
    public function failedValidation(Validator $validator): void
    {
        // Pertahankan perilaku native: payload kosong pada endpoint tertentu dianggap error format 400.
        if ($this->emptyPayloadIsFormatError && empty($this->json()->all())) {
            throw new HttpResponseException(
                response()->json(['success' => false, 'message' => 'Format payload JSON tidak valid.'], 400)
            );
        }

        // Ambil pesan validasi pertama agar respons tetap ringkas dan kompatibel.
        $firstMessage = collect($validator->errors()->all())->first() ?? 'Input tidak valid.';

        throw new HttpResponseException(
            response()->json(['success' => false, 'message' => $firstMessage], $this->errorCode)
        );
    }
}
