<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use ApiResponder;

    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()
            ->with('actor:id,fullname,email,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $action = trim((string) $request->query('action', ''));
        if ($action !== '') {
            $query->where('action', 'like', '%'.$action.'%');
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $like = '%'.strtolower($q).'%';
            $query->where(function ($sub) use ($like) {
                $sub->whereRaw('LOWER(summary) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(actor_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(action) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(target_type) LIKE ?', [$like]);
            });
        }

        $targetType = trim((string) $request->query('target_type', ''));
        if ($targetType !== '') {
            $query->where('target_type', $targetType);
        }
        $targetId = $request->query('target_id');
        if ($targetId !== null && $targetId !== '') {
            $query->where('target_id', (int) $targetId);
        }

        $perPage = max(5, min(50, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        return $this->ok([
            'success' => true,
            'logs' => collect($paginator->items())->map(fn (AuditLog $log) => [
                'id' => (int) $log->id,
                'action' => $log->action,
                'summary' => $log->summary,
                'target_type' => $log->target_type,
                'target_id' => $log->target_id,
                'metadata' => $log->metadata,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toIso8601String(),
                'actor' => $log->actor ? [
                    'id' => (int) $log->actor->id,
                    'fullname' => $log->actor->fullname,
                    'email' => $log->actor->email,
                    'role' => $log->actor->role,
                ] : ($log->actor_name ? ['fullname' => $log->actor_name] : null),
            ])->values(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }
}
