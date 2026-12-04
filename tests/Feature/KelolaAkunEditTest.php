<?php

namespace Tests\Feature;

use App\Models\Admin;
use Tests\TestCase;

class KelolaAkunEditTest extends TestCase
{
    public function test_halaman_edit_akun_bisa_dibuka(): void
    {
        $superAdmin = Admin::where('role', Admin::ROLE_SUPER_ADMIN)->firstOrFail();
        $target = Admin::where('username', 'pplh')->firstOrFail();

        $response = $this->actingAs($superAdmin, 'admin')
            ->get(route('admin.kelola-akun.edit', $target));

        $response->assertOk();
    }

    public function test_belum_login_dialihkan_ke_halaman_login_admin(): void
    {
        $target = Admin::where('username', 'pplh')->firstOrFail();

        $this->get(route('admin.kelola-akun.edit', $target))
            ->assertRedirect(route('admin.login'));
    }
}
