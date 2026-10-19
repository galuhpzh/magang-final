<?php

namespace Database\Factories;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kelas>
 */
class KelasFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tingkat = fake()->numberBetween(10, 12);
        $romawi = [10 => 'X', 11 => 'XI', 12 => 'XII'][$tingkat];

        return [
            'nama' => fake()->unique()->regexify("{$romawi} [A-Z]{2} [1-9]"),
            'tingkat' => $tingkat,
            'jurusan_id' => Jurusan::factory(),
            'wali_kelas_id' => User::factory()->waliKelas(),
            'jam_masuk_default' => '07:00:00',
            'jam_pulang_default' => '15:00:00',
        ];
    }
}
