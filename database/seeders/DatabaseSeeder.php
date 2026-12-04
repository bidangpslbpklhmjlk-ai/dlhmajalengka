<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('ADMIN_DEFAULT_PASSWORD');

        if (is_string($adminPassword) && $adminPassword !== '') {
            User::updateOrCreate(
                ['email' => 'admin@dlhmajalengka.go.id'],
                [
                    'name' => 'Petugas DLH Majalengka',
                    'password' => Hash::make($adminPassword),
                    'is_admin' => true,
                    'approved_at' => now(),
                ]
            );
        } else {
            Log::warning('Admin account was not seeded because ADMIN_DEFAULT_PASSWORD is not configured.');
        }

        $this->call(WajibPajakSeeder::class);
    }
}
