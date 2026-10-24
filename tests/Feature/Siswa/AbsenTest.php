<?php

use App\Models\Absensi;
use App\Models\AbsensiToken;
use App\Models\Holiday;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\TokenQrService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * 2026-11-03 adalah hari Selasa.
 */
function siapkanSiswaDenganKelas(): array
{
    $siswa = User::factory()->siswa()->create();
    $kelas = Kelas::factory()->create(['nama' => 'X TKJ 1']);
    KelasSiswa::factory()->create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2026/2027',
    ]);

    return [$siswa, $kelas];
}

function siapkanJadwal(Kelas $kelas, string $mulai = '07:00:00', string $selesai = '08:30:00'): JadwalPelajaran
{
    return JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'mapel_id' => MataPelajaran::factory()->create(['nama' => 'Matematika'])->id,
        'hari' => 'selasa',
        'jam_mulai' => $mulai,
        'jam_selesai' => $selesai,
    ]);
}

beforeEach(function () {
    Carbon::setTestNow('2026-11-03 07:15:00');
});

afterEach(function () {
    Carbon::setTestNow();
});

test('token qr berlaku 60 detik dan terikat siswa jadwal tanggal', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);

    $token = app(TokenQrService::class)->buatToken($siswa, $jadwal);

    expect($token->siswa_id)->toBe($siswa->id)
        ->and($token->jadwal_id)->toBe($jadwal->id)
        ->and($token->tanggal->format('Y-m-d'))->toBe('2026-11-03')
        ->and($token->expires_at->equalTo(Carbon::parse('2026-11-03 07:16:00')))->toBeTrue()
        ->and($token->is_used)->toBeFalse()
        ->and(strlen($token->token))->toBe(64);
});

test('token baru menggantikan token lama yang belum terpakai', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);
    $service = app(TokenQrService::class);

    $lama = $service->buatToken($siswa, $jadwal);
    $baru = $service->buatToken($siswa, $jadwal);

    expect($baru->token)->not->toBe($lama->token)
        ->and(AbsensiToken::query()->where('siswa_id', $siswa->id)->count())->toBe(1)
        ->and(AbsensiToken::query()->whereKey($lama->id)->exists())->toBeFalse();
});

test('siswa di luar kelas jadwal ditolak', function () {
    [$siswa] = siapkanSiswaDenganKelas();
    $kelasLain = Kelas::factory()->create(['nama' => 'XI TKJ 2']);
    $jadwal = siapkanJadwal($kelasLain);

    expect(fn () => app(TokenQrService::class)->buatToken($siswa, $jadwal))
        ->toThrow(ValidationException::class);
});

test('token ditolak pada hari libur', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);
    Holiday::create(['tanggal' => '2026-11-03', 'keterangan' => 'Libur']);

    expect(fn () => app(TokenQrService::class)->buatToken($siswa, $jadwal))
        ->toThrow(ValidationException::class);
});

test('token ditolak di luar jam pelajaran', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);

    Carbon::setTestNow('2026-11-03 10:00:00');

    expect(fn () => app(TokenQrService::class)->buatToken($siswa, $jadwal))
        ->toThrow(ValidationException::class);
});

test('jadwal aktif hanya memuat jadwal kelas siswa yang sedang berlangsung', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $aktif = siapkanJadwal($kelas, '07:00:00', '08:30:00');
    siapkanJadwal($kelas, '09:00:00', '10:30:00');

    $kelasLain = Kelas::factory()->create();
    siapkanJadwal($kelasLain, '07:00:00', '08:30:00');

    $hasil = app(TokenQrService::class)->jadwalAktif($siswa);

    expect($hasil)->toHaveCount(1)
        ->and($hasil->first()->id)->toBe($aktif->id);
});

test('halaman absen menampilkan jadwal aktif dan status awal', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);

    $this->actingAs($siswa)
        ->get('/siswa/absen?jadwal='.$jadwal->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('siswa/Absen')
            ->has('jadwal', 1)
            ->where('jadwal.0.mapel.nama', 'Matematika')
            ->where('terpilih', $jadwal->id)
            ->where('absensi.status', 'belum')
            ->where('masa_berlaku', 60)
        );
});

test('siswa membuat token lewat halaman absen', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);

    $this->actingAs($siswa)
        ->post('/siswa/absen/token', ['jadwal_id' => $jadwal->id])
        ->assertRedirect('/siswa/absen?jadwal='.$jadwal->id);

    expect(AbsensiToken::query()->where('siswa_id', $siswa->id)->count())->toBe(1);
});

test('status token berubah menjadi berhasil setelah absensi tercatat', function () {
    [$siswa, $kelas] = siapkanSiswaDenganKelas();
    $jadwal = siapkanJadwal($kelas);

    $this->actingAs($siswa)
        ->getJson("/siswa/absen/status/{$jadwal->id}")
        ->assertOk()
        ->assertJsonPath('status', 'belum');

    Absensi::factory()->create([
        'siswa_id' => $siswa->id,
        'jadwal_id' => $jadwal->id,
        'tanggal' => '2026-11-03',
        'waktu_scan' => Carbon::parse('2026-11-03 07:16:00'),
    ]);

    $this->actingAs($siswa)
        ->getJson("/siswa/absen/status/{$jadwal->id}")
        ->assertOk()
        ->assertJsonPath('status', 'berhasil')
        ->assertJsonPath('waktu_scan', '07:16:00');
});

test('siswa tidak bisa memantau status jadwal kelas lain', function () {
    [$siswa] = siapkanSiswaDenganKelas();
    $kelasLain = Kelas::factory()->create();
    $jadwal = siapkanJadwal($kelasLain);

    $this->actingAs($siswa)
        ->getJson("/siswa/absen/status/{$jadwal->id}")
        ->assertForbidden();
});
