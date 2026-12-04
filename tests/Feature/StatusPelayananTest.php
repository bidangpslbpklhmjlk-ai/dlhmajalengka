<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminNotifikasi;
use App\Models\PermohonanKaAndal;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StatusPelayananTest extends TestCase
{
    private ?string $id = null;

    protected function tearDown(): void
    {
        if ($this->id) {
            PermohonanKaAndal::where('_id', $this->id)->delete();
        }

        AdminNotifikasi::where('pemohon', 'UI Status Test')->delete();

        parent::tearDown();
    }

    public function test_semua_jenis_pelayanan_punya_model_dan_bidang_valid(): void
    {
        $roles = [
            Admin::ROLE_SUPER_ADMIN,
            Admin::BIDANG_PPLH,
            Admin::BIDANG_PPKLH,
            Admin::BIDANG_PSLB3PKLH,
        ];

        $konfigurasi = config('status_pelayanan');

        $this->assertCount(13, $konfigurasi);

        foreach ($konfigurasi as $jenis => $item) {
            $this->assertTrue(class_exists($item['model']), "Model {$item['model']} tidak ditemukan.");
            $this->assertContains('status', (new $item['model'])->getFillable(), "Kolom status tidak ada di {$jenis}.");
            $this->assertContains($item['bidang'], $roles, "Bidang {$item['bidang']} tidak valid pada {$jenis}.");
            $this->assertNotEmpty($item['label']);
            $this->assertStringContainsString(
                '/portal-dlh/status-pelayanan/' . $jenis . '/abc',
                route('admin.status-pelayanan.update', ['jenis' => $jenis, 'id' => 'abc'])
            );
        }
    }

    public function test_super_admin_dapat_menandai_status_semua_bidang(): void
    {
        Mail::fake();

        $superAdmin = Admin::where('role', Admin::ROLE_SUPER_ADMIN)->firstOrFail();
        $permohonan = PermohonanKaAndal::create([
            'nama_penanggung_jawab' => 'UI Status Test',
            'nama_kegiatan' => 'Kegiatan Uji Super Admin',
            'status' => 'Pending',
        ]);
        $this->id = $permohonan->getKey();

        $this->actingAs($superAdmin, 'admin')
            ->post(route('admin.status-pelayanan.update', ['jenis' => 'ka-andal', 'id' => $permohonan->getKey()]), [
                'status' => 'Selesai',
            ])
            ->assertRedirect();

        $this->assertSame('Selesai', $permohonan->fresh()->status);
    }

    public function test_admin_bidang_dapat_menandai_status_dan_tidak_bisa_pelayanan_bidang_lain(): void
    {
        Mail::fake();

        $pplh = Admin::where('role', Admin::BIDANG_PPLH)->firstOrFail();
        $permohonan = PermohonanKaAndal::create([
            'nama_penanggung_jawab' => 'UI Status Test',
            'nama_kegiatan' => 'Kegiatan Uji Status',
            'status' => 'Pending',
        ]);
        $this->id = $permohonan->getKey();

        $this->actingAs($pplh, 'admin')
            ->post(route('admin.status-pelayanan.update', ['jenis' => 'ka-andal', 'id' => $permohonan->getKey()]), [
                'status' => 'Selesai',
            ])
            ->assertRedirect();

        $diperbarui = $permohonan->fresh();
        $this->assertSame('Selesai', $diperbarui->status);
        $this->assertSame($pplh->username, $diperbarui->status_diubah_oleh);

        $this->actingAs($pplh, 'admin')
            ->post(route('admin.status-pelayanan.update', ['jenis' => 'pengangkutan', 'id' => $permohonan->getKey()]), [
                'status' => 'Selesai',
            ])
            ->assertForbidden();

        $this->actingAs($pplh, 'admin')
            ->post(route('admin.status-pelayanan.update', ['jenis' => 'ka-andal', 'id' => $permohonan->getKey()]), [
                'status' => 'Pending',
            ])
            ->assertRedirect();

        $this->assertSame('Pending', $permohonan->fresh()->status);

        $this->actingAs($pplh, 'admin')
            ->post(route('admin.status-pelayanan.update', ['jenis' => 'ka-andal', 'id' => $permohonan->getKey()]), [
                'status' => 'Nilai Acak',
            ])
            ->assertSessionHasErrors('status');
    }
}
