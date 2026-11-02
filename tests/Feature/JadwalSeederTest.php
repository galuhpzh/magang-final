<?php

use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\PengaturanJamHarian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed();
});

test('seeder membuat jadwal 40 menit dengan jumlah JP per hari sesuai ketentuan', function () {
    $harapan = [
        'senin' => 9,
        'selasa' => 9,
        'rabu' => 9,
        'kamis' => 9,
        'jumat' => 5,
        'sabtu' => 8,
    ];

    foreach (Kelas::all() as $kelas) {
        foreach ($harapan as $hari => $jumlah) {
            expect(JadwalPelajaran::query()
                ->where('kelas_id', $kelas->id)
                ->where('hari', $hari)
                ->count())->toBe($jumlah);
        }
    }

    $durasiSalah = JadwalPelajaran::all()->filter(function (JadwalPelajaran $jadwal): bool {
        $mulai = Carbon::parse($jadwal->jam_mulai);
        $selesai = Carbon::parse($jadwal->jam_selesai);

        return (int) $mulai->diffInMinutes($selesai) !== 40;
    });

    expect($durasiSalah)->toBeEmpty();
});

test('setiap mapel dijadwalkan sesuai bobot SKS dalam blok berurutan', function () {
    $sks = [
        'MTK' => 5,
        'BIN' => 5,
        'BIG' => 4,
        'INF' => 4,
        'PWP' => 10,
        'BAS' => 7,
        'SJK' => 7,
        'PJK' => 4,
        'AGM' => 3,
    ];

    foreach (Kelas::all() as $kelas) {
        $jadwal = JadwalPelajaran::query()
            ->with('mapel:id,kode')
            ->where('kelas_id', $kelas->id)
            ->get();

        $jumlahMapel = $jadwal->countBy(fn (JadwalPelajaran $baris) => $baris->mapel->kode);

        expect($jadwal)->toHaveCount(49);

        foreach ($sks as $kode => $jumlah) {
            expect($jumlahMapel->get($kode))->toBe($jumlah);
        }

        foreach ($jadwal->groupBy(fn (JadwalPelajaran $baris) => $baris->hari->value) as $daftar) {
            $urut = $daftar->sortBy('jam_mulai')->values();
            $blok = [];

            foreach ($urut as $baris) {
                $kode = $baris->mapel->kode;
                $akhir = array_key_last($blok);

                if ($akhir !== null && $blok[$akhir]['kode'] === $kode) {
                    $blok[$akhir]['jumlah']++;
                } else {
                    $blok[] = ['kode' => $kode, 'jumlah' => 1];
                }
            }

            foreach ($blok as $itemBlok) {
                expect($itemBlok['jumlah'])
                    ->toBeGreaterThanOrEqual(2)
                    ->toBeLessThanOrEqual(3);
            }
        }
    }
});

test('seeder tidak membuat guru mengajar dua kelas pada jam yang sama', function () {
    $bentrok = DB::table('jadwal_pelajaran as a')
        ->join('jadwal_pelajaran as b', function ($join) {
            $join->on('a.hari', '=', 'b.hari')
                ->on('a.jam_mulai', '=', 'b.jam_mulai')
                ->on('a.guru_id', '=', 'b.guru_id')
                ->whereColumn('a.id', '<', 'b.id');
        })
        ->count();

    expect($bentrok)->toBe(0);
});

test('seeder mengatur jam operasional per hari dan kelas demo ikut jam harian', function () {
    expect(PengaturanJamHarian::query()->where('hari', 'senin')->sole()->jam_pulang)
        ->toBe('13:40:00')
        ->and(PengaturanJamHarian::query()->where('hari', 'jumat')->sole()->jam_pulang)
        ->toBe('10:40:00')
        ->and(PengaturanJamHarian::query()->where('hari', 'sabtu')->sole()->jam_pulang)
        ->toBe('13:00:00');

    foreach (Kelas::all() as $kelas) {
        expect($kelas->jam_masuk_default)->toBeNull()
            ->and($kelas->jam_pulang_default)->toBeNull();
    }
});
