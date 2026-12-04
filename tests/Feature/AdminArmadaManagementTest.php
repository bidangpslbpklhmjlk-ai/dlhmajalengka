<?php

namespace Tests\Feature;

use App\Models\CategoryTruck;
use App\Models\Truck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian manajemen armada oleh administrator.
 */
class AdminArmadaManagementTest extends TestCase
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

    private function makePetugas(): User
    {
        return User::query()->create([
            'fullname' => 'PETUGAS UJI',
            'email' => 'petugas@uji.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_USER,
        ]);
    }

    private function makeCategory(string $name = 'Dump Truck'): CategoryTruck
    {
        return CategoryTruck::query()->create([
            'name' => $name,
            'priority_order' => 1,
            'tonase_factor' => 2.50,
        ]);
    }

    public function test_admin_can_create_and_update_armada(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();
        $this->actingAs($admin);

        $create = $this->postJson('/api/admin/armada', [
            'nopol' => 'kt 1234 ab',
            'sopir' => 'Budi',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $create->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('truck.nopol', 'KT 1234 AB')
            ->assertJsonPath('truck.sopir', 'BUDI')
            ->assertJsonPath('truck.is_active', true);

        $truckId = $create->json('truck.id');

        $update = $this->postJson("/api/admin/armada/{$truckId}", [
            'nopol' => 'KT 9999 ZZ',
            'sopir' => 'andi',
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        $update->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('truck.nopol', 'KT 9999 ZZ')
            ->assertJsonPath('truck.sopir', 'ANDI')
            ->assertJsonPath('truck.is_active', false);

        $this->assertDatabaseHas('trucks', [
            'id' => $truckId,
            'nopol' => 'KT 9999 ZZ',
            'sopir' => 'ANDI',
            'is_active' => 0,
        ]);
    }

    public function test_admin_can_toggle_armada_active_status(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();
        $truck = Truck::query()->create([
            'nopol' => 'KT 1111 AA',
            'sopir' => 'Sopir',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin);
        $res = $this->postJson("/api/admin/armada/{$truck->id}/toggle-active");
        $res->assertOk()->assertJsonPath('truck.is_active', false);

        $this->assertDatabaseHas('trucks', ['id' => $truck->id, 'is_active' => 0]);
    }

    public function test_petugas_cannot_manage_armada(): void
    {
        $petugas = $this->makePetugas();
        $category = $this->makeCategory();
        $this->actingAs($petugas);

        $this->getJson('/api/admin/armada')->assertStatus(403);
        $this->postJson('/api/admin/armada', [
            'nopol' => 'KT 1234 AB',
            'sopir' => 'Budi',
            'category_id' => $category->id,
            'is_active' => true,
        ])->assertStatus(403);
    }

    public function test_armada_validation_rejects_duplicate_nopol_and_invalid_category(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();
        Truck::query()->create([
            'nopol' => 'KT 1234 AB',
            'sopir' => 'Satu',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $this->postJson('/api/admin/armada', [
            'nopol' => 'KT 1234 AB',
            'sopir' => 'Dua',
            'category_id' => $category->id,
            'is_active' => true,
        ])->assertStatus(422);

        $this->postJson('/api/admin/armada', [
            'nopol' => 'KT 5555 CC',
            'sopir' => 'Dua',
            'category_id' => 99999,
            'is_active' => true,
        ])->assertStatus(422);
    }

    public function test_admin_can_search_armada_by_category_name(): void
    {
        $admin = $this->makeAdmin();
        $dumpCategory = $this->makeCategory('Dump Truck');
        $armRollCategory = $this->makeCategory('Arm Roll');
        $dumpTruck = Truck::query()->create([
            'nopol' => 'KT 1111 AA',
            'sopir' => 'BUDI',
            'category_id' => $dumpCategory->id,
            'is_active' => true,
        ]);
        Truck::query()->create([
            'nopol' => 'KT 2222 BB',
            'sopir' => 'ANDI',
            'category_id' => $armRollCategory->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $response = $this->getJson('/api/admin/armada?q=Dump');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'trucks')
            ->assertJsonPath('trucks.0.id', $dumpTruck->id)
            ->assertJsonPath('trucks.0.nopol', 'KT 1111 AA')
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_create_rejects_duplicate_nopol_after_trimming_and_uppercasing(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();
        Truck::query()->create([
            'nopol' => 'KT 1234 AB',
            'sopir' => 'SATU',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $response = $this->postJson('/api/admin/armada', [
            'nopol' => ' kt 1234 ab ',
            'sopir' => 'Dua',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Nopol sudah terdaftar.');

        $this->assertDatabaseCount('trucks', 1);
    }

    public function test_update_keeps_own_nopol_when_submitted_in_different_case(): void
    {
        $admin = $this->makeAdmin();
        $category = $this->makeCategory();
        $truck = Truck::query()->create([
            'nopol' => 'KT 1234 AB',
            'sopir' => 'SATU',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $response = $this->postJson("/api/admin/armada/{$truck->id}", [
            'nopol' => ' kt 1234 ab ',
            'sopir' => 'Budi',
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('truck.nopol', 'KT 1234 AB')
            ->assertJsonPath('truck.sopir', 'BUDI')
            ->assertJsonPath('truck.is_active', false);

        $this->assertDatabaseCount('trucks', 1);
    }
}
