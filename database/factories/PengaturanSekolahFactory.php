<?php

namespace Database\Factories;

use App\Models\PengaturanSekolah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PengaturanSekolah>
 */
class PengaturanSekolahFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jam_masuk_default' => '07:00:00',
            'jam_pulang_default' => '16:00:00',
        ];
    }
}
