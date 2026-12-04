<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mirror tabel users dari db_ritasi.sql (skema SIPERIT, bukan skema Laravel bawaan).
// Password hash bcrypt ATAU plaintext untuk kompatibilitas seed lama (dihapus
// setelah seeder meng-hash seluruh akun). Model App\Models\User menangani ini.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            return;
        }

        Schema::create('users', function (Blueprint $table) {
            $table->integer('id')->autoIncrement();
            $table->string('fullname', 100);
            $table->string('email', 100);
            $table->string('phone', 20)->nullable();
            $table->string('password', 255);
            $table->text('bio')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique('email', 'uk_users_email');
        });
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
