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

/**
 * 2026-11-03 adalah hari Selasa.
 *
 * @return array{siswa: User, kelas: Kelas, matematika: MataPelajaran, ipa: MataPelajaran, jadwalMatematika: JadwalPelajaran, jadwalIpa: JadwalPelajaran}
 */
function siapkanRekapSiswa(): array
{
    $siswa = User::factory()->siswa()->create(['name' => 'Budi Santoso', 'nis' => '30000001']);
    $kelas = Kelas::factory()->create(['nama' => 'X TKJ 1']);

    KelasSiswa::factory()->create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2026/2027',
    ]);

    $matematika = MataPelajaran::factory()->create(['nama' => 'Matematika', 'kode' => 'MTK']);
    $ipa = MataPelajaran::factory()->create(['nama' => 'Ilmu Pengetahuan Alam', 'kode' => 'IPA']);

    $jadwalMatematika = JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'mapel_id' => $matematika->id,
        'hari' => 'selasa',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '08:30:00',
    ]);

    $jadwalIpa = JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'mapel_id' => $ipa->id,
        'hari' => 'rabu',
        'jam_mulai' => '09:00:00',
        'jam_selesai' => '10:30:00',
    ]);

    return compact('siswa', 'kelas', 'matematika', 'ipa', 'jadwalMatematika', 'jadwalIpa');
}

function buatAbsensi(User $siswa, JadwalPelajaran $jadwal, string $tanggal, StatusAbsensi $status): Absensi
{
    return Absensi::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => $tanggal,
        'status' => $status,
        'metode' => 'qr',
        'waktu_scan' => $tanggal.' 07:05:00',
        'diubah_oleh' => null,
    ]);
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('siswa melihat ringkasan dan riwayat absensinya sendiri', function () {
    ['siswa' => $siswa, 'jadwalMatematika' => $matematika, 'jadwalIpa' => $ipa] = siapkanRekapSiswa();

    buatAbsensi($siswa, $matematika, '2026-11-03', StatusAbsensi::Hadir);
    buatAbsensi($siswa, $matematika, '2026-11-10', StatusAbsensi::Hadir);
    buatAbsensi($siswa, $ipa, '2026-11-04', StatusAbsensi::Izin);

    $this->actingAs($siswa)
        ->get(route('siswa.rekap', ['dari' => '2026-11-01', 'sampai' => '2026-11-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('siswa/Rekap')
            ->where('ringkasan.hadir', 2)
            ->where('ringkasan.izin', 1)
            ->where('ringkasan.total', 3)
            ->where('ringkasan.persentase_kehadiran', 66.7)
            ->has('per_mapel', 2)
            ->has('riwayat', 3)
            ->where('riwayat.0.mapel', 'Matematika')
            ->where('riwayat.0.status', 'hadir'));
});

test('siswa tidak melihat absensi milik siswa lain', function () {
    ['siswa' => $siswa, 'jadwalMatematika' => $matematika] = siapkanRekapSiswa();

    $siswaLain = User::factory()->siswa()->create(['name' => 'Siti Aminah']);

    buatAbsensi($siswa, $matematika, '2026-11-03', StatusAbsensi::Hadir);
    buatAbsensi($siswaLain, $matematika, '2026-11-03', StatusAbsensi::Alpa);

    $this->actingAs($siswa)
        ->get(route('siswa.rekap'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ringkasan.total', 1)
            ->where('ringkasan.hadir', 1)
            ->where('ringkasan.alpa', 0)
            ->has('riwayat', 1));
});

test('filter mata pelajaran membatasi ringkasan dan riwayat', function () {
    ['siswa' => $siswa, 'matematika' => $matematika, 'jadwalMatematika' => $jadwalMatematika, 'jadwalIpa' => $jadwalIpa] = siapkanRekapSiswa();

    buatAbsensi($siswa, $jadwalMatematika, '2026-11-03', StatusAbsensi::Hadir);
    buatAbsensi($siswa, $jadwalIpa, '2026-11-04', StatusAbsensi::Sakit);

    $this->actingAs($siswa)
        ->get(route('siswa.rekap', ['mapel' => $matematika->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.mapel', $matematika->id)
            ->where('ringkasan.total', 1)
            ->where('ringkasan.hadir', 1)
            ->where('ringkasan.sakit', 0)
            ->has('per_mapel', 1)
            ->where('per_mapel.0.kode', 'MTK')
            ->has('riwayat', 1));
});

test('filter rentang tanggal mengecualikan absensi di luar rentang', function () {
    ['siswa' => $siswa, 'jadwalMatematika' => $jadwalMatematika] = siapkanRekapSiswa();

    buatAbsensi($siswa, $jadwalMatematika, '2026-10-31', StatusAbsensi::Alpa);
    buatAbsensi($siswa, $jadwalMatematika, '2026-11-10', StatusAbsensi::Hadir);

    $this->actingAs($siswa)
        ->get(route('siswa.rekap', ['dari' => '2026-11-01', 'sampai' => '2026-11-30']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('ringkasan.total', 1)
            ->where('ringkasan.hadir', 1)
            ->has('riwayat', 1)
            ->where('riwayat.0.tanggal', '2026-11-10'));
});

test('rentang tanggal terbalik ditolak validasi', function () {
    ['siswa' => $siswa] = siapkanRekapSiswa();

    $this->actingAs($siswa)
        ->get(route('siswa.rekap', ['dari' => '2026-11-20', 'sampai' => '2026-11-01']))
        ->assertSessionHasErrors('sampai');
});
