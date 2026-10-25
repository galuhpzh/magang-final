<?php

use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

function buatKelasDenganSiswa(string $nama, array $namaSiswa, ?int $waliId = null): array
{
    $kelas = Kelas::factory()->create(['nama' => $nama, 'wali_kelas_id' => $waliId]);
    $siswa = collect($namaSiswa)->map(
        fn (string $namaSiswaItem) => User::factory()->siswa()->create(['name' => $namaSiswaItem]),
    );

    foreach ($siswa as $item) {
        KelasSiswa::factory()->create([
            'siswa_id' => $item->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran' => '2026/2027',
        ]);
    }

    return [$kelas, $siswa];
}

function buatJadwalAbsensi(
    Kelas $kelas,
    User $guru,
    string $namaMapel,
    string $tanggal,
    array $siswa,
    StatusAbsensi $status = StatusAbsensi::Hadir,
    string $jamMulai = '07:00:00',
): JadwalPelajaran {
    $mapel = MataPelajaran::factory()->create([
        'nama' => $namaMapel,
        'kode' => strtoupper(substr($namaMapel, 0, 3)).fake()->unique()->numerify('###'),
    ]);

    $jadwal = JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
        'hari' => 'selasa',
        'jam_mulai' => $jamMulai,
        'jam_selesai' => Carbon::parse($jamMulai)->addMinutes(90)->format('H:i:s'),
    ]);

    foreach ($siswa as $item) {
        Absensi::factory()->create([
            'siswa_id' => $item->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => $tanggal,
            'status' => $status,
            'metode' => 'qr',
            'waktu_scan' => $tanggal.' 07:05:00',
            'diubah_oleh' => null,
        ]);
    }

    return $jadwal;
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('guru hanya melihat rekap jadwal yang diampu', function () {
    $guru = User::factory()->guru()->create();
    $guruLain = User::factory()->guru()->create();

    [$kelas, $siswa] = buatKelasDenganSiswa('X TKJ 1', ['Budi Santoso', 'Siti Aminah']);
    buatJadwalAbsensi($kelas, $guru, 'Matematika', '2026-11-03', $siswa->all());

    [$kelasLain, $siswaLain] = buatKelasDenganSiswa('XI RPL 1', ['Andi Wijaya']);
    buatJadwalAbsensi($kelasLain, $guruLain, 'Fisika', '2026-11-04', $siswaLain->all(), StatusAbsensi::Alpa);

    $this->actingAs($guru)
        ->get(route('guru.rekap', ['dari' => '2026-11-01', 'sampai' => '2026-11-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guru/Rekap')
            ->where('tab', 'mapel')
            ->where('ringkasan.total', 2)
            ->where('ringkasan.hadir', 2)
            ->where('ringkasan.alpa', 0)
            ->has('kolom', 1)
            ->has('baris', 2)
            ->has('opsi.kelas', 1)
            ->where('opsi.kelas.0.id', $kelas->id)
            ->has('opsi.mapel', 1)
            ->where('baris.0.nama', 'Budi Santoso')
            ->where('baris.1.nama', 'Siti Aminah'));
});

test('wali kelas melihat seluruh mata pelajaran di kelas yang diwalikan', function () {
    $wali = User::factory()->waliKelas()->create();
    $guruMapelSatu = User::factory()->guru()->create();
    $guruMapelDua = User::factory()->guru()->create();

    [$kelas, $siswa] = buatKelasDenganSiswa('XI RPL 2', ['Rina', 'Doni'], $wali->id);
    buatJadwalAbsensi($kelas, $guruMapelSatu, 'Matematika', '2026-11-03', [$siswa[0]]);
    buatJadwalAbsensi($kelas, $guruMapelDua, 'Bahasa Indonesia', '2026-11-04', [$siswa[1]], StatusAbsensi::Izin, '09:00:00');

    $this->actingAs($wali)
        ->get(route('guru.rekap', ['tab' => 'kelas', 'dari' => '2026-11-01', 'sampai' => '2026-11-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'kelas')
            ->where('is_wali_kelas', true)
            ->has('kolom', 2)
            ->has('baris', 2)
            ->where('ringkasan.total', 2)
            ->where('ringkasan.hadir', 1)
            ->where('ringkasan.izin', 1)
            ->has('opsi.kelas', 1)
            ->has('opsi.mapel', 2));
});

test('guru bukan wali kelas tidak bisa memakai tab rekap kelas', function () {
    $guru = User::factory()->guru()->create();
    $waliLain = User::factory()->waliKelas()->create();

    [$kelas, $siswa] = buatKelasDenganSiswa('X TKJ 2', ['Joko'], $waliLain->id);
    buatJadwalAbsensi($kelas, $waliLain, 'Sejarah', '2026-11-03', $siswa->all());

    $this->actingAs($guru)
        ->get(route('guru.rekap', ['tab' => 'kelas']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tab', 'mapel')
            ->where('is_wali_kelas', false)
            ->has('kolom', 0)
            ->has('baris', 0)
            ->has('opsi.kelas', 0));
});

test('filter kelas dan mapel membatasi matriks rekap guru', function () {
    $guru = User::factory()->guru()->create();

    [$kelasSatu, $siswaSatu] = buatKelasDenganSiswa('X TKJ 1', ['Budi']);
    $jadwalSatu = buatJadwalAbsensi($kelasSatu, $guru, 'Matematika', '2026-11-03', $siswaSatu->all());

    [$kelasDua, $siswaDua] = buatKelasDenganSiswa('X TKJ 2', ['Siti']);
    $jadwalDua = buatJadwalAbsensi($kelasDua, $guru, 'Matematika', '2026-11-04', $siswaDua->all());

    $this->actingAs($guru)
        ->get(route('guru.rekap', [
            'kelas' => $kelasDua->id,
            'mapel' => $jadwalDua->mapel_id,
            'dari' => '2026-11-01',
            'sampai' => '2026-11-30',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.kelas', $kelasDua->id)
            ->where('filters.mapel', $jadwalDua->mapel_id)
            ->has('kolom', 1)
            ->where('kolom.0.kunci', '2026-11-04#'.$jadwalDua->id)
            ->has('baris', 1)
            ->where('baris.0.nama', 'Siti')
            ->where('ringkasan.total', 1));
});

test('wali kelas tidak melihat kelas lain yang tidak diwalikan', function () {
    $wali = User::factory()->waliKelas()->create();
    $guruLain = User::factory()->guru()->create();

    [$kelasWali, $siswaWali] = buatKelasDenganSiswa('XI RPL 1', ['Rina'], $wali->id);
    buatJadwalAbsensi($kelasWali, $guruLain, 'Matematika', '2026-11-03', $siswaWali->all());

    [$kelasLain, $siswaLain] = buatKelasDenganSiswa('XI RPL 2', ['Doni']);
    buatJadwalAbsensi($kelasLain, $guruLain, 'Fisika', '2026-11-04', $siswaLain->all());

    $this->actingAs($wali)
        ->get(route('guru.rekap', ['tab' => 'kelas']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('kolom', 1)
            ->has('baris', 1)
            ->where('baris.0.nama', 'Rina')
            ->has('opsi.kelas', 1)
            ->where('opsi.kelas.0.id', $kelasWali->id));
});

test('rentang tanggal terbalik ditolak validasi', function () {
    $guru = User::factory()->guru()->create();

    $this->actingAs($guru)
        ->get(route('guru.rekap', ['dari' => '2026-11-20', 'sampai' => '2026-11-01']))
        ->assertSessionHasErrors('sampai');
});
