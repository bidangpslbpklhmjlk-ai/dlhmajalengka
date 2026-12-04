<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Throwable;

/**
 * Membaca config/admin_menu.php, menghitung jumlah data tiap menu dari database,
 * dan menyediakannya untuk sidebar maupun dashboard.
 */
class AdminMenu
{
    /** Grup menu beserta item-itemnya (item yang route-nya belum ada otomatis dilewati). */
    public static function groups(): array
    {
        $groups = [];

        $admin = Auth::guard('admin')->user();
        $role = $admin?->role;

        foreach (config('admin_menu', []) as $groupKey => $group) {
            $items = array_values(array_filter(
                $group['items'] ?? [],
                function ($item) use ($role) {
                    if (! isset($item['route']) || ! Route::has($item['route'])) {
                        return false;
                    }

                    // Tanpa login (mis. dari console) semua menu tetap tampil.
                    if ($role === null) {
                        return true;
                    }

                    if ($role === \App\Models\Admin::ROLE_SUPER_ADMIN) {
                        return true;
                    }

                    // Menu tanpa keterangan bidang dikhususkan untuk super admin.
                    return ($item['bidang'] ?? \App\Models\Admin::ROLE_SUPER_ADMIN) === $role;
                }
            ));

            if ($items) {
                $groups[$groupKey] = $group + ['key' => $groupKey];
                $groups[$groupKey]['items'] = $items;
            }
        }

        return $groups;
    }

    /** Jumlah data satu menu langsung dari database. */
    public static function count(array $item): int
    {
        $model = $item['model'] ?? null;

        if (! $model || ! class_exists($model)) {
            return 0;
        }

        try {
            $query = $model::query();

            if (! empty($item['exclude_draft'])) {
                $query->where('status', '!=', 'Draf');
            }

            return (int) $query->count();
        } catch (Throwable $e) {
            report($e);
            return 0;
        }
    }

    /** Semua item datar + jumlahnya, dikelompokkan untuk dashboard. */
    public static function withCounts(): array
    {
        $result = [];

        foreach (self::groups() as $groupKey => $group) {
            foreach ($group['items'] as &$item) {
                $item['jumlah'] = self::count($item);
            }
            unset($item);

            $group['total'] = array_sum(array_column($group['items'], 'jumlah'));
            $result[$groupKey] = $group;
        }

        return $result;
    }
}
