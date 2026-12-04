<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_first_admin_with_a_hidden_password_prompt(): void
    {
        $password = 'Rahasia123!';

        $this->artisan('ritasi:create-admin')
            ->expectsQuestion('Nama lengkap administrator', 'Admin Dinas')
            ->expectsQuestion('Email administrator', 'ADMIN@dinas.test')
            ->expectsQuestion('Kata sandi administrator', $password)
            ->expectsQuestion('Konfirmasi kata sandi administrator', $password)
            ->doesntExpectOutputToContain($password)
            ->expectsOutputToContain('Administrator pertama berhasil dibuat: admin@dinas.test')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'admin@dinas.test')->firstOrFail();

        $this->assertModelExists($admin);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check($password, $admin->password));
    }

    public function test_refuses_to_create_another_admin_when_an_admin_already_exists(): void
    {
        $existingAdmin = User::factory()->create();
        $existingAdmin->role = User::ROLE_ADMIN;
        $existingAdmin->save();

        $this->artisan('ritasi:create-admin')
            ->expectsOutputToContain('Akun administrator sudah ada')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('role', User::ROLE_ADMIN)->count());
    }

    public function test_rejects_weak_passwords_without_creating_an_admin(): void
    {
        $this->artisan('ritasi:create-admin')
            ->expectsQuestion('Nama lengkap administrator', 'Admin Dinas')
            ->expectsQuestion('Email administrator', 'admin@dinas.test')
            ->expectsQuestion('Kata sandi administrator', 'weak')
            ->expectsQuestion('Konfirmasi kata sandi administrator', 'weak')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_rejects_passwords_that_do_not_match_the_confirmation(): void
    {
        $this->artisan('ritasi:create-admin')
            ->expectsQuestion('Nama lengkap administrator', 'Admin Dinas')
            ->expectsQuestion('Email administrator', 'admin@dinas.test')
            ->expectsQuestion('Kata sandi administrator', 'Rahasia123!')
            ->expectsQuestion('Konfirmasi kata sandi administrator', 'Berbeda123!')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_rejects_an_email_already_used_by_another_account(): void
    {
        User::factory()->create(['email' => 'admin@dinas.test']);

        $this->artisan('ritasi:create-admin')
            ->expectsQuestion('Nama lengkap administrator', 'Admin Dinas')
            ->expectsQuestion('Email administrator', 'ADMIN@dinas.test')
            ->expectsQuestion('Kata sandi administrator', 'Rahasia123!')
            ->expectsQuestion('Konfirmasi kata sandi administrator', 'Rahasia123!')
            ->expectsOutputToContain('Email sudah digunakan oleh akun lain.')
            ->assertFailed();

        $this->assertSame(0, User::query()->where('role', User::ROLE_ADMIN)->count());
    }
}
