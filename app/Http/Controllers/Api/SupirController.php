<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supir;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupirController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Supir::query()->get()->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'namaLengkap' => ['required', 'string', 'max:150'],
            'umur' => ['required', 'integer', 'min:17', 'max:80'],
            'alamat' => ['required', 'string', 'max:255'],
            'noHp' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'foto' => ['nullable', 'string'],
        ]);
        $supir = Supir::query()->create($data);
        return response()->json(['success' => true, 'message' => 'Data supir berhasil ditambahkan', 'data' => $supir], 201);
    }

    public function show(string $id): JsonResponse
    {
        $supir = Supir::query()->where('id', (int) $id)->orWhere('_id', $id)->first();
        if (! $supir) return response()->json(['success' => false, 'message' => 'Data supir tidak ditemukan'], 404);
        return response()->json(['success' => true, 'data' => $supir]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $supir = Supir::query()->where('id', (int) $id)->orWhere('_id', $id)->first();
        if (! $supir) return response()->json(['success' => false, 'message' => 'Data supir tidak ditemukan'], 404);
        $data = $request->validate([
            'id' => ['sometimes', 'required', 'integer', 'min:1'],
            'namaLengkap' => ['sometimes', 'required', 'string', 'max:150'],
            'umur' => ['sometimes', 'required', 'integer', 'min:17', 'max:80'],
            'alamat' => ['sometimes', 'required', 'string', 'max:255'],
            'noHp' => ['sometimes', 'required', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'foto' => ['sometimes', 'nullable', 'string'],
        ]);
        $supir->update($data);
        return response()->json(['success' => true, 'message' => 'Data supir berhasil diperbarui', 'data' => $supir]);
    }

    public function destroy(string $id): JsonResponse
    {
        $supir = Supir::query()->where('id', (int) $id)->orWhere('_id', $id)->first();
        if (! $supir) return response()->json(['success' => false, 'message' => 'Data supir tidak ditemukan'], 404);
        $supir->delete();
        return response()->json(['success' => true, 'message' => 'Data supir berhasil dihapus']);
    }
}
