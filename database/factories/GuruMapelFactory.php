<?php

namespace Database\Factories;

use App\Models\GuruMapel;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuruMapel>
 */
class GuruMapelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'guru_id' => User::factory()->guru(),
            'mapel_id' => MataPelajaran::factory(),
        ];
    }
}
