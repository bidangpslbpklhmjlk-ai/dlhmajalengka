<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mirror tabel categories_truck dari db_ritasi.sql.
// Guard hasTable: di DB eksisting tabel sudah ada -> migration no-op (data aman);
// di DB kosong -> dibuat identik dengan dump asli.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (Schema::hasTable('categories_truck')) {
            return;
        }

        Schema::create('categories_truck', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->string('name', 50);
            $table->integer('priority_order')->default(5);
            $table->decimal('tonase_factor', 3, 2)->default(2.5);
            $table->timestamp('created_at')->useCurrent();

            $table->unique('name', 'uk_categories_name');
        });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories_truck');
    }
};
