<?php

namespace Database\Factories;

use App\Models\DispensasiJadwal;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DispensasiJadwal>
 */
class DispensasiJadwalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kelas_id' => Kelas::factory(),
            'tanggal' => fake()->dateTimeBetween('+1 day', '+1 month'),
            'jam_pulang_pengganti' => fake()->randomElement([
                '09:30:00',
                '10:30:00',
                '11:00:00',
            ]),
            'keterangan' => fake()->sentence(4),
            'dibuat_oleh' => User::factory()->admin(),
        ];
    }

    /**
     * Berlaku untuk semua kelas (kelas_id null).
     */
    public function semuaKelas(): static
    {
        return $this->state(fn (array $attributes) => [
            'kelas_id' => null,
        ]);
    }
}
