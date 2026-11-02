<?php

namespace Database\Seeders;

use App\Models\GuruMapel;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Jadwal pelajaran demo dengan jam pelajaran 40 menit dan blok mapel
 * mirip SKS. Satu mapel menempati 2–3 JP berurutan, misalnya Basis Data
 * 3 SKS = 3 JP.
 *
 * Beban per minggu: MTK 5, BIN 5, BIG 4, INF 4, PWP 10, BAS 7, SJK 7,
 * PJK 4, dan AGM 3 SKS (total 49 JP). Senin–Kamis 9 JP, Jumat 5 JP,
 * Sabtu 8 JP; istirahat 09.40–10.00 dan 12.00–12.20 tidak dihitung JP.
 */
class JadwalSeeder extends Seeder
{
    /**
     * Kode mapel yang dipakai jadwal demo.
     *
     * @var array<int, string>
     */
    private const KODE_MAPEL = [
        'MTK',
        'BIN',
        'BIG',
        'INF',
        'PWP',
        'BAS',
        'SJK',
        'PJK',
        'AGM',
    ];

    /**
     * Sesi 40 menit; istirahat tidak masuk daftar sesi. Hari dengan JP
     * lebih sedikit memakai sesi awal.
     *
     * @var array<int, array{string, string}>
     */
    private const SESI = [
        ['07:00:00', '07:40:00'],
        ['07:40:00', '08:20:00'],
        ['08:20:00', '09:00:00'],
        ['09:00:00', '09:40:00'],
        ['10:00:00', '10:40:00'],
        ['10:40:00', '11:20:00'],
        ['11:20:00', '12:00:00'],
        ['12:20:00', '13:00:00'],
        ['13:00:00', '13:40:00'],
    ];

    /**
     * @var array<string, int>
     */
    private const JUMLAH_JP = [
        'senin' => 9,
        'selasa' => 9,
        'rabu' => 9,
        'kamis' => 9,
        'jumat' => 5,
        'sabtu' => 8,
    ];

    /**
     * Pola blok per kelas: kelas ke-N → hari → daftar [kode mapel, JP].
     * Total tiap hari harus sama dengan JUMLAH_JP.
     *
     * @var array<int, array<string, array<int, array{string, int}>>>
     */
    private const JADWAL_KELAS = [
        0 => [
            'senin' => [
                ['PWP', 2],
                ['SJK', 2],
                ['BAS', 3],
                ['BIN', 2],
            ],
            'selasa' => [
                ['PWP', 2],
                ['INF', 2],
                ['PWP', 2],
                ['BIN', 3],
            ],
            'rabu' => [
                ['SJK', 3],
                ['BAS', 2],
                ['PJK', 2],
                ['INF', 2],
            ],
            'kamis' => [
                ['PWP', 2],
                ['AGM', 3],
                ['BAS', 2],
                ['BIG', 2],
            ],
            'jumat' => [
                ['BIG', 2],
                ['MTK', 3],
            ],
            'sabtu' => [
                ['SJK', 2],
                ['PWP', 2],
                ['MTK', 2],
                ['PJK', 2],
            ],
        ],
        1 => [
            'senin' => [
                ['PJK', 2],
                ['PWP', 3],
                ['INF', 2],
                ['MTK', 2],
            ],
            'selasa' => [
                ['BIN', 3],
                ['BAS', 2],
                ['SJK', 2],
                ['INF', 2],
            ],
            'rabu' => [
                ['BAS', 3],
                ['PJK', 2],
                ['BAS', 2],
                ['BIG', 2],
            ],
            'kamis' => [
                ['BIN', 2],
                ['BIG', 2],
                ['SJK', 3],
                ['PWP', 2],
            ],
            'jumat' => [
                ['PWP', 3],
                ['SJK', 2],
            ],
            'sabtu' => [
                ['MTK', 3],
                ['AGM', 3],
                ['PWP', 2],
            ],
        ],
        2 => [
            'senin' => [
                ['AGM', 3],
                ['PJK', 2],
                ['BIG', 2],
                ['SJK', 2],
            ],
            'selasa' => [
                ['MTK', 2],
                ['PWP', 2],
                ['MTK', 3],
                ['PWP', 2],
            ],
            'rabu' => [
                ['PWP', 3],
                ['INF', 2],
                ['SJK', 2],
                ['BAS', 2],
            ],
            'kamis' => [
                ['PJK', 2],
                ['PWP', 3],
                ['BIG', 2],
                ['BAS', 2],
            ],
            'jumat' => [
                ['BIN', 2],
                ['BAS', 3],
            ],
            'sabtu' => [
                ['BIN', 3],
                ['INF', 2],
                ['SJK', 3],
            ],
        ],
    ];

    /**
     * Pasangan mapel: kode → [mapel_id, guru_id].
     *
     * @var array<string, array{int, int}>
     */
    private array $pasangan = [];

    /**
     * Aman dijalankan berulang — baris dengan kelas/hari/jam sama
     * diperbarui.
     */
    public function run(): void
    {
        $this->pasangan = $this->susunPasangan();
        $kelas = Kelas::query()->orderBy('id')->get();

        if (count($this->pasangan) !== count(self::KODE_MAPEL)) {
            throw new RuntimeException('JadwalSeeder membutuhkan seluruh mapel demo beserta guru pengampunya.');
        }

        if ($kelas->count() > count(self::JADWAL_KELAS)) {
            throw new RuntimeException('JadwalSeeder demo hanya mendukung tiga kelas.');
        }

        foreach ($kelas->values() as $indexKelas => $itemKelas) {
            foreach (self::JADWAL_KELAS[$indexKelas] as $hari => $blok) {
                $jumlahSlot = array_sum(array_column($blok, 1));

                if ($jumlahSlot !== self::JUMLAH_JP[$hari]) {
                    throw new RuntimeException("Jumlah JP {$hari} kelas ke-{$indexKelas} tidak sesuai.");
                }

                $slot = 0;

                foreach ($blok as [$kode, $jumlah]) {
                    [$mapelId, $guruId] = $this->pasangan[$kode];

                    for ($i = 0; $i < $jumlah; $i++) {
                        [$jamMulai, $jamSelesai] = self::SESI[$slot];

                        JadwalPelajaran::query()->updateOrCreate(
                            [
                                'kelas_id' => $itemKelas->id,
                                'hari' => $hari,
                                'jam_mulai' => $jamMulai,
                            ],
                            [
                                'mapel_id' => $mapelId,
                                'guru_id' => $guruId,
                                'jam_selesai' => $jamSelesai,
                            ],
                        );

                        $slot++;
                    }
                }
            }
        }
    }

    /**
     * @return array<string, array{int, int}>
     */
    private function susunPasangan(): array
    {
        $mapel = MataPelajaran::query()
            ->whereIn('kode', self::KODE_MAPEL)
            ->get()
            ->keyBy('kode');
        $pengampu = GuruMapel::query()
            ->whereIn('mapel_id', $mapel->pluck('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('mapel_id');

        $hasil = [];

        foreach (self::KODE_MAPEL as $kode) {
            $itemMapel = $mapel->get($kode);
            $penugasan = $itemMapel === null ? null : $pengampu->get($itemMapel->id);

            if ($itemMapel === null || $penugasan === null) {
                return [];
            }

            $hasil[$kode] = [$itemMapel->id, $penugasan->guru_id];
        }

        return $hasil;
    }
}
