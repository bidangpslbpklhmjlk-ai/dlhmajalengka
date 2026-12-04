<?php

namespace Database\Seeders;

use App\Models\CategoryTruck;
use App\Models\Truck;
use Illuminate\Database\Seeder;

// Seeder master armada — firstOrCreate by nopol (unique de-facto), aman di DB eksisting.
class TruckSeeder extends Seeder
{
    /**
     * Mengisi data awal aplikasi/database.
     */
    public function run(): void
    {
        $trucks = [
            // [nopol, sopir, kategori]
            ['E 8175 U', 'IRMAN MURJANI', 'ARM ROLL'],
            ['E 8214 U', 'UKIN', 'ARM ROLL'],
            ['E 8197 U', 'ANANG', 'ARM ROLL'],
            ['E 8261 U', 'EMAN N', 'ARM ROLL'],
            ['E 8260 U', 'DADAN', 'ARM ROLL'],
            ['E 8213 U', 'DIDIN', 'ARM ROLL'],
            ['E 8258 U', 'ARTIM', 'ARM ROLL'],
            ['E 8150 U', 'YAYAT S', 'ARM ROLL'],
            ['E 8247 U', 'ENDANG', 'ARM ROLL'],
            ['E 8116 U', 'ERIS', 'D TRUCK'],
            ['E 8117 U', 'WAWAN', 'D TRUCK'],
            ['E 8147 U', 'RAMDANI', 'D TRUCK'],
            ['E 8259 U', 'ANDI', 'D TRUCK'],
            ['E 9331 XX', 'ASEP BENI', 'APV'],
        ];

        foreach ($trucks as [$nopol, $sopir, $categoryName]) {
            $category = CategoryTruck::where('name', $categoryName)->first();

            if (! $category) {
                continue;
            }

            Truck::firstOrCreate(
                ['nopol' => $nopol],
                ['category_id' => $category->id, 'sopir' => $sopir, 'is_active' => true]
            );
        }
    }
}
