<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\ApiResponder;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminStoreUserRequest;
use App\Http\Requests\AdminUpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Period;
use App\Models\RitasiTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * API manajemen akun dan monitoring pengguna untuk administrator.
 */
class AdminUserController extends Controller
{
    use ApiResponder;

    /**
     * Dashboard monitoring admin: ringkasan pengguna dan aktivitas terbaru.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $users = User::query()->select(['id', 'fullname', 'email', 'phone', 'role', 'created_at', 'updated_at', 'last_login_at', 'is_disabled', 'disabled_at'])->get();
        $sessionMeta = $this->sessionMetaByUser($users->pluck('id')->all());
        $statsByUser = $this->ritasiStatsByUser($users->pluck('id')->all());

        $total = $users->count();
        $active = $users->filter(fn (User $u) => ($sessionMeta[$u->id]['is_active'] ?? false))->count();
        $disabled = $users->where('is_disabled', true)->count();
        $admins = $users->where('role', User::ROLE_ADMIN)->count();
        $petugas = $users->where('role', User::ROLE_USER)->count();

        $recentUsers = $users->sortByDesc(fn (User $u) => $sessionMeta[$u->id]['last_active_at'] ?? $u->last_login_at?->toIso8601String() ?? $u->updated_at?->toIso8601String() ?? '')
            ->take(8)
            ->map(fn (User $u) => $this->userPayload($u, $sessionMeta[$u->id] ?? null, $statsByUser[$u->id] ?? null))
            ->values();

        $today = now()->toDateString();
        $recentPeriods = Period::query()
            ->with('user:id,fullname,email,role')
            ->withCount('transactions')
            ->withSum('transactions as total_tonase', 'tonase')
            ->withSum('transactions as total_rit', 'rit')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get()
            ->map(fn (Period $p) => [
                'period_id' => (int) $p->id,
                'date_key' => $p->date_key?->toDateString(),
                'title' => $p->title,
                'is_closed' => (bool) $p->is_closed,
                'user_id' => (int) $p->user_id,
                'user_name' => $p->user?->fullname,
                'user_email' => $p->user?->email,
                'transactions_count' => (int) ($p->transactions_count ?? 0),
                'total_rit' => (int) ($p->total_rit ?? 0),
                'total_tonase' => (float) ($p->total_tonase ?? 0),
                'updated_at' => $p->updated_at?->toIso8601String(),
            ])
            ->values();

        $recentTransactions = RitasiTransaction::query()
            ->with([
                'user:id,fullname,email',
                'period:id,date_key,title',
                'sources' => fn ($q) => $q->orderBy('source_order')->orderBy('id'),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (RitasiTransaction $tx) => [
                'id' => (int) $tx->id,
                'created_at' => $tx->created_at?->toIso8601String(),
                'nopol' => $tx->nopol_snapshot,
                'sopir' => $tx->sopir_snapshot,
                'rit' => (int) $tx->rit,
                'tonase' => (float) $tx->tonase,
                'sources' => $tx->sources->pluck('source_name')->filter(fn ($s) => trim((string) $s) !== '')->values()->all(),
                'user' => $tx->user ? [
                    'id' => (int) $tx->user->id,
                    'fullname' => $tx->user->fullname,
                    'email' => $tx->user->email,
                ] : null,
                'period' => $tx->period ? [
                    'id' => (int) $tx->period->id,
                    'date_key' => $tx->period->date_key?->toDateString(),
                    'title' => $tx->period->title,
                ] : null,
            ])
            ->values();

        $petugasRecap = $users->where('role', User::ROLE_USER)
            ->map(function (User $u) use ($sessionMeta, $statsByUser) {
                $stats = $statsByUser[$u->id] ?? [];
                $meta = $sessionMeta[$u->id] ?? ['is_active' => false, 'last_active_at' => null];

                return [
                    'id' => (int) $u->id,
                    'fullname' => $u->fullname,
                    'email' => $u->email,
                    'is_active' => (bool) ($meta['is_active'] ?? false),
                    'last_login_at' => $u->last_login_at?->toIso8601String(),
                    'last_active_at' => $meta['last_active_at'] ?? null,
                    'periods_count' => (int) ($stats['periods_count'] ?? 0),
                    'transactions_count' => (int) ($stats['transactions_count'] ?? 0),
                    'total_rit' => (int) ($stats['total_rit'] ?? 0),
                    'total_tonase' => (float) ($stats['total_tonase'] ?? 0),
                    'last_period_at' => $stats['last_period_at'] ?? null,
                ];
            })
            ->sortByDesc('last_period_at')
            ->values();

        $neverLoggedIn = $users->filter(fn (User $u) => $u->last_login_at === null)->count();
        $openPeriodsQuery = Period::query()->where('is_closed', false);
        $openPeriods = (int) (clone $openPeriodsQuery)->count();
        $todayPeriods = (int) Period::query()->whereDate('date_key', $today)->count();
        $todayPeriodUserIds = Period::query()
            ->whereDate('date_key', $today)
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $openPeriodItems = (clone $openPeriodsQuery)
            ->with('user:id,fullname,email,role')
            ->withCount('transactions')
            ->withSum('transactions as total_tonase', 'tonase')
            ->withSum('transactions as total_rit', 'rit')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get()
            ->map(fn (Period $p) => [
                'period_id' => (int) $p->id,
                'date_key' => $p->date_key?->toDateString(),
                'title' => $p->title,
                'user_id' => (int) $p->user_id,
                'user_name' => $p->user?->fullname,
                'user_email' => $p->user?->email,
                'transactions_count' => (int) ($p->transactions_count ?? 0),
                'total_rit' => (int) ($p->total_rit ?? 0),
                'total_tonase' => (float) ($p->total_tonase ?? 0),
                'updated_at' => $p->updated_at?->toIso8601String(),
            ])
            ->values();

        $attentionUsers = $users->map(function (User $u) use ($sessionMeta, $statsByUser) {
            $meta = $sessionMeta[$u->id] ?? ['is_active' => false, 'last_active_at' => null];

            return [
                'id' => (int) $u->id,
                'fullname' => $u->fullname,
                'email' => $u->email,
                'phone' => $u->phone ?? '',
                'role' => $u->role ?: User::ROLE_USER,
                'is_disabled' => (bool) $u->is_disabled,
                'disabled_at' => $u->disabled_at?->toIso8601String(),
                'is_active' => (bool) ($meta['is_active'] ?? false),
                'last_login_at' => $u->last_login_at?->toIso8601String(),
                'last_active_at' => $meta['last_active_at'] ?? null,
                'created_at' => $u->created_at?->toIso8601String(),
                'stats' => $statsByUser[$u->id] ?? [],
            ];
        })->values();
        $longInactiveThreshold = now()->subDays(30);

        return $this->ok([
            'success' => true,
            'stats' => [
                'total_users' => $total,
                'active_users' => $active,
                'inactive_users' => max(0, $total - $active),
                'disabled_users' => $disabled,
                'admin_users' => $admins,
                'petugas_users' => $petugas,
                'never_logged_in' => $neverLoggedIn,
                'total_periods' => (int) Period::query()->count(),
                'open_periods' => $openPeriods,
                'today_periods' => $todayPeriods,
                'total_transactions' => (int) RitasiTransaction::query()->count(),
                'total_rit' => (int) (RitasiTransaction::query()->sum('rit') ?? 0),
                'total_tonase' => (float) (RitasiTransaction::query()->sum('tonase') ?? 0),
            ],
            'attention' => [
                'disabled_users' => $attentionUsers->where('is_disabled', true)->take(20)->values(),
                'never_login_users' => $attentionUsers->filter(fn ($u) => empty($u['last_login_at']))->take(20)->values(),
                'long_inactive_users' => $attentionUsers->filter(fn ($u) => ! $u['is_disabled'] && ! empty($u['last_login_at']) && now()->parse($u['last_login_at'])->lt($longInactiveThreshold))->take(20)->values(),
                'inactive_session_users' => $attentionUsers->filter(fn ($u) => $u['role'] === User::ROLE_USER && ! $u['is_active'])->take(20)->values(),
            ],
            'recent_users' => $recentUsers,
            'recent_periods' => $recentPeriods,
            'recent_transactions' => $recentTransactions,
            'petugas_recap' => $petugasRecap,
            'open_period_items' => $openPeriodItems,
            'today_period_user_ids' => $todayPeriodUserIds,
            'today_date' => $today,
        ]);
    }

    /**
     * Ambil daftar pengguna (paginated/filter/sort untuk skalabilitas).
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->select(['id', 'fullname', 'email', 'phone', 'bio', 'photo_path', 'role', 'created_at', 'updated_at', 'last_login_at', 'is_disabled', 'disabled_at']);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = '%'.strtolower($search).'%';
                $q->whereRaw('LOWER(fullname) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(phone) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(role) LIKE ?', [$like]);
            });
        }

        $role = trim((string) $request->query('role', ''));
        if (in_array($role, [User::ROLE_ADMIN, User::ROLE_USER], true)) {
            $query->where('role', $role);
        }

        $status = trim((string) $request->query('status', ''));
        $sessionThreshold = now()->subMinutes(15)->getTimestamp();
        if ($status === 'disabled') {
            $query->where('is_disabled', true);
        } elseif ($status === 'never_login') {
            $query->whereNull('last_login_at');
        } elseif ($status === 'active') {
            $query->where('is_disabled', false)
                ->whereExists(function ($sub) use ($sessionThreshold) {
                    $sub->select(DB::raw(1))
                        ->from('sessions')
                        ->whereColumn('sessions.user_id', 'users.id')
                        ->where('sessions.last_activity', '>=', $sessionThreshold);
                });
        } elseif ($status === 'inactive') {
            $query->where('is_disabled', false)
                ->whereNotExists(function ($sub) use ($sessionThreshold) {
                    $sub->select(DB::raw(1))
                        ->from('sessions')
                        ->whereColumn('sessions.user_id', 'users.id')
                        ->where('sessions.last_activity', '>=', $sessionThreshold);
                });
        }

        $sort = (string) $request->query('sort', 'default');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $sortable = ['fullname', 'email', 'role', 'last_login_at', 'created_at', 'updated_at'];
        if ($sort === 'default' || ! in_array($sort, $sortable, true)) {
            $query->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
                ->orderBy('fullname');
        } else {
            $query->orderBy($sort, $dir)->orderBy('id', 'asc');
        }

        $perPage = max(5, min(100, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $userIds = collect($paginator->items())->pluck('id')->all();
        $sessionMeta = $this->sessionMetaByUser($userIds);
        $statsByUser = $this->ritasiStatsByUser($userIds);

        $payload = collect($paginator->items())
            ->map(fn (User $user) => $this->userPayload($user, $sessionMeta[$user->id] ?? null, $statsByUser[$user->id] ?? null))
            ->values();

        return $this->ok([
            'success' => true,
            'users' => $payload,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Ambil detail satu pengguna.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = User::query()->find($id);
        if (! $user) {
            return $this->fail('Pengguna tidak ditemukan.', 404);
        }

        $sessionMeta = $this->sessionMetaByUser([$user->id]);
        $statsByUser = $this->ritasiStatsByUser([$user->id]);

        return $this->ok([
            'success' => true,
            'user' => $this->userPayload($user, $sessionMeta[$user->id] ?? null, $statsByUser[$user->id] ?? null),
        ]);
    }

    /**
     * Aktivitas/pencatatan ritasi milik pengguna (read-only monitoring).
     */
    public function activity(Request $request, int $id): JsonResponse
    {
        $user = User::query()->find($id);
        if (! $user) {
            return $this->fail('Pengguna tidak ditemukan.', 404);
        }

        $periods = Period::query()
            ->where('user_id', $user->id)
            ->withCount('transactions')
            ->withSum('transactions as total_tonase', 'tonase')
            ->withSum('transactions as total_rit', 'rit')
            ->orderByDesc('date_key')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Period $p) => [
                'period_id' => (int) $p->id,
                'date_key' => $p->date_key?->toDateString(),
                'title' => $p->title,
                'is_closed' => (bool) $p->is_closed,
                'transactions_count' => (int) ($p->transactions_count ?? 0),
                'total_rit' => (int) ($p->total_rit ?? 0),
                'total_tonase' => (float) ($p->total_tonase ?? 0),
                'updated_at' => $p->updated_at?->toIso8601String(),
            ])
            ->values();

        return $this->ok([
            'success' => true,
            'user_id' => (int) $user->id,
            'periods' => $periods,
        ]);
    }

    /**
     * Buat akun pengguna baru.
     */
    public function store(AdminStoreUserRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $email = strtolower(trim((string) $data['email']));

            if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return $this->fail('Email sudah digunakan oleh akun lain.', 409);
            }

            $user = new User;
            $user->fullname = 'Belum diisi';
            $user->email = $email;
            $user->phone = null;
            $user->password = (string) $data['password'];
            $user->bio = '';
            $user->photo_path = null;
            $user->role = User::ROLE_USER;
            $user->save();

            AuditLog::record('user.created', "Membuat akun pengguna {$user->email}", $user, [
                'role' => $user->role,
                'email' => $user->email,
            ], $request);

            return $this->ok([
                'success' => true,
                'message' => 'Akun pengguna berhasil dibuat.',
                'user' => $this->userPayload($user),
            ], 201);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal membuat akun pengguna. Silakan coba lagi.');
        }
    }

    /**
     * Perbarui data akun pengguna.
     */
    public function update(AdminUpdateUserRequest $request, int $id): JsonResponse
    {
        try {
            $user = User::query()->find($id);
            if (! $user) {
                return $this->fail('Pengguna tidak ditemukan.', 404);
            }

            $data = $request->validated();
            $isSelf = (int) $request->user()->id === (int) $user->id;

            if ($isSelf) {
                $newPassword = (string) ($data['password'] ?? '');
                if ($newPassword === '') {
                    return $this->fail('Kata sandi baru wajib diisi untuk mengubah akun Anda sendiri.', 422);
                }

                $attemptedChanges = [];
                foreach (['fullname', 'email', 'phone', 'role'] as $field) {
                    if (! array_key_exists($field, $data)) {
                        continue;
                    }
                    $incoming = $field === 'email'
                        ? strtolower(trim((string) $data[$field]))
                        : trim((string) $data[$field]);
                    $current = $field === 'email'
                        ? strtolower(trim((string) $user->email))
                        : trim((string) ($user->{$field} ?? ''));
                    if ($incoming !== $current) {
                        $attemptedChanges[] = $field;
                    }
                }

                if ($attemptedChanges !== []) {
                    return $this->fail('Anda hanya dapat mengubah kata sandi pada akun Anda sendiri. Perubahan data lain harus dilakukan oleh administrator lain.', 422);
                }

                $user->password = $newPassword;
                $user->save();

                DB::table('sessions')->where('user_id', $user->id)->delete();

                AuditLog::record('user.updated', "Memperbarui kata sandi akun sendiri {$user->email}", $user, [
                    'role' => $user->role,
                    'password_changed' => true,
                    'self_password_only' => true,
                ], $request);

                return $this->ok([
                    'success' => true,
                    'message' => 'Kata sandi akun Anda berhasil diperbarui. Silakan login kembali.',
                    'user' => $this->userPayload($user->fresh()),
                ]);
            }

            if (! $isSelf && (bool) ($data['password_only'] ?? false)) {
                $newPassword = (string) ($data['password'] ?? '');
                if ($newPassword === '') {
                    return $this->fail('Kata sandi baru wajib diisi.', 422);
                }

                $user->password = $newPassword;
                $user->save();

                DB::table('sessions')->where('user_id', $user->id)->delete();

                AuditLog::record('user.updated', "Memperbarui kata sandi pengguna {$user->email}", $user, [
                    'password_changed' => true,
                    'password_only' => true,
                ], $request);

                return $this->ok([
                    'success' => true,
                    'message' => 'Kata sandi pengguna berhasil diperbarui.',
                    'user' => $this->userPayload($user->fresh()),
                ]);
            }

            $email = strtolower(trim((string) $data['email']));
            $newRole = (string) $data['role'];

            $emailTaken = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->where('id', '!=', $user->id)
                ->exists();
            if ($emailTaken) {
                return $this->fail('Email sudah digunakan oleh akun lain.', 409);
            }

            if ($user->isAdmin() && $newRole !== User::ROLE_ADMIN && $this->isLastActiveAdmin($user->id)) {
                return $this->fail('Tidak dapat menurunkan role administrator terakhir yang masih aktif.', 422);
            }

            $user->fullname = trim((string) $data['fullname']);
            $user->email = $email;
            $user->phone = trim((string) ($data['phone'] ?? ''));
            $user->role = $newRole;

            $newPassword = (string) ($data['password'] ?? '');
            $passwordChanged = $newPassword !== '';
            if ($passwordChanged) {
                $user->password = $newPassword;
            }

            $user->save();

            if ($passwordChanged) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            AuditLog::record('user.updated', "Memperbarui akun pengguna {$user->email}", $user, [
                'role' => $user->role,
                'password_changed' => $passwordChanged,
            ], $request);

            return $this->ok([
                'success' => true,
                'message' => 'Akun pengguna berhasil diperbarui.',
                'user' => $this->userPayload($user->fresh()),
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal memperbarui akun pengguna. Silakan coba lagi.');
        }
    }

    /**
     * Hapus akun pengguna.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $user = User::query()->find($id);
            if (! $user) {
                return $this->fail('Pengguna tidak ditemukan.', 404);
            }

            if ((int) $request->user()->id === (int) $user->id) {
                return $this->fail('Anda tidak dapat menghapus akun Anda sendiri.', 422);
            }

            if ($user->isAdmin() && $this->isLastActiveAdmin($user->id)) {
                return $this->fail('Tidak dapat menghapus administrator terakhir yang masih aktif.', 422);
            }

            $hasOperationalData = Period::query()->where('user_id', $user->id)->exists()
                || RitasiTransaction::query()->where('user_id', $user->id)->exists();
            if ($hasOperationalData) {
                return $this->fail('Akun memiliki data operasional dan tidak dapat dihapus. Nonaktifkan akun untuk menjaga integritas data.', 422);
            }

            $userEmail = $user->email;
            $userId = $user->id;
            DB::transaction(function () use ($user) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->delete();
            });

            AuditLog::record('user.deleted', "Menghapus akun pengguna {$userEmail}", null, [
                'target_user_id' => $userId,
                'email' => $userEmail,
            ], $request);

            return $this->ok([
                'success' => true,
                'message' => 'Akun pengguna berhasil dihapus.',
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal menghapus akun pengguna. Silakan coba lagi.');
        }
    }

    /**
     * Aktifkan/nonaktifkan akun pengguna (status akun permanen).
     */
    public function toggleDisabled(Request $request, int $id): JsonResponse
    {
        try {
            $user = User::query()->find($id);
            if (! $user) {
                return $this->fail('Pengguna tidak ditemukan.', 404);
            }

            if ((int) $request->user()->id === (int) $user->id) {
                return $this->fail('Anda tidak dapat menonaktifkan akun Anda sendiri.', 422);
            }

            $willDisable = ! $user->isDisabled();
            if ($willDisable && $user->isAdmin()) {
                $otherActiveAdminExists = User::query()
                    ->where('role', User::ROLE_ADMIN)
                    ->where('id', '!=', $user->id)
                    ->where('is_disabled', false)
                    ->exists();
                if (! $otherActiveAdminExists) {
                    return $this->fail('Tidak dapat menonaktifkan administrator terakhir yang masih aktif.', 422);
                }
            }

            $user->forceFill([
                'is_disabled' => $willDisable,
                'disabled_at' => $willDisable ? now() : null,
            ])->save();

            if ($willDisable) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            AuditLog::record($willDisable ? 'user.disabled' : 'user.enabled', ($willDisable ? 'Menonaktifkan' : 'Mengaktifkan kembali')." akun pengguna {$user->email}", $user, [
                'is_disabled' => $willDisable,
            ], $request);

            return $this->ok([
                'success' => true,
                'message' => $willDisable ? 'Akun pengguna berhasil dinonaktifkan.' : 'Akun pengguna berhasil diaktifkan kembali.',
                'user' => $this->userPayload($user->fresh()),
            ]);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Gagal mengubah status akun pengguna. Silakan coba lagi.');
        }
    }

    private function isLastActiveAdmin(int $userId): bool
    {
        return User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('is_disabled', false)
            ->where('id', '!=', $userId)
            ->doesntExist();
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array{is_active:bool,last_active_at:?string}>
     */
    private function sessionMetaByUser(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = DB::table('sessions')
            ->selectRaw('user_id, MAX(last_activity) as last_activity')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get();

        $threshold = now()->subMinutes(15)->getTimestamp();
        $meta = [];
        foreach ($rows as $row) {
            $last = $row->last_activity ? (int) $row->last_activity : null;
            $meta[(int) $row->user_id] = [
                'is_active' => $last !== null && $last >= $threshold,
                'last_active_at' => $last ? now()->setTimestamp($last)->toIso8601String() : null,
            ];
        }

        return $meta;
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<string, mixed>>
     */
    private function ritasiStatsByUser(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $periods = DB::table('periods')
            ->selectRaw('user_id, COUNT(*) as periods_count, MAX(updated_at) as last_period_at')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $tx = DB::table('ritasi_transactions')
            ->selectRaw('user_id, COUNT(*) as transactions_count, COALESCE(SUM(rit),0) as total_rit, COALESCE(SUM(tonase),0) as total_tonase, MAX(updated_at) as last_tx_at')
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $stats = [];
        foreach ($userIds as $id) {
            $p = $periods->get($id);
            $t = $tx->get($id);
            $stats[(int) $id] = [
                'periods_count' => (int) ($p->periods_count ?? 0),
                'transactions_count' => (int) ($t->transactions_count ?? 0),
                'total_rit' => (int) ($t->total_rit ?? 0),
                'total_tonase' => (float) ($t->total_tonase ?? 0),
                'last_period_at' => isset($p->last_period_at) ? (string) $p->last_period_at : null,
                'last_transaction_at' => isset($t->last_tx_at) ? (string) $t->last_tx_at : null,
            ];
        }

        return $stats;
    }

    /**
     * @param  array<string, mixed>|null  $sessionMeta
     * @param  array<string, mixed>|null  $stats
     * @return array<string, mixed>
     */
    private function userPayload(User $user, ?array $sessionMeta = null, ?array $stats = null): array
    {
        $sessionMeta ??= $this->sessionMetaByUser([$user->id])[$user->id] ?? ['is_active' => false, 'last_active_at' => null];
        $stats ??= $this->ritasiStatsByUser([$user->id])[$user->id] ?? null;

        return [
            'id' => (int) $user->id,
            'fullname' => $user->fullname,
            'email' => $user->email,
            'phone' => $user->phone ?? '',
            'bio' => $user->bio ?? '',
            'photo' => $user->photo_path ?: User::DEFAULT_PHOTO,
            'role' => $user->role ?: User::ROLE_USER,
            'is_active' => (bool) ($sessionMeta['is_active'] ?? false),
            'is_disabled' => (bool) $user->is_disabled,
            'disabled_at' => $user->disabled_at?->toIso8601String(),
            'last_active_at' => $sessionMeta['last_active_at'] ?? null,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'created_at' => $user->created_at?->toIso8601String(),
            'updated_at' => $user->updated_at?->toIso8601String(),
            'stats' => $stats,
        ];
    }
}
