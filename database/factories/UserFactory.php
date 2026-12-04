<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Password yang sedang dipakai oleh factory.
     */
    protected static ?string $password;

    /**
     * Menentukan data default untuk model.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fullname' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_USER,
            'bio' => 'Pengguna ritasi sampah.',
            'is_disabled' => false,
        ];
    }
}
