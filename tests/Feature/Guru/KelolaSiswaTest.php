<?php

use App\Enums\MetodeAbsensi;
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
 * @return array{guru: User, siswa: User, kelas: Kelas, jadwal: JadwalPelajaran}
 */
function siapkanKelolaSiswa(): array
{
    $guru = User::factory()->guru()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Budi Santoso']);
    $kelas = Kelas::factory()->create([
        'nama' => 'X TKJ 1',
        'wali_kelas_id' => User::factory()->waliKelas()->create()->id,
    ]);
    $mapel = MataPelajaran::factory()->create(['nama' => 'Matematika']);

    KelasSiswa::factory()->create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2026/2027',
    ]);

    $jadwal = JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
        'hari' => 'selasa',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '08:30:00',
    ]);

    return compact('guru', 'siswa', 'kelas', 'jadwal');
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-03 07:10:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('guru melihat siswa pada jadwalnya hari ini', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    $this->actingAs($guru)
        ->get(route('guru.siswa'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guru/KelolaSiswa')
            ->where('terpilih.id', $jadwal->id)
            ->where('filters.jadwal', $jadwal->id)
            ->has('siswa', 1)
            ->where('siswa.0.id', $siswa->id)
            ->where('siswa.0.nama', 'Budi Santoso')
            ->where('siswa.0.status', null));
});

test('guru melihat status absensi yang sudah tercatat beserta keterangannya', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    Absensi::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'status' => StatusAbsensi::Izin,
        'keterangan' => 'Acara keluarga',
        'metode' => MetodeAbsensi::Manual,
        'waktu_scan' => null,
        'diubah_oleh' => $guru->id,
    ]);

    $this->actingAs($guru)
        ->get(route('guru.siswa'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('siswa.0.status', 'izin')
            ->where('siswa.0.keterangan', 'Acara keluarga')
            ->where('siswa.0.metode', 'manual')
            ->where('siswa.0.diubah_oleh', $guru->name));
});

test('wali kelas melihat jadwal guru lain untuk kelas yang diwalikan', function () {
    $wali = User::factory()->waliKelas()->create();
    $guruLain = User::factory()->guru()->create();
    $kelas = Kelas::factory()->create(['nama' => 'XI RPL 1', 'wali_kelas_id' => $wali->id]);

    $jadwal = JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'guru_id' => $guruLain->id,
        'hari' => 'selasa',
        'jam_mulai' => '09:15:00',
        'jam_selesai' => '10:00:00',
    ]);

    $this->actingAs($wali)
        ->get(route('guru.siswa'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('terpilih.id', $jadwal->id)
            ->where('terpilih.kelas', 'XI RPL 1'));
});

test('guru tidak melihat jadwal guru lain di kelas yang tidak diwalikan', function () {
    $guru = User::factory()->guru()->create();
    $guruLain = User::factory()->guru()->create();
    $kelasLain = Kelas::factory()->create(['wali_kelas_id' => $guruLain->id]);

    JadwalPelajaran::factory()->create([
        'kelas_id' => $kelasLain->id,
        'guru_id' => $guruLain->id,
        'hari' => 'selasa',
        'jam_mulai' => '09:15:00',
        'jam_selesai' => '10:00:00',
    ]);

    $this->actingAs($guru)
        ->get(route('guru.siswa'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('terpilih', null)
            ->has('siswa', 0));
});

test('filter kelas dan jadwal membatasi data yang tampil', function () {
    ['guru' => $guru] = siapkanKelolaSiswa();
    $kelasKedua = Kelas::factory()->create(['nama' => 'XI RPL 2']);
    $jadwalKedua = JadwalPelajaran::factory()->create([
        'kelas_id' => $kelasKedua->id,
        'guru_id' => $guru->id,
        'hari' => 'selasa',
        'jam_mulai' => '09:15:00',
        'jam_selesai' => '10:00:00',
    ]);
    $siswaKedua = User::factory()->siswa()->create(['name' => 'Siti Aminah']);
    KelasSiswa::factory()->create([
        'siswa_id' => $siswaKedua->id,
        'kelas_id' => $kelasKedua->id,
        'tahun_ajaran' => '2026/2027',
    ]);

    $this->actingAs($guru)
        ->get(route('guru.siswa', ['kelas' => $kelasKedua->id, 'jadwal' => $jadwalKedua->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.kelas', $kelasKedua->id)
            ->where('filters.jadwal', $jadwalKedua->id)
            ->where('terpilih.id', $jadwalKedua->id)
            ->has('siswa', 1)
            ->where('siswa.0.nama', 'Siti Aminah')
            ->has('kelas', 2));

});

test('guru mengubah status manual dan membuat baris absensi baru', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    $this->actingAs($guru)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'izin',
            'keterangan' => 'Mengikuti lomba',
        ])
        ->assertRedirect(route('guru.siswa', ['kelas' => $jadwal->kelas_id, 'jadwal' => $jadwal->id]));

    $this->assertDatabaseHas('absensi', [
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'status' => 'izin',
        'keterangan' => 'Mengikuti lomba',
        'metode' => 'manual',
        'waktu_scan' => null,
        'diubah_oleh' => $guru->id,
    ]);
});

