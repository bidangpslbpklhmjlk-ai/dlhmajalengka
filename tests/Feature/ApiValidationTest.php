<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiValidationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Rahasia123!';

    /**
     * Buat user uji untuk skenario validasi API.
     */
    private function makeUser(string $email): User
    {
        return User::query()->create([
            'fullname' => 'PETUGAS VALIDASI',
            'email' => $email,
            'phone' => '0800',
            'password' => self::PASSWORD,
            'bio' => 'uji validasi API',
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'dateKey' => '2026-11-24',
            'title' => 'PERIODE 2026-11-24',
            'is_closed' => 0,
            'categories' => [[
                'name' => 'ARM ROLL',
                'trucks' => [[
                    'nopol' => 'B 1111 AA',
                    'sopir' => 'SOPIR UJI',
                    'rit' => 2,
                    'tonase' => 5,
                    'sources' => ['TPA'],
                ]],
            ]],
        ], $overrides);
    }

    /**
     * Menguji: test oversized period fields are rejected before persistence.
     */
    public function test_oversized_period_fields_are_rejected_before_persistence(): void
    {
        $user = $this->makeUser('validasi@uji.test');
        $payload = $this->payload([
            'title' => str_repeat('A', 101),
            'categories' => [[
                'name' => 'ARM ROLL',
                'trucks' => [[
                    'nopol' => str_repeat('B', 16),
                    'sopir' => str_repeat('S', 101),
                    'rit' => 2,
                    'tonase' => 5,
                    'sources' => [str_repeat('X', 256)],
                ]],
            ]],
        ]);

        $this->actingAs($user)->postJson('/api/periode', $payload)
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message']);

        $this->assertSame(0, Period::query()->count());
    }

    /**
     * Menguji: test valid period payload is still accepted.
     */
    public function test_valid_period_payload_is_still_accepted(): void
    {
        $user = $this->makeUser('valid@uji.test');

        $response = $this->actingAs($user)->postJson('/api/periode', $this->payload())
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $periodId = (int) $response->json('period_id');
        $this->assertGreaterThan(0, $periodId);
        $this->assertSame('PERIODE 2026-11-24', Period::query()->findOrFail($periodId)->title);
    }

    /**
     * Menguji: test cross account period update still returns generic 404.
     */
    public function test_cross_account_period_update_still_returns_generic_404(): void
    {
        $owner = $this->makeUser('owner@uji.test');
        $other = $this->makeUser('other@uji.test');
        $periodId = (int) Period::query()->create([
            'title' => 'PERIODE 2026-11-24',
            'date_key' => '2026-11-24',
            'is_closed' => false,
            'user_id' => $owner->id,
        ])->id;

        $this->actingAs($other)->postJson('/api/periode', $this->payload(['db_id' => $periodId]))
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Gagal menyimpan data ke database.');
    }

    /**
     * Menguji: test session response exposes success flag.
     */
    public function test_session_response_exposes_success_flag(): void
    {
        $this->getJson('/api/session')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('authenticated', false);
    }
}
