<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Pemilik ritasi & sumber sampah juga disimpan langsung sebagai user_id.
// Data lama di-backfill dari header periode/transaksi induknya; tidak ada
// baris yang dihapus atau diubah nilainya selain kolom baru ini.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('ritasi_transactions', 'user_id')) {
            Schema::table('ritasi_transactions', function (Blueprint $table) {
                $table->integer('user_id')->nullable()->index('idx_ritasi_transactions_user_id');
            });
        }

        if (! Schema::hasColumn('ritasi_sources', 'user_id')) {
            Schema::table('ritasi_sources', function (Blueprint $table) {
                $table->integer('user_id')->nullable()->index('idx_ritasi_sources_user_id');
            });
        }

        $owners = [];

        DB::table('ritasi_transactions')
            ->select(['id', 'period_id'])
            ->whereNull('user_id')
            ->orderBy('id')
            ->chunkById(500, function ($transactions) use (&$owners) {
                $periodIds = $transactions->pluck('period_id')->filter()->unique()->all();

                if ($periodIds !== []) {
                    $owners += DB::table('periods')->whereIn('id', $periodIds)->pluck('user_id', 'id')->all();
                }

                foreach ($transactions as $transaction) {
                    $ownerId = $owners[$transaction->period_id] ?? null;
                    if ($ownerId !== null) {
                        DB::table('ritasi_transactions')->where('id', $transaction->id)->update(['user_id' => $ownerId]);
                    }
                }
            });

        $transactionOwners = DB::table('ritasi_transactions')
            ->whereNotNull('user_id')
            ->pluck('user_id', 'id')
            ->all();

        DB::table('ritasi_sources')
            ->select(['id', 'transaction_id'])
            ->whereNull('user_id')
            ->orderBy('id')
            ->chunkById(500, function ($sources) use ($transactionOwners) {
                foreach ($sources as $source) {
                    $ownerId = $transactionOwners[$source->transaction_id] ?? null;
                    if ($ownerId !== null) {
                        DB::table('ritasi_sources')->where('id', $source->id)->update(['user_id' => $ownerId]);
                    }
                }
            });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        if (Schema::hasColumn('ritasi_sources', 'user_id')) {
            Schema::table('ritasi_sources', function (Blueprint $table) {
                $table->dropIndex('idx_ritasi_sources_user_id');
                $table->dropColumn('user_id');
            });
        }

        if (Schema::hasColumn('ritasi_transactions', 'user_id')) {
            Schema::table('ritasi_transactions', function (Blueprint $table) {
                $table->dropIndex('idx_ritasi_transactions_user_id');
                $table->dropColumn('user_id');
            });
        }
    }
};
