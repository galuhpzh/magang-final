<?php

namespace Database\Factories;

use App\Models\MataPelajaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MataPelajaran>
 */
class MataPelajaranFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->unique()->randomElement([
            'Matematika',
            'Bahasa Indonesia',
            'Bahasa Inggris',
            'Informatika',
            'Pemrograman Web dan Perangkat Bergerak',
            'Basis Data',
            'Sistem Jaringan Komputer',
            'Pendidikan Jasmani dan Kesehatan',
            'Pendidikan Agama dan Budi Pekerti',
            'Sejarah Indonesia',
        ]);

        return [
            'nama' => $nama,
            'kode' => strtoupper(fake()->unique()->regexify('[A-Z]{3}')),
        ];
    }
}
