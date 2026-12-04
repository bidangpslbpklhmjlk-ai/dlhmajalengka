<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/** Harden auth storage by hashing legacy passwords and API tokens. */
return new class extends Migration
{
    /**
     * Simpan hash token API dan konversi password plaintext lama ke hash.
     * Token lama tetap valid lewat kolom hash, sehingga nilai plaintext bisa
     * dihapus dari database setelah backfill.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('api_token_hash', 64)->nullable()->after('api_token');
        });

        DB::table('users')->orderBy('id')->each(function (object $user): void {
            $updates = [];

            $password = (string) ($user->password ?? '');
            if ($password !== '' && ! preg_match('/^\$(2[aby]|argon2)/', $password)) {
                $updates['password'] = Hash::make($password);
            }

            if (! empty($user->api_token)) {
                $updates['api_token_hash'] = hash('sha256', (string) $user->api_token);
                $updates['api_token'] = null;
            }

            if ($updates !== []) {
                DB::table('users')->where('id', $user->id)->update($updates);
            }
        });
    }

    /**
     * Hash password tidak dapat dikembalikan ke plaintext; hanya kolom hash
     * token yang dihapus. Token lama tetap dapat dipakai lewat kolom lama bila
     * ada baris yang belum ter-backfill.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('api_token_hash');
        });
    }
};
