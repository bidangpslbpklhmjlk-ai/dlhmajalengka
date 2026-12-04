<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mirror tabel periods dari db_ritasi.sql.
// Catatan: TIDAK ada kolom created_at — pasangan timestamp-nya saved_at & updated_at
// (sudah ditangani di model Period lewat konstanta CREATED_AT = 'saved_at').
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (Schema::hasTable('periods')) {
            return;
        }

        Schema::create('periods', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->string('title', 100);
            $table->date('date_key');
            $table->boolean('is_closed')->default(false);
            $table->timestamp('saved_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique('date_key', 'uk_periods_date_key');
        });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
