<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mirror tabel ritasi_sources dari db_ritasi.sql.
// FK: transaction_id -> ritasi_transactions.id ON DELETE CASCADE ON UPDATE CASCADE.
// Tabel ini TIDAK memiliki kolom timestamp (model: $timestamps = false).
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (Schema::hasTable('ritasi_sources')) {
            return;
        }

        Schema::create('ritasi_sources', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->integer('transaction_id');
            $table->string('source_name', 255)->default('');
            $table->integer('source_order')->default(1);

            $table->index('transaction_id', 'fk_sources_transaction');
            $table->foreign('transaction_id', 'fk_sources_transaction')
                ->references('id')->on('ritasi_transactions')
                ->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        Schema::dropIfExists('ritasi_sources');
    }
};
