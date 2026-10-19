<?php

namespace Database\Factories;

use App\Enums\Role;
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
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Siswa dengan NIS unik (login memakai NIS, Phase 1a).
     */
    public function siswa(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Siswa,
            'nis' => fake()->unique()->numerify('3########'),
            'nip' => null,
        ]);
    }

    /**
     * Guru dengan NIP unik (login memakai NIP, Phase 1a).
     */
    public function guru(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Guru,
            'nip' => fake()->unique()->numerify('19########'),
            'nis' => null,
        ]);
    }

    /**
     * Guru yang juga wali kelas.
     */
    public function waliKelas(): static
    {
        return $this->guru()->state(fn (array $attributes) => [
            'is_wali_kelas' => true,
        ]);
    }

    /**
     * Admin (NIP juga dipakai untuk login admin).
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Admin,
            'nip' => fake()->unique()->numerify('18########'),
            'nis' => null,
        ]);
    }

    /**
     * Superadmin.
     */
    public function superadmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => Role::Superadmin,
            'nip' => fake()->unique()->numerify('17########'),
            'nis' => null,
        ]);
    }
}
