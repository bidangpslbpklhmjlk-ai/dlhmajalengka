<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Pemisahan data antar-user:
// - periods.user_id & trucks.user_id = pemilik data.
// - Unik tanggal periode diubah dari global menjadi per user, sehingga dua
//   user dapat mencatat periode pada tanggal yang sama tanpa saling menimpa.
// - Seluruh data lama dipertahankan: di-backfill ke pemilik default (user
//   dengan id terkecil / akun admin yang sudah ada). Tidak ada baris dihapus.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('periods', 'user_id')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->integer('user_id')->nullable()->index('idx_periods_user_id');
            });
        }

        if (! Schema::hasColumn('trucks', 'user_id')) {
            Schema::table('trucks', function (Blueprint $table) {
                $table->integer('user_id')->nullable()->index('idx_trucks_user_id');
            });
        }

        // Pemilik data lama: akun pertama yang sudah ada (admin).
        $ownerId = (int) (DB::table('users')->orderBy('id')->value('id') ?? 0);
        if ($ownerId > 0) {
            DB::table('periods')->whereNull('user_id')->update(['user_id' => $ownerId]);
            DB::table('trucks')->whereNull('user_id')->update(['user_id' => $ownerId]);
        }

        // Tanggal unik per user, bukan unik global.
        if (Schema::hasIndex('periods', 'uk_periods_date_key')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->dropUnique('uk_periods_date_key');
            });
        }

        if (! Schema::hasIndex('periods', 'uk_periods_user_date')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->unique(['user_id', 'date_key'], 'uk_periods_user_date');
            });
        }
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        if (Schema::hasIndex('periods', 'uk_periods_user_date')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->dropUnique('uk_periods_user_date');
            });
        }

        if (! Schema::hasIndex('periods', 'uk_periods_date_key')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->unique('date_key', 'uk_periods_date_key');
            });
        }

        if (Schema::hasColumn('trucks', 'user_id')) {
            Schema::table('trucks', function (Blueprint $table) {
                $table->dropIndex('idx_trucks_user_id');
                $table->dropColumn('user_id');
            });
        }

        if (Schema::hasColumn('periods', 'user_id')) {
            Schema::table('periods', function (Blueprint $table) {
                $table->dropIndex('idx_periods_user_id');
                $table->dropColumn('user_id');
            });
        }
    }
};
