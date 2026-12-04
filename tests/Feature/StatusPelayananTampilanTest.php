<?php

namespace Tests\Feature;

use App\Models\Admin;
use Tests\TestCase;

class StatusPelayananTampilanTest extends TestCase
{
    public function test_semua_halaman_admin_menampilkan_kolom_status(): void
    {
        $superAdmin = Admin::where('role', Admin::ROLE_SUPER_ADMIN)->firstOrFail();

        $rute = [
            'admin.adiwiyata.index',
            'admin.penyuluhan.index',
            'admin.penebangan.index',
            'admin.pengangkutan.index',
            'admin.tenaga-kebersihan.index',
            'admin.emisi.index',
            'admin.slo-mutu-air.index',
            'admin.slo-baku-emisi.index',
            'admin.pendampingan-tps3r.index',
            'admin.pengelolaan-bank-sampah.index',
            'admin.permohonan-ukl-upl.index',
            'admin.ka-andal.index',
            'admin.slo-limbah-b3.index',
        ];

        foreach ($rute as $nama) {
            $this->actingAs($superAdmin, 'admin')
                ->get(route($nama))
                ->assertOk()
                ->assertSee('Status');
        }
    }
}
