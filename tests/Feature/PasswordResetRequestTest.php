<?php

namespace Tests\Feature;

use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian alur permintaan reset password (closed registration).
 */
class PasswordResetRequestTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia123!';

    private function makeAdmin(): User
    {
        return User::query()->create([
            'fullname' => 'ADMIN UJI',
            'email' => 'admin@uji.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    private function makeUser(): User
    {
        return User::query()->create([
            'fullname' => 'USER UJI',
            'email' => 'user@uji.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_public_can_submit_password_reset_request_with_generic_response(): void
    {
        $user = $this->makeUser();

        $res = $this->postJson('/api/password/forgot-request', [
            'email' => 'user@uji.test',
            'phone' => '08123',
            'note' => 'Lupa password',
        ]);

        $res->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('password_reset_requests', [
            'email' => 'user@uji.test',
            'user_id' => $user->id,
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);
    }

    public function test_password_reset_request_returns_generic_response_even_for_unknown_email(): void
    {
        $res = $this->postJson('/api/password/forgot-request', [
            'email' => 'tidakada@uji.test',
        ]);

        $res->assertOk()->assertJsonPath('success', true);
        $this->assertDatabaseHas('password_reset_requests', [
            'email' => 'tidakada@uji.test',
            'user_id' => null,
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);
    }

    public function test_admin_can_list_and_process_password_reset_requests(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser();
        $req = PasswordResetRequest::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin);

        $list = $this->getJson('/api/admin/password-reset-requests');
        $list->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('pending_count', 1);

        $process = $this->postJson("/api/admin/password-reset-requests/{$req->id}/process", [
            'admin_note' => 'Password direset',
        ]);
        $process->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('request.status', PasswordResetRequest::STATUS_PROCESSED);

        $this->assertDatabaseHas('password_reset_requests', [
            'id' => $req->id,
            'status' => PasswordResetRequest::STATUS_PROCESSED,
            'processed_by' => $admin->id,
        ]);
    }

    public function test_admin_can_clear_existing_note_by_sending_null(): void
    {
        $admin = $this->makeAdmin();
        $req = PasswordResetRequest::query()->create([
            'email' => 'catatan@uji.test',
            'admin_note' => 'Catatan lama',
            'status' => PasswordResetRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->postJson("/api/admin/password-reset-requests/{$req->id}/process", [
                'admin_note' => null,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull($req->fresh()->admin_note);
    }

    public function test_non_admin_cannot_access_password_reset_request_admin_endpoints(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->getJson('/api/admin/password-reset-requests')->assertStatus(403);
    }
}
