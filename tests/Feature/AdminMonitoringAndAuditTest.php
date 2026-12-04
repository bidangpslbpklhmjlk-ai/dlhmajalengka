<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMonitoringAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $email = 'admin@uji.test'): User
    {
        return User::query()->create([
            'fullname' => 'ADMIN UJI',
            'email' => $email,
            'password' => 'Rahasia123!',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function makePetugas(string $email = 'petugas@uji.test'): User
    {
        return User::query()->create([
            'fullname' => 'PETUGAS UJI',
            'email' => $email,
            'password' => 'Rahasia123!',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_petugas_cannot_access_admin_monitoring_periods(): void
    {
        $petugas = $this->makePetugas();

        $this->actingAs($petugas)
            ->getJson('/api/admin/monitoring/periods')
            ->assertStatus(403);
    }

    public function test_admin_can_view_monitoring_periods(): void
    {
        $admin = $this->makeAdmin();
        $petugas = $this->makePetugas();

        Period::query()->create([
            'user_id' => $petugas->id,
            'date_key' => '2026-11-20',
            'title' => 'PERIODE 2026-11-20',
            'is_closed' => true,
            'saved_at' => now(),
        ]);

        $this->actingAs($admin)
            ->getJson('/api/admin/monitoring/periods')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('periods.0.user.email', $petugas->email);
    }

    public function test_admin_monitoring_page_is_accessible(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)
            ->get('/admin/monitoring')
            ->assertOk()
            ->assertSee('Monitoring Operasional');
    }

    public function test_admin_can_filter_audit_logs_by_target(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makePetugas();

        AuditLog::query()->create([
            'actor_user_id' => $admin->id,
            'actor_name' => $admin->fullname,
            'action' => 'user.updated',
            'target_type' => User::class,
            'target_id' => $user->id,
            'summary' => 'Update user target',
        ]);
        AuditLog::query()->create([
            'actor_user_id' => $admin->id,
            'actor_name' => $admin->fullname,
            'action' => 'user.created',
            'target_type' => User::class,
            'target_id' => 99999,
            'summary' => 'Other user',
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/audit-logs?target_type='.urlencode(User::class).'&target_id='.$user->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertCount(1, $response->json('logs'));
        $this->assertSame($user->id, $response->json('logs.0.target_id'));
    }
}
