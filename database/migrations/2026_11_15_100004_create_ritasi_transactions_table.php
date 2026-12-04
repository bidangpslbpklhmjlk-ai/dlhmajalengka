<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mirror tabel ritasi_transactions dari db_ritasi.sql.
// FK: period_id -> periods.id (CASCADE/CASCADE), truck_id -> trucks.id (SET NULL/CASCADE).
// nopol_snapshot & sopir_snapshot = denormalisasi historis, wajib dipertahankan.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (Schema::hasTable('ritasi_transactions')) {
            return;
        }

        Schema::create('ritasi_transactions', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->integer('period_id');
            $table->integer('truck_id')->nullable();
            $table->string('nopol_snapshot', 15);
            $table->string('sopir_snapshot', 100);
            $table->integer('rit')->default(0);
            $table->decimal('tonase', 8, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('period_id', 'fk_transactions_period');
            $table->index('truck_id', 'fk_transactions_truck');
            $table->foreign('period_id', 'fk_transactions_period')
                ->references('id')->on('periods')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('truck_id', 'fk_transactions_truck')
                ->references('id')->on('trucks')
                ->onDelete('set null')->onUpdate('cascade');
        });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        Schema::dropIfExists('ritasi_transactions');
    }
};
