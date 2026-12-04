<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Models\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Monitoring operasional read-only untuk administrator.
 * Admin dapat melihat periode/ritasi lintas petugas tanpa hak ubah data operasional.
 */
class AdminMonitoringController extends Controller
{
    use ApiResponder;

    /**
     * Daftar periode lintas petugas (paginated/filter).
     */
    public function periods(Request $request): JsonResponse
    {
        $request->validate([
            'date_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ], [
            'date_from.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'date_to.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        $query = Period::query()
            ->with('user:id,fullname,email,role')
            ->withCount('transactions')
            ->withSum('transactions as total_tonase', 'tonase')
            ->withSum('transactions as total_rit', 'rit');

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $like = '%'.strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(CAST(date_key AS CHAR)) LIKE ?', [$like])
                    ->orWhereHas('user', function ($uq) use ($like) {
                        $uq->whereRaw('LOWER(fullname) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                    });
            });
        }

        $userId = $request->query('user_id');
        if ($userId !== null && $userId !== '') {
            $query->where('user_id', (int) $userId);
        }

        $status = trim((string) $request->query('status', ''));
        if ($status === 'open') {
            $query->where('is_closed', false);
        } elseif ($status === 'closed') {
            $query->where('is_closed', true);
        }

        $dateFrom = trim((string) $request->query('date_from', ''));
        if ($dateFrom !== '') {
            $query->whereDate('date_key', '>=', $dateFrom);
        }
        $dateTo = trim((string) $request->query('date_to', ''));
        if ($dateTo !== '') {
            $query->whereDate('date_key', '<=', $dateTo);
        }

        $sort = (string) $request->query('sort', 'updated_at');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortable = ['date_key', 'updated_at', 'created_at', 'is_closed', 'title'];
        if (! in_array($sort, $sortable, true)) {
            $sort = 'updated_at';
        }
        $query->orderBy($sort, $dir)->orderByDesc('id');

        $perPage = max(5, min(100, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(fn (Period $p) => [
            'period_id' => (int) $p->id,
            'date_key' => $p->date_key?->toDateString(),
            'title' => $p->title,
            'is_closed' => (bool) $p->is_closed,
            'saved_at' => $p->saved_at?->toIso8601String(),
            'updated_at' => $p->updated_at?->toIso8601String(),
            'user' => $p->user ? [
                'id' => (int) $p->user->id,
                'fullname' => $p->user->fullname,
                'email' => $p->user->email,
                'role' => $p->user->role,
            ] : null,
            'transactions_count' => (int) ($p->transactions_count ?? 0),
            'total_rit' => (int) ($p->total_rit ?? 0),
            'total_tonase' => (float) ($p->total_tonase ?? 0),
        ])->values();

        return $this->ok([
            'success' => true,
            'periods' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
