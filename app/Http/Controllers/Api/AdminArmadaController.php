<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CategoryTruck;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Manajemen master armada (truk & sopir) untuk administrator.
 * Akses dibatasi middleware admin; data operasional ritasi tidak diubah.
 */
class AdminArmadaController extends Controller
{
    use ApiResponder;

    /**
     * Daftar armada beserta ringkasan statistik untuk dashboard admin.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Collection<int, CategoryTruck> $categories */
        $categories = CategoryTruck::query()
            ->orderBy('priority_order')
            ->orderBy('id')
            ->get(['id', 'name', 'priority_order', 'tonase_factor']);

        $statsBase = Truck::query();
        $total = (clone $statsBase)->count();
        $active = (clone $statsBase)->where('is_active', true)->count();

        $query = Truck::query()
            ->with('category:id,name,tonase_factor,priority_order')
            ->withCount('transactions');

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $like = '%'.strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(nopol) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(sopir) LIKE ?', [$like])
                    ->orWhereHas('category', function ($categoryQuery) use ($like) {
                        $categoryQuery->whereRaw('LOWER(name) LIKE ?', [$like]);
                    });
            });
        }

        $categoryId = $request->query('category_id');
        if ($categoryId !== null && $categoryId !== '') {
            $query->where('category_id', (int) $categoryId);
        }

        $status = trim((string) $request->query('status', ''));
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $sort = (string) $request->query('sort', 'nopol');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $sortable = ['nopol', 'sopir', 'updated_at', 'created_at', 'is_active'];
        if (! in_array($sort, $sortable, true)) {
            $sort = 'nopol';
        }
        $query->orderBy($sort, $dir)->orderBy('id', 'asc');

        $perPage = max(5, min(100, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        return $this->ok([
            'success' => true,
            'stats' => [
                'total_trucks' => $total,
                'active_trucks' => $active,
                'inactive_trucks' => max(0, $total - $active),
                'total_categories' => $categories->count(),
            ],
            'trucks' => collect($paginator->items())->map(fn (Truck $t) => $this->truckPayload($t))->values(),
            'categories' => $categories->map(fn (CategoryTruck $c) => $this->categoryPayload($c))->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Daftar kategori truk untuk opsi form.
     */
    public function categories(): JsonResponse
    {
        /** @var Collection<int, CategoryTruck> $categories */
        $categories = CategoryTruck::query()
            ->orderBy('priority_order')
            ->orderBy('id')
            ->get(['id', 'name', 'priority_order', 'tonase_factor']);

        return $this->ok([
            'success' => true,
            'categories' => $categories->map(fn (CategoryTruck $c) => $this->categoryPayload($c))->values(),
        ]);
    }

    /**
     * Tambah armada baru.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateTruck($request);

        $truck = Truck::query()->create([
            'nopol' => $data['nopol'],
            'sopir' => $data['sopir'],
            'category_id' => $data['category_id'],
            'is_active' => $data['is_active'],
        ]);

        $truck->load('category:id,name,tonase_factor,priority_order')->loadCount('transactions');

        AuditLog::record('armada.created', "Menambah armada {$truck->nopol}", $truck, [
            'nopol' => $truck->nopol,
            'category_id' => $truck->category_id,
        ]);

        return $this->ok([
            'success' => true,
            'message' => 'Armada berhasil ditambahkan.',
            'truck' => $this->truckPayload($truck),
        ]);
    }

    /**
     * Perbarui data armada.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $truck = Truck::query()->find($id);
        if (! $truck) {
            return $this->fail('Armada tidak ditemukan.', 404);
        }

        $data = $this->validateTruck($request, $truck->id);

        $truck->fill([
            'nopol' => $data['nopol'],
            'sopir' => $data['sopir'],
            'category_id' => $data['category_id'],
            'is_active' => $data['is_active'],
        ]);
        $truck->save();

        $truck->load('category:id,name,tonase_factor,priority_order')->loadCount('transactions');

        AuditLog::record('armada.updated', "Memperbarui armada {$truck->nopol}", $truck, [
            'nopol' => $truck->nopol,
            'category_id' => $truck->category_id,
            'is_active' => (bool) $truck->is_active,
        ]);

        return $this->ok([
            'success' => true,
            'message' => 'Data armada berhasil diperbarui.',
            'truck' => $this->truckPayload($truck),
        ]);
    }

    /**
     * Aktifkan/nonaktifkan armada (aman untuk data historis transaksi).
     */
    public function toggleActive(int $id): JsonResponse
    {
        $truck = Truck::query()->find($id);
        if (! $truck) {
            return $this->fail('Armada tidak ditemukan.', 404);
        }

        $truck->is_active = ! $truck->is_active;
        $truck->save();

        $truck->load('category:id,name,tonase_factor,priority_order')->loadCount('transactions');

        AuditLog::record($truck->is_active ? 'armada.enabled' : 'armada.disabled', ($truck->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." armada {$truck->nopol}", $truck, [
            'is_active' => (bool) $truck->is_active,
        ]);

        return $this->ok([
            'success' => true,
            'message' => $truck->is_active ? 'Armada berhasil diaktifkan.' : 'Armada berhasil dinonaktifkan.',
            'truck' => $this->truckPayload($truck),
        ]);
    }

    /**
     * Detail armada + statistik penggunaan (read-only).
     */
    public function show(int $id): JsonResponse
    {
        $truck = Truck::query()
            ->with('category:id,name,tonase_factor,priority_order')
            ->withCount('transactions')
            ->find($id);

        if (! $truck) {
            return $this->fail('Armada tidak ditemukan.', 404);
        }

        $usage = DB::table('ritasi_transactions')
            ->where('truck_id', $truck->id)
            ->selectRaw('COUNT(*) as total_transaksi, COALESCE(SUM(rit),0) as total_rit, COALESCE(SUM(tonase),0) as total_tonase, MAX(created_at) as last_used_at')
            ->first();

        $recent = DB::table('ritasi_transactions as rt')
            ->leftJoin('periods as p', 'p.id', '=', 'rt.period_id')
            ->leftJoin('users as u', 'u.id', '=', 'rt.user_id')
            ->where('rt.truck_id', $truck->id)
            ->orderByDesc('rt.created_at')
            ->limit(10)
            ->get(['rt.id', 'rt.created_at', 'rt.rit', 'rt.tonase', 'p.date_key', 'p.title as period_title', 'u.fullname as user_name', 'u.email as user_email'])
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'created_at' => $r->created_at ? (string) $r->created_at : null,
                'rit' => (int) ($r->rit ?? 0),
                'tonase' => (float) ($r->tonase ?? 0),
                'date_key' => $r->date_key ? (string) $r->date_key : null,
                'period_title' => $r->period_title,
                'user_name' => $r->user_name,
                'user_email' => $r->user_email,
            ])->values();

        return $this->ok([
            'success' => true,
            'truck' => $this->truckPayload($truck),
            'usage' => [
                'total_transaksi' => (int) ($usage->total_transaksi ?? 0),
                'total_rit' => (int) ($usage->total_rit ?? 0),
                'total_tonase' => (float) ($usage->total_tonase ?? 0),
                'last_used_at' => isset($usage->last_used_at) ? (string) $usage->last_used_at : null,
            ],
            'recent_transactions' => $recent,
        ]);
    }

    /**
     * Validasi payload armada.
     *
     * @return array{nopol:string,sopir:string,category_id:int,is_active:bool}
     */
    private function validateTruck(Request $request, ?int $ignoreId = null): array
    {
        $this->normalizeTruckInput($request);

        $validated = $request->validate([
            'nopol' => [
                'required',
                'string',
                'max:15',
                Rule::unique('trucks', 'nopol')->ignore($ignoreId),
            ],
            'sopir' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'integer', Rule::exists('categories_truck', 'id')],
            'is_active' => ['required', 'boolean'],
        ], [
            'nopol.required' => 'Nopol wajib diisi.',
            'nopol.unique' => 'Nopol sudah terdaftar.',
            'nopol.max' => 'Nopol maksimal 15 karakter.',
            'sopir.required' => 'Nama sopir wajib diisi.',
            'sopir.max' => 'Nama sopir maksimal 100 karakter.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori tidak valid.',
            'is_active.required' => 'Status aktif wajib diisi.',
        ]);

        return [
            'nopol' => $validated['nopol'],
            'sopir' => $validated['sopir'],
            'category_id' => (int) $validated['category_id'],
            'is_active' => (bool) $validated['is_active'],
        ];
    }

    /**
     * Normalisasi nopol/sopir sebelum validasi.
     *
     * Aturan unique harus memeriksa nilai yang benar-benar akan disimpan,
     * sehingga input dengan spasi atau huruf kecil tidak lolos sebagai duplikat.
     */
    private function normalizeTruckInput(Request $request): void
    {
        $normalized = [];

        foreach (['nopol', 'sopir'] as $field) {
            $value = $request->input($field);

            if (is_string($value)) {
                $normalized[$field] = strtoupper(trim($value));
            }
        }

        if ($normalized !== []) {
            $request->merge($normalized);
        }
    }

    /**
     * Bentuk payload armada untuk respons admin.
     *
     * @return array<string, mixed>
     */
    private function truckPayload(Truck $truck): array
    {
        return [
            'id' => (int) $truck->id,
            'nopol' => $truck->nopol,
            'sopir' => $truck->sopir,
            'category_id' => (int) $truck->category_id,
            'category_name' => $truck->category?->name,
            'tonase_factor' => $truck->category ? (float) $truck->category->tonase_factor : null,
            'is_active' => (bool) $truck->is_active,
            'transactions_count' => (int) ($truck->transactions_count ?? 0),
            'created_at' => $truck->created_at?->toIso8601String(),
            'updated_at' => $truck->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Bentuk payload kategori.
     *
     * @return array<string, mixed>
     */
    private function categoryPayload(CategoryTruck $category): array
    {
        return [
            'id' => (int) $category->id,
            'name' => $category->name,
            'priority_order' => (int) $category->priority_order,
            'tonase_factor' => (float) $category->tonase_factor,
        ];
    }
}
