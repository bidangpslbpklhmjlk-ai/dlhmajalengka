<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class WilayahController extends Controller
{
    public function index(): JsonResponse
    {
        $wilayah = config('wilayah', []);
        return response()->json([
            'wilayah' => $wilayah,
            'kecamatan' => array_keys($wilayah),
        ]);
    }
}
