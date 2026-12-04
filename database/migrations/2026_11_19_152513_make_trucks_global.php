<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Master armada menjadi global (shared) untuk seluruh user:
// - Duplikat truk berdasarkan nopol digabung ke satu baris kanonik.
// - Transaksi yang menunjuk duplikat dipindah ke baris kanonik agar tetap
//   terhubung ke master (nopol/sopir historis tetap di kolom snapshot).
// - Kolom trucks.user_id & index per-user dihapus; data operasional
//   (periods, ritasi_transactions, ritasi_sources) tetap memakai user_id.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (! Schema::hasTable('trucks')) {
            return;
        }

        // 1. Normalisasi nopol agar pencarian UPPER(nopol) konsisten.
        DB::table('trucks')->update(['nopol' => DB::raw('UPPER(TRIM(nopol))')]);

        // 2. Gabungkan duplikat: pertahankan baris aktif dengan id terkecil.
        $duplicateNopols = DB::table('trucks')
            ->select('nopol')
            ->groupBy('nopol')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('nopol');

        foreach ($duplicateNopols as $nopol) {
            $ids = DB::table('trucks')
                ->where('nopol', $nopol)
                ->orderByDesc('is_active')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $canonicalId = array_shift($ids);

            if ($canonicalId === null || empty($ids)) {
                continue;
            }

            // Pindahkan transaksi ke truk kanonik SEBELUM duplikat dihapus,
            // agar FK ON DELETE SET NULL tidak memutus tautan riwayat.
            DB::table('ritasi_transactions')
                ->whereIn('truck_id', $ids)
                ->update(['truck_id' => $canonicalId]);

            DB::table('trucks')->whereIn('id', $ids)->delete();
        }

        // 3. Hapus kepemilikan per-user pada master truk.
        if (Schema::hasColumn('trucks', 'user_id')) {
            if (Schema::hasIndex('trucks', 'idx_trucks_user_id')) {
                Schema::table('trucks', function (Blueprint $table) {
                    $table->dropIndex('idx_trucks_user_id');
                });
            }

            Schema::table('trucks', function (Blueprint $table) {
                $table->dropColumn('user_id');
            });
        }

        // 4. Index pencarian global berdasarkan nopol.
        if (! Schema::hasIndex('trucks', 'idx_trucks_nopol')) {
            Schema::table('trucks', function (Blueprint $table) {
                $table->index('nopol', 'idx_trucks_nopol');
            });
        }
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        if (! Schema::hasTable('trucks')) {
            return;
        }

        if (! Schema::hasColumn('trucks', 'user_id')) {
            Schema::table('trucks', function (Blueprint $table) {
                $table->integer('user_id')->nullable()->index('idx_trucks_user_id');
            });
        }

        // Best-effort: kembalikan kepemilikan ke user pertama. Duplikat yang
        // sudah digabung tidak dapat dipulihkan.
        $ownerId = (int) (DB::table('users')->orderBy('id')->value('id') ?? 0);
        if ($ownerId > 0) {
            DB::table('trucks')->whereNull('user_id')->update(['user_id' => $ownerId]);
        }

        if (Schema::hasIndex('trucks', 'idx_trucks_nopol')) {
            Schema::table('trucks', function (Blueprint $table) {
                $table->dropIndex('idx_trucks_nopol');
            });
        }
    }
};
