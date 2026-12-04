<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Token API per user: dipakai frontend (header Authorization: Bearer ..)
// agar backend dapat menentukan pemilik data tanpa mempercayai parameter
// user_id dari klien. User lama mendapat token saat login berikutnya.
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'api_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('api_token', 64)->nullable()->unique('uk_users_api_token');
            });
        }
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'api_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('uk_users_api_token');
                $table->dropColumn('api_token');
            });
        }
    }
};
