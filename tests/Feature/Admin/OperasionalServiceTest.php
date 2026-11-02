<?php

use App\Models\DispensasiJadwal;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\PengaturanJamHarian;
use App\Models\PengaturanSekolah;
use App\Models\User;
use App\Services\OperasionalService;

function buatPengaturanGlobal(string $masuk = '07:00:00', string $pulang = '16:00:00'): void
{
    PengaturanSekolah::query()->updateOrCreate(['id' => 1], [
        'jam_masuk_default' => $masuk,
        'jam_pulang_default' => $pulang,
    ]);
}

test('kelas memakai jam default global saat tidak ada override', function () {
    buatPengaturanGlobal('07:15:00', '15:30:00');
    $kelas = Kelas::factory()->create([
        'jam_masuk_default' => null,
        'jam_pulang_default' => null,
    ]);

    $status = app(OperasionalService::class)->statusHariIni($kelas, '2026-11-02');

    expect($status['masuk'])->toBeTrue()
        ->and($status['jam_masuk'])->toBe('07:15')
        ->and($status['jam_pulang'])->toBe('15:30')
        ->and($status['keterangan_libur'])->toBeNull()
        ->and($status['dispensasi'])->toBeNull();
});

test('jam khusus kelas menang atas jam global', function () {
    buatPengaturanGlobal();
    $kelas = Kelas::factory()->create([
        'jam_masuk_default' => '06:45:00',
        'jam_pulang_default' => '14:00:00',
    ]);

    $status = app(OperasionalService::class)->statusHariIni($kelas, '2026-11-02');

    expect($status['jam_masuk'])->toBe('06:45')
        ->and($status['jam_pulang'])->toBe('14:00');
});

test('kelas memakai jam per hari saat tidak ada jam khusus kelas', function () {
    buatPengaturanGlobal('06:00:00', '16:00:00');
    PengaturanJamHarian::create([
        'hari' => 'senin',
        'jam_masuk' => '07:00:00',
        'jam_pulang' => '13:40:00',
    ]);
    $kelas = Kelas::factory()->create([
        'jam_masuk_default' => null,
        'jam_pulang_default' => null,
    ]);

    $status = app(OperasionalService::class)->statusHariIni($kelas, '2026-11-02');

    expect($status['jam_masuk'])->toBe('07:00')
        ->and($status['jam_pulang'])->toBe('13:40');
});

test('jam khusus kelas menang atas jam per hari', function () {
    buatPengaturanGlobal();
    PengaturanJamHarian::create([
        'hari' => 'senin',
        'jam_masuk' => '07:00:00',
        'jam_pulang' => '13:40:00',
    ]);
    $kelas = Kelas::factory()->create([
        'jam_masuk_default' => '06:45:00',
        'jam_pulang_default' => '14:00:00',
    ]);

    $status = app(OperasionalService::class)->statusHariIni($kelas, '2026-11-02');

    expect($status['jam_masuk'])->toBe('06:45')
        ->and($status['jam_pulang'])->toBe('14:00');
});

test('hari tanpa konfigurasi memakai jam global', function () {
    buatPengaturanGlobal('06:00:00', '16:00:00');

    $status = app(OperasionalService::class)->statusHariIni(
        Kelas::factory()->create(['jam_masuk_default' => null, 'jam_pulang_default' => null]),
        '2026-11-06',
    );

    expect($status['jam_masuk'])->toBe('06:00')
        ->and($status['jam_pulang'])->toBe('16:00');
});

test('hari libur membuat kelas tidak masuk', function () {
    buatPengaturanGlobal();
    $kelas = Kelas::factory()->create();
    Holiday::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya']);

    $status = app(OperasionalService::class)->statusHariIni($kelas, '2026-12-25');

    expect($status['masuk'])->toBeFalse()
        ->and($status['jam_masuk'])->toBeNull()
        ->and($status['jam_pulang'])->toBeNull()
        ->and($status['keterangan_libur'])->toBe('Hari Raya');
});

test('dispensasi semua kelas mengubah jam pulang', function () {
    buatPengaturanGlobal();
    $kelas = Kelas::factory()->create();
    $admin = User::factory()->admin()->create();
    DispensasiJadwal::create([
        'kelas_id' => null,
        'tanggal' => '2026-11-02',
        'jam_pulang_pengganti' => '11:30:00',
        'keterangan' => 'Kegiatan luar sekolah',
        'dibuat_oleh' => $admin->id,
    ]);

    $status = app(OperasionalService::class)->statusHariIni($kelas, '2026-11-02');

    expect($status['masuk'])->toBeTrue()
        ->and($status['jam_pulang'])->toBe('11:30')
        ->and($status['dispensasi'])->toMatchArray([
            'jam_pulang_pengganti' => '11:30',
            'keterangan' => 'Kegiatan luar sekolah',
        ]);
});

test('dispensasi khusus kelas menang atas dispensasi semua kelas', function () {
    buatPengaturanGlobal();
    $kelas = Kelas::factory()->create();
    $kelasLain = Kelas::factory()->create();
    $admin = User::factory()->admin()->create();
    DispensasiJadwal::create([
        'kelas_id' => null,
        'tanggal' => '2026-11-02',
        'jam_pulang_pengganti' => '11:30:00',
        'keterangan' => 'Semua kelas',
        'dibuat_oleh' => $admin->id,
    ]);
    DispensasiJadwal::create([
        'kelas_id' => $kelas->id,
        'tanggal' => '2026-11-02',
        'jam_pulang_pengganti' => '10:00:00',
        'keterangan' => 'Khusus kelas',
        'dibuat_oleh' => $admin->id,
    ]);

    $statusKelas = app(OperasionalService::class)->statusHariIni($kelas, '2026-11-02');
    $statusLain = app(OperasionalService::class)->statusHariIni($kelasLain, '2026-11-02');

    expect($statusKelas['jam_pulang'])->toBe('10:00')
        ->and($statusKelas['dispensasi']['keterangan'])->toBe('Khusus kelas')
        ->and($statusLain['jam_pulang'])->toBe('11:30')
        ->and($statusLain['dispensasi']['keterangan'])->toBe('Semua kelas');
});
