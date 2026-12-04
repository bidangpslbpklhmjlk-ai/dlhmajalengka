<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pengujian format tanggal pada endpoint periode dan pembuatan user via factory.
 */
class DateValidationTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(): User
    {
        return User::query()->create([
            'fullname' => 'PETUGAS TANGGAL',
            'email' => 'tanggal-petugas@uji.test',
            'password' => 'Rahasia123!',
            'role' => User::ROLE_USER,
        ]);
    }

    private function makeAdmin(): User
    {
        return User::query()->create([
            'fullname' => 'ADMIN TANGGAL',
            'email' => 'tanggal-admin@uji.test',
            'password' => 'Rahasia123!',
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_store_periode_rejects_malformed_date_key(): void
    {
        $petugas = $this->makePetugas();

        $this->actingAs($petugas)->postJson('/api/periode', [
            'dateKey' => '31-12-2026',
            'categories' => [
                ['name' => 'ARM ROLL', 'trucks' => []],
            ],
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Format tanggal harus YYYY-MM-DD.');
    }

    public function test_close_periode_rejects_malformed_date(): void
    {
        $petugas = $this->makePetugas();

        $this->actingAs($petugas)->postJson('/api/periode/close', [
            'date_key' => 'not-a-date',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Format tanggal harus YYYY-MM-DD.');
    }

    public function test_delete_periode_rejects_malformed_date(): void
    {
        $petugas = $this->makePetugas();

        $this->actingAs($petugas)->postJson('/api/periode/delete', [
            'date_key' => '2026/12/31',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Format tanggal harus YYYY-MM-DD.');
    }

    public function test_admin_monitoring_rejects_malformed_date_filter(): void
    {
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->getJson('/api/admin/monitoring/periods?date_from=31-12-2026')
            ->assertUnprocessable();
    }

    public function test_user_factory_creates_valid_siperit_user(): void
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->fullname);
        $this->assertNotNull($user->email);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertFalse((bool) $user->is_disabled);
    }
}