test('guru mengubah absensi yang sudah ada tanpa membuat duplikat', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    Absensi::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'status' => StatusAbsensi::Hadir,
        'metode' => MetodeAbsensi::Qr,
        'waktu_scan' => '2026-11-03 07:05:00',
        'diubah_oleh' => null,
    ]);

    $this->actingAs($guru)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'alpa',
            'keterangan' => 'Tidak hadir tanpa kabar',
        ])
        ->assertRedirect();

    expect(Absensi::query()->count())->toBe(1);

    $absensi = Absensi::query()->first();

    expect($absensi->status)->toBe(StatusAbsensi::Alpa)
        ->and($absensi->metode)->toBe(MetodeAbsensi::Manual)
        ->and($absensi->waktu_scan?->format('H:i'))->toBe('07:05')
        ->and($absensi->diubah_oleh)->toBe($guru->id);
});

test('status hadir manual mengisi waktu scan saat belum ada', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    $this->actingAs($guru)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'hadir',
        ])
        ->assertRedirect();

    $absensi = Absensi::query()->first();

    expect($absensi->waktu_scan?->format('H:i'))->toBe('07:10');
});

test('guru lain tidak boleh mengubah absensi jadwal yang bukan miliknya', function () {
    ['siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();
    $guruLain = User::factory()->guru()->create();

    $this->actingAs($guruLain)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'izin',
        ])
        ->assertForbidden();

    expect(Absensi::query()->count())->toBe(0);
});

test('wali kelas boleh mengubah absensi guru lain di kelasnya', function () {
    ['siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();
    $wali = User::factory()->waliKelas()->create();
    $jadwal->kelas->update(['wali_kelas_id' => $wali->id]);
    $jadwal->kelas->refresh();

    $this->actingAs($wali)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'sakit',
            'keterangan' => 'Surat dokter',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('absensi', [
        'siswa_id' => $siswa->id,
        'status' => 'sakit',
        'diubah_oleh' => $wali->id,
    ]);
});

test('siswa di luar kelas jadwal tidak dapat diubah', function () {
    ['guru' => $guru, 'jadwal' => $jadwal] = siapkanKelolaSiswa();
    $siswaLain = User::factory()->siswa()->create();

    $this->actingAs($guru)
        ->patch(route('guru.siswa.update', [$jadwal, $siswaLain]), [
            'status' => 'izin',
        ])
        ->assertNotFound();

    expect(Absensi::query()->count())->toBe(0);
});

test('status absensi di luar daftar ditolak', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    $this->actingAs($guru)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'bolos',
        ])
        ->assertSessionHasErrors('status');

    expect(Absensi::query()->count())->toBe(0);
});

test('keterangan manual dibatasi 255 karakter', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanKelolaSiswa();

    $this->actingAs($guru)
        ->patch(route('guru.siswa.update', [$jadwal, $siswa]), [
            'status' => 'izin',
            'keterangan' => str_repeat('a', 256),
        ])
        ->assertSessionHasErrors('keterangan');

    expect(Absensi::query()->count())->toBe(0);
});
