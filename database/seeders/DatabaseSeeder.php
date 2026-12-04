<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeder utama untuk mengisi data master/referensi SIPERIT.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Seed data SIPERIT. Pola firstOrCreate = aman untuk DB eksisting
     * (tidak menduplikasi dan tidak mengubah data lama).
     */
    public function run(): void
    {
        // Jalankan seeder master sesuai urutan dependensi.
        $this->call([
            CategoryTruckSeeder::class,
            TruckSeeder::class,
            UserSeeder::class,
        ]);
    }
}
