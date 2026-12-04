<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kendaraan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KendaraanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Kendaraan::query()->get()->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'kodeKendaraan' => ['required', 'string', 'max:60'],
            'noPolisi' => ['required', 'string', 'max:30'],
            'jenisKendaraan' => ['required', Rule::in(['Dump Truck', 'Compactor Truck', 'Armroll Truck'])],
            'merkKendaraan' => ['required', 'string', 'max:120'],
        ]);
        $kendaraan = Kendaraan::query()->create($data);
        return response()->json(['success' => true, 'message' => 'Data kendaraan berhasil ditambahkan', 'data' => $kendaraan], 201);
    }

    public function show(string $id): JsonResponse
    {
        $kendaraan = Kendaraan::query()->where('id', (int) $id)->orWhere('_id', $id)->first();
        if (! $kendaraan) return response()->json(['success' => false, 'message' => 'Data kendaraan tidak ditemukan'], 404);
        return response()->json(['success' => true, 'data' => $kendaraan]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $kendaraan = Kendaraan::query()->where('id', (int) $id)->orWhere('_id', $id)->first();
        if (! $kendaraan) return response()->json(['success' => false, 'message' => 'Data kendaraan tidak ditemukan'], 404);
        $data = $request->validate([
            'id' => ['sometimes', 'required', 'integer', 'min:1'],
            'kodeKendaraan' => ['sometimes', 'required', 'string', 'max:60'],
            'noPolisi' => ['sometimes', 'required', 'string', 'max:30'],
            'jenisKendaraan' => ['sometimes', 'required', Rule::in(['Dump Truck', 'Compactor Truck', 'Armroll Truck'])],
            'merkKendaraan' => ['sometimes', 'required', 'string', 'max:120'],
        ]);
        $kendaraan->update($data);
        return response()->json(['success' => true, 'message' => 'Data kendaraan berhasil diperbarui', 'data' => $kendaraan]);
    }

    public function destroy(string $id): JsonResponse
    {
        $kendaraan = Kendaraan::query()->where('id', (int) $id)->orWhere('_id', $id)->first();
        if (! $kendaraan) return response()->json(['success' => false, 'message' => 'Data kendaraan tidak ditemukan'], 404);
        $kendaraan->delete();
        return response()->json(['success' => true, 'message' => 'Data kendaraan berhasil dihapus']);
    }
}
