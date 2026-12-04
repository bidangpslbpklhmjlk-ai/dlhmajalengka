<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Armada;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DataArmadaController extends Controller
{
    // Menampilkan semua data armada
    public function index(): JsonResponse
    {
        $armada = Armada::all();

        return response()->json([
            'success' => true,
            'message' => 'Data armada berhasil diambil',
            'data' => $armada,
        ], 200);
    }

    // Menyimpan data armada baru
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:100'],
            'namaArmada' => ['required', 'string', 'max:255'],
            'noPolisi' => ['required', 'string', 'max:50'],
            'jenisTruk' => ['required', Rule::in(['Dump Truck', 'Amroll', 'Compactor'])],
            'namaSopir' => ['required', 'string', 'max:255'],
            'kontakSopir' => ['nullable', 'string', 'max:50'],
            'foto' => ['nullable', 'string'],
        ]);

        $armada = Armada::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data armada berhasil ditambahkan',
            'data' => $armada,
        ], 201);
    }

    // Menampilkan detail data armada
    public function show(string $id): JsonResponse
    {
        $armada = Armada::find($id);

        if (! $armada) {
            return response()->json([
                'success' => false,
                'message' => 'Data armada tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $armada,
        ], 200);
    }

    // Mengubah data armada
    public function update(Request $request, string $id): JsonResponse
    {
        $armada = Armada::find($id);

        if (! $armada) {
            return response()->json([
                'success' => false,
                'message' => 'Data armada tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'id' => ['sometimes', 'required', 'string', 'max:100'],
            'namaArmada' => ['sometimes', 'required', 'string', 'max:255'],
            'noPolisi' => ['sometimes', 'required', 'string', 'max:50'],
            'jenisTruk' => ['sometimes', 'required', Rule::in(['Dump Truck', 'Amroll', 'Compactor'])],
            'namaSopir' => ['sometimes', 'required', 'string', 'max:255'],
            'kontakSopir' => ['sometimes', 'nullable', 'string', 'max:50'],
            'foto' => ['sometimes', 'nullable', 'string'],
        ]);

        $armada->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data armada berhasil diperbarui',
            'data' => $armada,
        ], 200);
    }

    // Menghapus data armada
    public function destroy(string $id): JsonResponse
    {
        $armada = Armada::find($id);

        if (! $armada) {
            return response()->json([
                'success' => false,
                'message' => 'Data armada tidak ditemukan',
            ], 404);
        }

        $armada->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data armada berhasil dihapus',
        ], 200);
    }
}
