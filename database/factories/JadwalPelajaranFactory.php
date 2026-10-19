<?php

namespace Database\Factories;

use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JadwalPelajaran>
 */
class JadwalPelajaranFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jamMulai = fake()->randomElement([
            '07:00:00',
            '07:45:00',
            '08:30:00',
            '09:15:00',
            '10:00:00',
            '10:45:00',
            '11:30:00',
            '12:30:00',
            '13:15:00',
            '14:00:00',
        ]);
        $durasiMenit = fake()->randomElement([45, 90]);

        return [
            'kelas_id' => Kelas::factory(),
            'mapel_id' => MataPelajaran::factory(),
            'guru_id' => User::factory()->guru(),
            'hari' => fake()->randomElement([
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
            ]),
            'jam_mulai' => $jamMulai,
            'jam_selesai' => now()
                ->setTimeFromTimeString($jamMulai)
                ->addMinutes($durasiMenit)
                ->format('H:i:s'),
        ];
    }

    /**
     * Sesi jam mulai tertentu (untuk menguji unique constraint).
     */
    public function jamMulai(string $jam): static
    {
        return $this->state(fn (array $attributes) => [
            'jam_mulai' => $jam,
            'jam_selesai' => now()
                ->setTimeFromTimeString($jam)
                ->addMinutes(45)
                ->format('H:i:s'),
        ]);
    }
}
