<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

/**
 * Hari libur sampel (PRD.md §7). Aman dijalankan berulang.
 */
class HariLiburSeeder extends Seeder
{
    /**
     * @var array<int, array{string, string}>
     */
    private const HARI_LIBUR = [
        ['2026-10-28', 'Hari Sumpah Pemuda'],
        ['2026-12-25', 'Hari Natal'],
        ['2027-01-01', 'Tahun Baru Masehi'],
    ];

    public function run(): void
    {
        foreach (self::HARI_LIBUR as [$tanggal, $keterangan]) {
            Holiday::firstOrCreate(['tanggal' => $tanggal], ['keterangan' => $keterangan]);
        }
    }
}
