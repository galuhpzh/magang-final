<?php

namespace Database\Factories;

use App\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => fake()->unique()->dateTimeBetween('+10 days', '+1 year'),
            'keterangan' => fake()->randomElement([
                'Hari Libur Nasional',
                'Libur Semester Ganjil',
                'Libur Semester Genap',
                'Kegiatan Sekolah',
                'Hari Guru',
            ]),
        ];
    }
}
