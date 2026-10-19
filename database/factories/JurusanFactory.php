<?php

namespace Database\Factories;

use App\Models\Jurusan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jurusan>
 */
class JurusanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->unique()->randomElement([
            'Teknik Komputer dan Jaringan',
            'Desain Komunikasi Visual',
            'Rekayasa Perangkat Lunak',
            'Teknik Kendaraan Ringan',
            'Teknik Bisnis Sepeda Motor',
            'Akuntansi dan Keuangan Lembaga',
            'Bisnis Daring dan Pemasaran',
            'Manajemen Perkantoran dan Layanan Bisnis',
            'Hubungan Masyarakat',
            'Tata Busana',
        ]);

        return [
            'nama' => $nama,
            'kode' => strtoupper(fake()->unique()->regexify('[A-Z]{3}')),
        ];
    }
}
