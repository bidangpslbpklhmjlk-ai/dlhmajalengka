<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian transisi permintaan reset kata sandi yang terjadi lebih dari sekali.
 */
class PasswordResetRequestConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::query()->create([
            'fullname' => 'ADMIN RESET',
            'email' => 'admin-reset@uji.test',
            'password' => 'Rahasia123!',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function makePendingRequest(): PasswordResetRequest
    {
        return PasswordResetRequest::query()->create([
            'email' => 'pemohon@uji.test',
            'phone' => '0800',
            'note' => 'Lupa kata sandi',
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);
    }

    /**
     * Simulasikan pembacaan stale dari request kedua: baris di DB sudah berubah,
     tetapi model di memori masih melihat status pending seperti saat dibaca pertama.
     */
    private function simulateStalePendingRead(): void
    {
        PasswordResetRequest::retrieved(function (PasswordResetRequest $resetRequest): void {
            $resetRequest->status = PasswordResetRequest::STATUS_PENDING;
        });
    }

    public function test_second_process_after_concurrent_transition_returns_422_without_second_audit(): void
    {
        $admin = $this->makeAdmin();
        $resetRequest = $this->makePendingRequest();

        $this->actingAs($admin)
            ->postJson('/api/admin/password-reset-requests/'.$resetRequest->id.'/process', [])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.processed')->count());

        $this->simulateStalePendingRead();

        try {
            $this->postJson('/api/admin/password-reset-requests/'.$resetRequest->id.'/process', [])
                ->assertUnprocessable()
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'Hanya permintaan berstatus pending yang dapat diproses.');
        } finally {
            PasswordResetRequest::flushEventListeners();
        }

        $this->assertSame(PasswordResetRequest::STATUS_PROCESSED, $resetRequest->fresh()->status);
        $this->assertSame($admin->id, (int) $resetRequest->fresh()->processed_by);
        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.processed')->count());
    }

    public function test_second_reject_after_concurrent_transition_returns_422_without_second_audit(): void
    {
        $admin = $this->makeAdmin();
        $resetRequest = $this->makePendingRequest();

        $this->actingAs($admin)
            ->postJson('/api/admin/password-reset-requests/'.$resetRequest->id.'/reject', [])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.rejected')->count());

        $this->simulateStalePendingRead();

        try {
            $this->postJson('/api/admin/password-reset-requests/'.$resetRequest->id.'/reject', [])
                ->assertUnprocessable()
                ->assertJsonPath('success', false)
                ->assertJsonPath('message', 'Hanya permintaan berstatus pending yang dapat ditolak.');
        } finally {
            PasswordResetRequest::flushEventListeners();
        }

        $this->assertSame(PasswordResetRequest::STATUS_REJECTED, $resetRequest->fresh()->status);
        $this->assertSame($admin->id, (int) $resetRequest->fresh()->processed_by);
        $this->assertSame(1, AuditLog::query()->where('action', 'password_reset.rejected')->count());
    }
}
