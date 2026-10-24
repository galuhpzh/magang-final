<?php

use App\Enums\MetodeAbsensi;
use App\Enums\StatusAbsensi;
use App\Enums\StatusScan;
use App\Models\Absensi;
use App\Models\AbsensiToken;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\ScanLog;
use App\Models\User;
use App\Services\AbsensiService;
use App\Services\TokenQrService;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * 2026-11-03 adalah hari Selasa.
 *
 * @return array{guru: User, siswa: User, kelas: Kelas, jadwal: JadwalPelajaran}
 */
function siapkanSesiScan(): array
{
    $guru = User::factory()->guru()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Budi Santoso']);
    $kelas = Kelas::factory()->create(['nama' => 'X TKJ 1']);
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

function buatTokenScan(User $siswa, JadwalPelajaran $jadwal, ?Carbon $kedaluwarsa = null): AbsensiToken
{
    return AbsensiToken::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'expires_at' => $kedaluwarsa ?? Carbon::parse('2026-11-03 07:06:00'),
        'is_used' => false,
    ]);
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-03 07:05:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('scan token valid mencatat absensi hadir dan menandai token terpakai', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal);

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('success')
        ->and($hasil['berhasil'])->toBeTrue()
        ->and($hasil['status_absensi'])->toBe('hadir')
        ->and($hasil['siswa']['nama'])->toBe('Budi Santoso')
        ->and($hasil['jumlah_hari_ini'])->toBe(1);

    $this->assertDatabaseHas('absensi', [
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'status' => StatusAbsensi::Hadir->value,
        'metode' => MetodeAbsensi::Qr->value,
    ]);

    expect($token->fresh()->is_used)->toBeTrue()
        ->and(ScanLog::query()->where('status_scan', StatusScan::Success)->count())->toBe(1)
        ->and(ScanLog::query()->first()->ip_address)->toBe('10.0.0.5');
});

test('scan tepat 15 menit setelah jam mulai masih hadir', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal, Carbon::parse('2026-11-03 07:20:00'));

    Carbon::setTestNow('2026-11-03 07:15:00');

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status_absensi'])->toBe('hadir');
});

test('scan setelah toleransi 15 menit dicatat terlambat', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal, Carbon::parse('2026-11-03 07:21:00'));

    Carbon::setTestNow('2026-11-03 07:16:00');

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('success')
        ->and($hasil['status_absensi'])->toBe('terlambat');

    $this->assertDatabaseHas('absensi', [
        'siswa_id' => $siswa->id,
        'status' => StatusAbsensi::Terlambat->value,
    ]);
});

test('token kedaluwarsa ditolak dan dicatat', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal, Carbon::parse('2026-11-03 07:05:00'));

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('expired')
        ->and($hasil['berhasil'])->toBeFalse()
        ->and($hasil['siswa']['nama'])->toBe('Budi Santoso');

    $this->assertDatabaseMissing('absensi', ['siswa_id' => $siswa->id]);
    expect(ScanLog::query()->where('status_scan', StatusScan::Expired)->count())->toBe(1)
        ->and($token->fresh()->is_used)->toBeFalse();
});

test('token yang sudah terpakai ditolak', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal);
    $token->update(['is_used' => true]);

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('used');
    $this->assertDatabaseMissing('absensi', ['siswa_id' => $siswa->id]);
    expect(ScanLog::query()->where('status_scan', StatusScan::Used)->count())->toBe(1);
});

test('scan kedua dengan token sama tidak membuat absensi ganda', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal);
    $service = app(AbsensiService::class);

    $pertama = $service->prosesScan($guru, $token->token, '10.0.0.5');
    $kedua = $service->prosesScan($guru, $token->token, '10.0.0.6');

    expect($pertama['status'])->toBe('success')
        ->and($kedua['status'])->toBe('used')
        ->and(Absensi::query()->where('siswa_id', $siswa->id)->count())->toBe(1)
        ->and(ScanLog::query()->where('status_scan', StatusScan::Success)->count())->toBe(1);
});

