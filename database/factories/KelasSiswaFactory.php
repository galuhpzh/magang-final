<?php

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KelasSiswa>
 */
class KelasSiswaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kelas_id' => Kelas::factory(),
            'siswa_id' => User::factory()->siswa(),
            'tahun_ajaran' => fake()->randomElement(['2024/2025', '2025/2026', '2026/2027']),
        ];
    }
}
