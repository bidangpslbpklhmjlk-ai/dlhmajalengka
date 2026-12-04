<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambahkan kolom role untuk manajemen hak akses pengguna.
 */
return new class extends Migration
{
    /**
     * Menjalankan migrasi database.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('user')->after('email')->index();
            });
        }

        // Bootstrap aman: akun administrator yang sudah ada dipertahankan sebagai admin.
        DB::table('users')
            ->where(function ($query) {
                $query->where('id', 1)
                    ->orWhere('bio', 'like', '%Administrator%');
            })
            ->update(['role' => 'admin']);

        // Pastikan selalu ada minimal satu admin jika tabel tidak kosong.
        $hasAdmin = DB::table('users')->where('role', 'admin')->exists();
        if (! $hasAdmin) {
            $firstId = DB::table('users')->orderBy('id')->value('id');
            if ($firstId) {
                DB::table('users')->where('id', $firstId)->update(['role' => 'admin']);
            }
        }
    }

    /**
     * Membatalkan migrasi database.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('role');
            });
        }
    }
};