test('absensi yang sudah ada menghasilkan status duplikat', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal);

    Absensi::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'status' => StatusAbsensi::Hadir,
        'metode' => MetodeAbsensi::Manual,
    ]);

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('duplicate')
        ->and(Absensi::query()->where('siswa_id', $siswa->id)->count())->toBe(1)
        ->and(ScanLog::query()->where('status_scan', StatusScan::Duplicate)->count())->toBe(1);
});

test('token tidak dikenal ditolak tanpa identitas siswa', function () {
    ['guru' => $guru] = siapkanSesiScan();

    $hasil = app(AbsensiService::class)->prosesScan($guru, str_repeat('a', 64), '10.0.0.5');

    expect($hasil['status'])->toBe('invalid')
        ->and($hasil['siswa'])->toBeNull();

    expect(ScanLog::query()->where('status_scan', StatusScan::Invalid)->first())
        ->siswa_id->toBeNull()
        ->guru_id->toBe($guru->id);
});

test('guru yang bukan pengampu jadwal ditolak', function () {
    ['siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $guruLain = User::factory()->guru()->create();
    $token = buatTokenScan($siswa, $jadwal);

    $hasil = app(AbsensiService::class)->prosesScan($guruLain, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('invalid')
        ->and($hasil['siswa'])->toBeNull();

    $this->assertDatabaseMissing('absensi', ['siswa_id' => $siswa->id]);
    expect(ScanLog::query()->where('guru_id', $guruLain->id)->where('status_scan', StatusScan::Invalid)->exists())->toBeTrue();
});

test('guru memproses token lewat endpoint scan', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = buatTokenScan($siswa, $jadwal);

    $this->actingAs($guru)
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
        ->postJson('/guru/scan', ['token' => $token->token])
        ->assertOk()
        ->assertJsonPath('status', 'success')
        ->assertJsonPath('siswa.nama', 'Budi Santoso')
        ->assertJsonPath('status_absensi', 'hadir')
        ->assertJsonPath('jumlah_hari_ini', 1);

    $this->assertDatabaseHas('absensi', ['siswa_id' => $siswa->id, 'jadwal_id' => $jadwal->id]);
});

test('endpoint scan memvalidasi token wajib diisi', function () {
    ['guru' => $guru] = siapkanSesiScan();

    $this->actingAs($guru)
        ->postJson('/guru/scan', ['token' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('token');
});

test('halaman scan menampilkan jadwal guru hari ini dan jumlah discan', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    Absensi::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'metode' => MetodeAbsensi::Qr,
    ]);

    $this->actingAs($guru)
        ->get('/guru/scan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guru/Scan')
            ->has('jadwal', 1)
            ->where('jadwal.0.mapel', 'Matematika')
            ->where('jadwal.0.kelas', 'X TKJ 1')
            ->where('jadwal.0.jumlah_discan', 1)
            ->where('total_hari_ini', 0)
            ->where('toleransi_menit', AbsensiService::TOLERANSI_MENIT)
        );
});

test('halaman scan hanya memuat jadwal milik guru', function () {
    ['guru' => $guru] = siapkanSesiScan();
    ['guru' => $guruLain] = siapkanSesiScan();

    $this->actingAs($guru)
        ->get('/guru/scan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('jadwal', 1)
            ->where('jadwal.0.mapel', 'Matematika')
        );

    expect(JadwalPelajaran::query()->where('guru_id', $guruLain->id)->count())->toBe(1);
});

test('token dari layanan siswa dapat diproses guru', function () {
    ['guru' => $guru, 'siswa' => $siswa, 'jadwal' => $jadwal] = siapkanSesiScan();
    $token = app(TokenQrService::class)->buatToken($siswa, $jadwal);

    Carbon::setTestNow('2026-11-03 07:05:30');

    $hasil = app(AbsensiService::class)->prosesScan($guru, $token->token, '10.0.0.5');

    expect($hasil['status'])->toBe('success');
});
