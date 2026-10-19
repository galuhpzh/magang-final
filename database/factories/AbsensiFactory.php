<?php

namespace Database\Factories;

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absensi>
 */
class AbsensiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $status = fake()->randomElement(['hadir', 'terlambat', 'izin', 'sakit', 'alpa']);

        return [
            'siswa_id' => User::factory()->siswa(),
            'jadwal_id' => JadwalPelajaran::factory(),
            'tanggal' => now()->toDateString(),
            'status' => $status,
            'keterangan' => in_array($status, ['izin', 'sakit'], true) ? fake()->sentence(4) : null,
            'metode' => fake()->randomElement(['qr', 'manual']),
            'waktu_scan' => now(),
            'diubah_oleh' => null,
        ];
    }
}
