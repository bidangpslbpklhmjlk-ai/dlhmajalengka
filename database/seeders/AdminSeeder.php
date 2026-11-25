<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::create([
            'name'     => 'Super Admin DLH',
            'username' => 'superadmin',
            'email'    => 'admin@dlh.majalengkakab.go.id',
            'password' => 'admin123', // Pasif di-hash otomatis oleh Model
            'role'     => 'super_admin',
        ]);
    }
}