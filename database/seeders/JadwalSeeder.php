<?php

namespace Database\Seeders;

use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use Illuminate\Database\Seeder;

/**
 * Jadwal pelajaran mingguan sampel: senin–jumat, 4 sesi per hari,
 * dibuat tanpa bentrok jadwal kelas (unique kelas/hari/jam) maupun
 * bentrok guru (dipantau lewat set jadwal yang sudah terisi).
 */
class JadwalSeeder extends Seeder
{
    /**
     * Sesi belajar: jam_mulai, jam_selesai.
     *
     * @var array<int, array{string, string}>
     */
    private const SESI = [
        ['07:00:00', '08:30:00'],
        ['08:30:00', '10:00:00'],
        ['10:15:00', '11:45:00'],
        ['12:30:00', '14:00:00'],
    ];

    private const HARI_EFEKTIF = ['senin', 'selasa', 'rabu', 'kamis', 'jumat'];

    /**
     * Pasangan (mapel_id, guru_id) dari penugasan guru_mapel.
     *
     * @var array<int, array{int, int}>
     */
    private array $pasangan = [];

    /** @var array<string, array<string, array<int, true>>> Jumlah terpakai: hari → jam → guru_id → true */
    private array $guruTerpakai = [];

    /** @var array<int, array<string, array<int, true>>> Mapel terpakai: kelas_id → hari → mapel_id → true */
    private array $mapelTerpakai = [];

    /**
     * Aman dijalankan berulang — baris yang sudah ada dilewati.
     */
    public function run(): void
    {
        $this->pasangan = GuruMapel::orderBy('id')
            ->get()
            ->map(fn (GuruMapel $penugasan): array => [
                $penugasan->mapel_id,
                $penugasan->guru_id,
            ])
            ->all();

        Kelas::orderBy('id')->get()->each(function (Kelas $kelas, int $indexKelas): void {
            foreach (self::HARI_EFEKTIF as $indexHari => $hari) {
                foreach (self::SESI as [$jamMulai, $jamSelesai]) {
                    $pilihan = $this->pilihPasangan($kelas->id, $hari, $jamMulai, $indexHari + $indexKelas);

                    if ($pilihan === null) {
                        continue;
                    }

                    [$mapelId, $guruId] = $pilihan;

                    JadwalPelajaran::firstOrCreate(
                        [
                            'kelas_id' => $kelas->id,
                            'hari' => $hari,
                            'jam_mulai' => $jamMulai,
                        ],
                        [
                            'mapel_id' => $mapelId,
                            'guru_id' => $guruId,
                            'jam_selesai' => $jamSelesai,
                        ],
                    );

                    $this->guruTerpakai[$hari][$jamMulai][$guruId] = true;
                    $this->mapelTerpakai[$kelas->id][$hari][$mapelId] = true;
                }
            }
        });
    }

    /**
     * Ambil pasangan mapel–guru pertama yang bebas pada hari/jam tersebut —
     * guru belum mengajar di sesi itu dan mapel belum dipakai kelas yang
     * sama pada hari itu — dimulai dari offset agar variasi mapel berbeda
     * antar hari dan kelas.
     *
     * @return array{int, int}|null
     */
    private function pilihPasangan(int $kelasId, string $hari, string $jamMulai, int $offset): ?array
    {
        $jumlah = count($this->pasangan);

        for ($i = 0; $i < $jumlah; $i++) {
            $pasangan = $this->pasangan[($offset + $i) % $jumlah];
            [$mapelId, $guruId] = $pasangan;

            if (isset($this->mapelTerpakai[$kelasId][$hari][$mapelId])) {
                continue;
            }

            if (! isset($this->guruTerpakai[$hari][$jamMulai][$guruId])) {
                return $pasangan;
            }
        }

        return null;
    }
}
