<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Kata sandi yang dipakai ulang agar proses hashing tidak berulang.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'institution' => null,
            'phone' => fake()->numerify('08##########'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Pemohon selalu mewakili sebuah instansi atau perusahaan.
     */
    public function pemohon(): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution' => fake()->company(),
        ])->afterCreating(fn (User $user) => $user->assignRole(UserRole::Pemohon->value));
    }

    public function penilai(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(UserRole::Penilai->value));
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole(UserRole::Admin->value));
    }
}
