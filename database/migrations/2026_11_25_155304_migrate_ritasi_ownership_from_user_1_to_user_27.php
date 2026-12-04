<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alihkan seluruh data pencatatan ritasi dari user_id=1 ke user_id=27.
     * Data transaksi/sumber tidak dihapus/dibuat ulang; konflik date_key period
     * diselesaikan dengan memindahkan transaksi/sumber ke period user 27 yang ada.
     */
    public function up(): void
    {
        if (! Schema::hasTable('periods') || ! Schema::hasTable('ritasi_transactions') || ! Schema::hasTable('ritasi_sources')) {
            return;
        }

        $fromUserId = 1;
        $toUserId = 27;

        $fromExists = DB::table('users')->where('id', $fromUserId)->exists();
        $toExists = DB::table('users')->where('id', $toUserId)->exists();
        if (! $fromExists || ! $toExists) {
            Log::warning('Migrasi kepemilikan ritasi dilewati: user sumber/tujuan tidak ditemukan.', [
                'from' => $fromUserId,
                'to' => $toUserId,
                'from_exists' => $fromExists,
                'to_exists' => $toExists,
            ]);

            return;
        }

        $before = $this->counts($fromUserId, $toUserId);
        Log::info('Migrasi kepemilikan ritasi: sebelum', $before);

        DB::transaction(function () use ($fromUserId, $toUserId) {
            // Kunci baris periode terkait agar pemeriksaan konflik konsisten.
            $fromQuery = DB::table('periods')->where('user_id', $fromUserId);
            $fromPeriods = DB::connection()->getDriverName() === 'sqlite' ? $fromQuery->get() : $fromQuery->lockForUpdate()->get();
            if ($fromPeriods->isEmpty()) {
                // Tetap pastikan transaksi/sumber user 1 (jika ada) ikut dialihkan.
                DB::table('ritasi_transactions')->where('user_id', $fromUserId)->update(['user_id' => $toUserId, 'updated_at' => now()]);
                DB::table('ritasi_sources')->where('user_id', $fromUserId)->update(['user_id' => $toUserId]);

                return;
            }

            $toQuery = DB::table('periods')->where('user_id', $toUserId);
            $toPeriodsByDate = (DB::connection()->getDriverName() === 'sqlite' ? $toQuery->get() : $toQuery->lockForUpdate()->get())
                ->keyBy('date_key');

            foreach ($fromPeriods as $period) {
                $conflict = $toPeriodsByDate->get($period->date_key);
                if ($conflict) {
                    // Konflik unique (user_id, date_key): pindahkan data pencatatan ke period tujuan.
                    $txIds = DB::table('ritasi_transactions')->where('period_id', $period->id)->pluck('id')->all();
                    if ($txIds !== []) {
                        DB::table('ritasi_transactions')
                            ->whereIn('id', $txIds)
                            ->update([
                                'period_id' => $conflict->id,
                                'user_id' => $toUserId,
                                'updated_at' => now(),
                            ]);
                        DB::table('ritasi_sources')
                            ->whereIn('transaction_id', $txIds)
                            ->update(['user_id' => $toUserId]);
                    }
                    // Header period lama yang sudah kosong dihapus agar tidak ada duplikat.
                    DB::table('periods')->where('id', $period->id)->delete();
                } else {
                    DB::table('periods')->where('id', $period->id)->update(['user_id' => $toUserId, 'updated_at' => now()]);
                }
            }

            // Pastikan semua baris pencatatan milik user 1 berpindah, termasuk yang tidak terikat period.
            DB::table('ritasi_transactions')->where('user_id', $fromUserId)->update(['user_id' => $toUserId, 'updated_at' => now()]);
            DB::table('ritasi_sources')->where('user_id', $fromUserId)->update(['user_id' => $toUserId]);
        });

        $after = $this->counts($fromUserId, $toUserId);
        Log::info('Migrasi kepemilikan ritasi: sesudah', $after);

        $movedPeriods = ($before['periods_from'] ?? 0);
        $movedTx = ($before['tx_from'] ?? 0);
        $movedSrc = ($before['src_from'] ?? 0);
        if (($after['periods_from'] ?? 0) !== 0 || ($after['tx_from'] ?? 0) !== 0 || ($after['src_from'] ?? 0) !== 0) {
            throw new RuntimeException('Migrasi kepemilikan ritasi tidak konsisten: masih ada data user sumber.');
        }

        Log::info('Migrasi kepemilikan ritasi selesai.', [
            'moved_periods' => $movedPeriods,
            'moved_transactions' => $movedTx,
            'moved_sources' => $movedSrc,
            'to_periods_after' => $after['periods_to'] ?? 0,
            'to_tx_after' => $after['tx_to'] ?? 0,
            'to_src_after' => $after['src_to'] ?? 0,
        ]);
    }

    /**
     * Rollback best-effort tidak dilakukan otomatis karena pemetaan konflik
     * bisa ambigu setelah operasi lanjut; gunakan backup sebelum migrasi produksi.
     */
    public function down(): void
    {
        Log::warning('Down migration kepemilikan ritasi tidak otomatis. Pulihkan dari backup bila diperlukan.');
    }

    /**
     * @return array<string, int>
     */
    private function counts(int $fromUserId, int $toUserId): array
    {
        return [
            'periods_from' => (int) DB::table('periods')->where('user_id', $fromUserId)->count(),
            'periods_to' => (int) DB::table('periods')->where('user_id', $toUserId)->count(),
            'tx_from' => (int) DB::table('ritasi_transactions')->where('user_id', $fromUserId)->count(),
            'tx_to' => (int) DB::table('ritasi_transactions')->where('user_id', $toUserId)->count(),
            'src_from' => (int) DB::table('ritasi_sources')->where('user_id', $fromUserId)->count(),
            'src_to' => (int) DB::table('ritasi_sources')->where('user_id', $toUserId)->count(),
        ];
    }
};
