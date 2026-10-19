<?php

namespace Database\Factories;

use App\Models\AbsensiToken;
use App\Models\JadwalPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbsensiToken>
 */
class AbsensiTokenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siswa_id' => User::factory()->siswa(),
            'jadwal_id' => JadwalPelajaran::factory(),
            'token' => fake()->unique()->sha256(),
            'tanggal' => now()->toDateString(),
            'expires_at' => now()->addSeconds(60),
            'is_used' => false,
        ];
    }

    /**
     * Token yang sudah terpakai (sekali pakai).
     */
    public function terpakai(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_used' => true,
        ]);
    }

    /**
     * Token yang sudah kedaluwarsa (lewat 60 detik).
     */
    public function kedaluwarsa(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subSecond(),
        ]);
    }
}
