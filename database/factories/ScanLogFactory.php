<?php

namespace Database\Factories;

use App\Models\ScanLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScanLog>
 */
class ScanLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siswa_id' => User::factory()->siswa(),
            'guru_id' => User::factory()->guru(),
            'status_scan' => 'success',
            'ip_address' => fake()->ipv4(),
            'raw_payload' => [
                'token' => fake()->sha256(),
            ],
            'created_at' => now(),
        ];
    }

    /**
     * Percobaan gagal — siswa tidak dikenali (token invalid).
     */
    public function gagal(): static
    {
        return $this->state(fn (array $attributes) => [
            'siswa_id' => null,
            'status_scan' => fake()->randomElement(['expired', 'used', 'invalid']),
        ]);
    }
}
