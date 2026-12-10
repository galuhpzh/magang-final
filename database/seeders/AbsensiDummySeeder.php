<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\KelasSiswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AbsensiDummySeeder extends Seeder
{
    public function run(): void
    {
        $libur = ['2026-08-17', '2026-08-25'];

        $siswaList = User::where('role', 'siswa')->get();

        foreach ($siswaList as $siswa) {
            $ks = KelasSiswa::where('siswa_id', $siswa->id)->latest('id')->first();
            if (! $ks) {
                $ks = KelasSiswa::create([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => 1,
                    'tahun_ajaran' => '2026/2027',
                ]);
            }
            $kelasId = $ks->kelas_id;

            $tanggal = Carbon::parse('2026-08-01');
            $akhir = Carbon::parse('2026-09-30');

            while ($tanggal->lte($akhir)) {
                $hari = match ($tanggal->dayOfWeekIso) {
                    1 => 'senin',
                    2 => 'selasa',
                    3 => 'rabu',
                    4 => 'kamis',
                    5 => 'jumat',
                    6 => 'sabtu',
                    default => null,
                };

                if ($hari === null || in_array($tanggal->toDateString(), $libur, true)) {
                    $tanggal->addDay();

                    continue;
                }
                $jadwalList = JadwalPelajaran::where('kelas_id', $kelasId)
                    ->where('hari', $hari)->get();

                foreach ($jadwalList as $jadwal) {
                    $rand = mt_rand(1, 100);
                    if ($rand <= 70) {
                        $status = 'hadir';
                    } elseif ($rand <= 80) {
                        $status = 'terlambat';
                    } elseif ($rand <= 88) {
                        $status = 'izin';
                    } elseif ($rand <= 94) {
                        $status = 'sakit';
                    } else {
                        $status = 'alpa';
                    }

                    $metode = in_array($status, ['hadir', 'terlambat'], true) ? 'qr' : 'manual';
                    $waktuScan = null;
                    if (in_array($status, ['hadir', 'terlambat'], true)) {
                        $base = Carbon::parse($tanggal->toDateString().' '.$jadwal->jam_mulai);
                        $offset = $status === 'terlambat' ? mt_rand(5, 20) : mt_rand(0, 5);
                        $waktuScan = $base->addMinutes($offset);
                    }

                    Absensi::firstOrCreate(
                        [
                            'siswa_id' => $siswa->id,
                            'jadwal_id' => $jadwal->id,
                            'tanggal' => $tanggal->toDateString(),
                        ],
                        [
                            'status' => $status,
                            'keterangan' => null,
                            'metode' => $metode,
                            'waktu_scan' => $waktuScan,
                            'diubah_oleh' => null,
                        ]
                    );
                }

                $tanggal->addDay();
            }
        }
    }
}
