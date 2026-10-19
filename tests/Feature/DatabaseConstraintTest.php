<?php

use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use Illuminate\Database\QueryException;

test('menolak absensi duplikat untuk siswa, jadwal, dan tanggal yang sama', function () {
    $absensi = Absensi::factory()->create();

    expect(fn () => Absensi::factory()->create([
        'siswa_id' => $absensi->siswa_id,
        'jadwal_id' => $absensi->jadwal_id,
        'tanggal' => $absensi->tanggal->toDateString(),
    ]))->toThrow(QueryException::class);
});

test('menolak jadwal yang bentrok pada kelas, hari, dan jam mulai yang sama', function () {
    $jadwal = JadwalPelajaran::factory()->create();

    expect(fn () => JadwalPelajaran::factory()->create([
        'kelas_id' => $jadwal->kelas_id,
        'hari' => $jadwal->hari->value,
        'jam_mulai' => $jadwal->jam_mulai,
    ]))->toThrow(QueryException::class);
});
