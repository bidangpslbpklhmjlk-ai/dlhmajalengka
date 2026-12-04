<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyediakan data master armada dan kategori aktif untuk frontend.
 *
 * raw_list mempertahankan nilai mentah hasil query (string, seperti PDO native);
 * grouped_by_category memakai cast angka untuk dikonsumsi frontend.
 * categories menyediakan template kategori dari database agar frontend tidak bergantung hardcode.
 */
class ArmadaController extends Controller
{
    use ApiResponder;

    /**
     * Mengambil daftar armada aktif dan template kategori master dari database.
     */
    public function index(): JsonResponse
    {
        try {
            // Ambil template kategori dari database sebagai sumber utama (bukan hardcode frontend).
            $categories = DB::table('categories_truck')
                ->orderBy('priority_order')
                ->orderBy('id')
                ->get(['id', 'name', 'priority_order', 'tonase_factor'])
                ->map(fn ($row) => [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    'priority_order' => (int) $row->priority_order,
                    'tonase_factor' => (float) $row->tonase_factor,
                ])
                ->values()
                ->all();

            // Master armada bersifat global: tidak difilter berdasarkan user.
            // Identitas login tetap wajib (middleware session.auth) tetapi
            // daftar truk yang tampil sama untuk seluruh pengguna.
            $rows = DB::table('trucks')
                ->join('categories_truck', 'trucks.category_id', '=', 'categories_truck.id')
                ->where('trucks.is_active', 1)
                ->orderBy('categories_truck.priority_order')
                ->orderBy('trucks.nopol')
                ->select(
                    'trucks.id as truck_id',
                    'trucks.nopol',
                    'trucks.sopir',
                    'categories_truck.id as category_id',
                    'categories_truck.name as category_name',
                    'categories_truck.tonase_factor'
                )
                ->get();

            // Pertahankan bentuk raw_list seperti respons native.
            $rawList = $rows->map(fn ($row) => (array) $row)->all();

            // Bentuk grouped_by_category dengan cast numerik untuk frontend.
            $groupedData = [];
            foreach ($rows as $row) {
                $catName = $row->category_name;
                $groupedData[$catName][] = [
                    'id' => (int) $row->truck_id,
                    'nopol' => $row->nopol,
                    'sopir' => $row->sopir,
                    'tonase_factor' => (float) $row->tonase_factor,
                ];
            }

            return $this->ok([
                'success' => true,
                'data' => [
                    'raw_list' => $rawList,
                    'grouped_by_category' => $groupedData,
                    'categories' => $categories,
                ],
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal mengambil data master armada', ['exception' => $e]);

            return $this->fail('Gagal mengambil data master armada. Silakan coba lagi.');
        }
    }
}
