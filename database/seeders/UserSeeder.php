<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder akun pengguna.
 *
 * Sengaja tidak membuat akun default/kredensial hardcode.
 * Akun pengguna dikelola lewat proses registrasi atau pengelolaan data yang sah di database.
 */
class UserSeeder extends Seeder
{
    /**
     * Menjalankan seeder user tanpa membuat akun default hardcode.
     */
    public function run(): void
    {
        // Tidak ada akun default yang dibuat otomatis agar kredensial tidak terekspos di source code.
    }
}
