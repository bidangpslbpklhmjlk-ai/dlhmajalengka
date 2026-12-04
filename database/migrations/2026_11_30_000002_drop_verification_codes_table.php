<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus tabel kode verifikasi email yang sudah tidak digunakan.
 */
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (! Schema::hasTable('verification_codes')) {
            return;
        }

        Schema::dropIfExists('verification_codes');
    }

    /**
     * Membatalkan migrasi database dengan struktur kosong sesuai migrasi awal.
     */
    public function down(): void
    {
        if (Schema::hasTable('verification_codes')) {
            return;
        }

        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email', 100)->index();
            $table->string('purpose', 50)->index();
            $table->string('code_hash', 255);
            $table->json('payload')->nullable();
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'purpose']);
        });
    }
};
