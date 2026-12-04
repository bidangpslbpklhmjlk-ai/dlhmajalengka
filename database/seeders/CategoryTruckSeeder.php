<?php

namespace Database\Seeders;

use App\Models\CategoryTruck;
use Illuminate\Database\Seeder;

// Seeder kategori armada — firstOrCreate agar aman dijalankan pada DB
// yang sudah berisi data (tidak menduplikasi, tidak mengubah baris eksisting).
class CategoryTruckSeeder extends Seeder
{
    /**
     * Mengisi data awal aplikasi/database.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'ARM ROLL', 'priority_order' => 1, 'tonase_factor' => 2.5],
            ['name' => 'D TRUCK', 'priority_order' => 2, 'tonase_factor' => 2.5],
            ['name' => 'APV', 'priority_order' => 3, 'tonase_factor' => 1.0],
            ['name' => 'BECAK MOTOR', 'priority_order' => 4, 'tonase_factor' => 0.5],
            ['name' => 'LAINNYA', 'priority_order' => 5, 'tonase_factor' => 2.5],
        ];

        foreach ($categories as $category) {
            CategoryTruck::firstOrCreate(
                ['name' => $category['name']],
                ['priority_order' => $category['priority_order'], 'tonase_factor' => $category['tonase_factor']]
            );
        }
    }
}
