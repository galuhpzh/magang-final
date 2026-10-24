<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\AbsensiToken;
use App\Models\Holiday;
use App\Models\JadwalPelajaran;
use App\Models\KelasSiswa;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Generate dan pantau token QR absensi siswa — ISSUE.md Phase 3a.
 *
 * Token acak, berlaku 60 detik, sekali pakai, terikat siswa + jadwal +
 * tanggal. Token hanya boleh dibuat saat jadwal sedang berlangsung, pada
 * hari yang sama, dan bukan hari libur.
 */
class TokenQrService
{
    public const MASA_BERLAKU_DETIK = 60;

    /**
     * Jadwal hari ini yang sedang berlangsung untuk kelas siswa.
     *
     * @return Collection<int, JadwalPelajaran>
     */
    public function jadwalAktif(User $siswa, ?CarbonInterface $sekarang = null): Collection
    {
        $sekarang ??= now();

        $kelasIds = KelasSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->pluck('kelas_id');

        if ($kelasIds->isEmpty() || $this->apakahHariLibur($sekarang->toDateString())) {
            return new Collection;
        }

        $jam = $sekarang->format('H:i:s');

        return JadwalPelajaran::query()
            ->with(['mapel:id,kode,nama', 'guru:id,name'])
            ->whereIn('kelas_id', $kelasIds)
            ->where('hari', $this->hariDari($sekarang))
            ->where('jam_mulai', '<=', $jam)
            ->where('jam_selesai', '>=', $jam)
            ->orderBy('jam_mulai')
            ->get();
    }

    /**
     * Buat token baru untuk siswa pada jadwal tertentu. Token lama yang
     * belum terpakai pada jadwal & tanggal yang sama diganti.
     */
    public function buatToken(User $siswa, JadwalPelajaran $jadwal, ?CarbonInterface $sekarang = null): AbsensiToken
    {
        $sekarang ??= now();

        $this->pastikanBolehAbsen($siswa, $jadwal, $sekarang);

        $tanggal = $sekarang->toDateString();

        return DB::transaction(function () use ($siswa, $jadwal, $sekarang, $tanggal): AbsensiToken {
            AbsensiToken::query()
                ->where('siswa_id', $siswa->id)
                ->where('jadwal_id', $jadwal->id)
                ->where('tanggal', $tanggal)
                ->where('is_used', false)
                ->delete();

            return AbsensiToken::create([
                'siswa_id' => $siswa->id,
                'jadwal_id' => $jadwal->id,
                'token' => Str::random(64),
                'tanggal' => $tanggal,
                'expires_at' => $sekarang->copy()->addSeconds(self::MASA_BERLAKU_DETIK),
                'is_used' => false,
            ]);
        });
    }

    /**
     * Status absensi siswa pada jadwal hari ini beserta token terakhir.
     *
     * @return array{
     *     status: 'belum'|'menunggu'|'berhasil'|'kedaluwarsa',
     *     token: string|null,
     *     kedaluwarsa_pada: string|null,
     *     sisa_detik: int,
     *     waktu_scan: string|null
     * }
     */
    public function statusUntuk(User $siswa, JadwalPelajaran $jadwal, ?CarbonInterface $sekarang = null): array
    {
        $sekarang ??= now();
        $tanggal = $sekarang->toDateString();

        $absensi = Absensi::query()
            ->where('siswa_id', $siswa->id)
            ->where('jadwal_id', $jadwal->id)
            ->where('tanggal', $tanggal)
            ->first();

        if ($absensi !== null) {
            $hasil = [
                'status' => 'berhasil',
                'token' => null,
                'kedaluwarsa_pada' => null,
                'sisa_detik' => 0,
                'waktu_scan' => $absensi->waktu_scan?->format('H:i:s'),
            ];

            return $hasil;
        }

        $token = AbsensiToken::query()
            ->where('siswa_id', $siswa->id)
            ->where('jadwal_id', $jadwal->id)
            ->where('tanggal', $tanggal)
            ->where('is_used', false)
            ->latest('id')
            ->first();

        if ($token === null) {
            $hasil = [
                'status' => 'belum',
                'token' => null,
                'kedaluwarsa_pada' => null,
                'sisa_detik' => 0,
                'waktu_scan' => null,
            ];

            return $hasil;
        }

        $aktif = $token->expires_at->greaterThan($sekarang);

        $hasil = [
            'status' => $aktif ? 'menunggu' : 'kedaluwarsa',
            'token' => $token->token,
            'kedaluwarsa_pada' => $token->expires_at->toIso8601String(),
            'sisa_detik' => $aktif ? (int) max(0, $sekarang->diffInSeconds($token->expires_at, false)) : 0,
            'waktu_scan' => null,
        ];

        return $hasil;
    }

    /**
     * Apakah jadwal ini milik kelas siswa (untuk pengecekan akses status).
     */
    public function jadwalMilikSiswa(User $siswa, JadwalPelajaran $jadwal): bool
    {
        return KelasSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->where('kelas_id', $jadwal->kelas_id)
            ->exists();
    }

    /**
     * Apakah siswa berhak absen pada jadwal ini sekarang. Dipakai juga
     * untuk memastikan kepemilikan saat mengecek status.
     */
    public function bolehAbsen(User $siswa, JadwalPelajaran $jadwal, ?CarbonInterface $sekarang = null): bool
    {
        try {
            $this->pastikanBolehAbsen($siswa, $jadwal, $sekarang ?? now());
        } catch (ValidationException) {
            return false;
        }

        return true;
    }

    /**
     * @throws ValidationException
     */
    private function pastikanBolehAbsen(User $siswa, JadwalPelajaran $jadwal, CarbonInterface $sekarang): void
    {
        $anggota = KelasSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->where('kelas_id', $jadwal->kelas_id)
            ->exists();

        if (! $anggota) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Jadwal ini bukan untuk kelas Anda.',
            ]);
        }

        if ($this->apakahHariLibur($sekarang->toDateString())) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Hari ini hari libur sekolah.',
            ]);
        }

        if ($jadwal->hari->value !== $this->hariDari($sekarang)) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Jadwal ini bukan untuk hari ini.',
            ]);
        }

        $jam = $sekarang->format('H:i:s');

        if ($jam < $jadwal->jam_mulai || $jam > $jadwal->jam_selesai) {
            throw ValidationException::withMessages([
                'jadwal_id' => 'Mata pelajaran ini sedang tidak berlangsung.',
            ]);
        }
    }

    private function apakahHariLibur(string $tanggal): bool
    {
        return Holiday::query()->where('tanggal', $tanggal)->exists();
    }

    /**
     * Nama hari Bahasa Indonesia dari tanggal.
     */
    private function hariDari(CarbonInterface $waktu): string
    {
        $peta = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

        return $peta[$waktu->dayOfWeekIso - 1];
    }
}
