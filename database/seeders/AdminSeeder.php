<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Admin;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Kredensial sementara. Super admin yang sudah ada tidak akan diubah.
        $admins = [
            [
                'name'     => 'Super Admin DLH',
                'username' => 'superadmin',
                'email'    => 'admin@dlh.majalengkakab.go.id',
                'password' => 'admin123',
                'role'     => Admin::ROLE_SUPER_ADMIN,
            ],
            [
                'name'     => 'Admin Bidang PPLH',
                'username' => 'pplh',
                'email'    => 'pplh@dlh.majalengkakab.go.id',
                'password' => 'dlh12345',
                'role'     => Admin::BIDANG_PPLH,
            ],
            [
                'name'     => 'Admin Bidang PPKLH',
                'username' => 'ppklh',
                'email'    => 'ppklh@dlh.majalengkakab.go.id',
                'password' => 'dlh12345',
                'role'     => Admin::BIDANG_PPKLH,
            ],
            [
                'name'     => 'Admin Bidang PSLB3PKLH',
                'username' => 'pslb3pklh',
                'email'    => 'pslb3pklh@dlh.majalengkakab.go.id',
                'password' => 'dlh12345',
                'role'     => Admin::BIDANG_PSLB3PKLH,
            ],
        ];

        foreach ($admins as $data) {
            // Password otomatis di-hash oleh cast pada model Admin.
            Admin::firstOrCreate(
                ['username' => $data['username']],
                $data
            );
        }
    }
}
