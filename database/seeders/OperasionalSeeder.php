<?php

namespace Database\Seeders;

use App\Models\PengaturanJamHarian;
use App\Models\PengaturanSekolah;
use Illuminate\Database\Seeder;

/**
 * Jam operasional demo: Senin–Kamis 07.00–13.40, Jumat 07.00–10.40,
 * Sabtu 07.00–13.00. Aman dijalankan berulang.
 */
class OperasionalSeeder extends Seeder
{
    /**
     * @var array<string, array{string, string}>
     */
    private const JAM_HARIAN = [
        'senin' => ['07:00:00', '13:40:00'],
        'selasa' => ['07:00:00', '13:40:00'],
        'rabu' => ['07:00:00', '13:40:00'],
        'kamis' => ['07:00:00', '13:40:00'],
        'jumat' => ['07:00:00', '10:40:00'],
        'sabtu' => ['07:00:00', '13:00:00'],
    ];

    public function run(): void
    {
        foreach (self::JAM_HARIAN as $hari => [$jamMasuk, $jamPulang]) {
            PengaturanJamHarian::query()->updateOrCreate(
                ['hari' => $hari],
                ['jam_masuk' => $jamMasuk, 'jam_pulang' => $jamPulang],
            );
        }

        PengaturanSekolah::utama()->update([
            'jam_masuk_default' => '07:00:00',
            'jam_pulang_default' => '13:40:00',
        ]);
    }
}
