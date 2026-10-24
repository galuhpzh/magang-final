<?php

namespace App\Services;

use App\Enums\MetodeAbsensi;
use App\Enums\StatusAbsensi;
use App\Enums\StatusScan;
use App\Models\Absensi;
use App\Models\AbsensiToken;
use App\Models\JadwalPelajaran;
use App\Models\ScanLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Proses scan QR absensi oleh guru — ISSUE.md Phase 3b.
 *
 * Seluruh proses berjalan dalam satu transaksi dengan row lock pada token
 * agar token sekali pakai tidak bisa diproses dua kali. Setiap percobaan,
 * termasuk yang gagal, dicatat ke `scan_logs` (append-only).
 */
class AbsensiService
{
    /**
     * Toleransi keterlambatan yang disetujui owner: 15 menit.
     */
    public const TOLERANSI_MENIT = 15;

    /**
     * @return array{
     *     status: 'success'|'expired'|'used'|'duplicate'|'invalid',
     *     berhasil: bool,
     *     pesan: string,
     *     siswa: array{id: int, nama: string, nis: string|null}|null,
     *     jadwal: array{id: int, mapel: string, kelas: string}|null,
     *     status_absensi: 'hadir'|'terlambat'|null,
     *     waktu_scan: string|null,
     *     jumlah_hari_ini: int
     * }
     */
    public function prosesScan(
        User $guru,
        string $token,
        string $ipAddress,
        ?CarbonInterface $sekarang = null,
    ): array {
        $sekarang ??= now();

        return DB::transaction(function () use ($guru, $token, $ipAddress, $sekarang): array {
            $tokenRow = AbsensiToken::query()
                ->where('token', $token)
                ->lockForUpdate()
                ->first();

            if ($tokenRow === null) {
                $this->catatLog($guru, null, StatusScan::Invalid, $ipAddress, [
                    'token' => $token,
                    'alasan' => 'token_tidak_ditemukan',
                ]);

                return $this->hasil(
                    StatusScan::Invalid,
                    'Token tidak valid.',
                    null,
                    null,
                    null,
                    null,
                    $this->jumlahBerhasilHariIni($guru, $sekarang),
                );
            }

            $jadwal = JadwalPelajaran::query()
                ->with(['mapel:id,nama', 'kelas:id,nama'])
                ->find($tokenRow->jadwal_id);

            $siswa = User::query()->find($tokenRow->siswa_id);

            if ($jadwal === null || $siswa === null || $jadwal->guru_id !== $guru->id) {
                $this->catatLog($guru, $siswa, StatusScan::Invalid, $ipAddress, [
                    'token' => $token,
                    'jadwal_id' => $tokenRow->jadwal_id,
                    'alasan' => 'bukan_jadwal_guru',
                ]);

                return $this->hasil(
                    StatusScan::Invalid,
                    'Token tidak valid atau bukan untuk jadwal Anda.',
                    null,
                    null,
                    null,
                    null,
                    $this->jumlahBerhasilHariIni($guru, $sekarang),
                );
            }

            $jadwalRingkas = [
                'id' => $jadwal->id,
                'mapel' => $jadwal->mapel->nama,
                'kelas' => $jadwal->kelas->nama,
            ];

            if (
                $tokenRow->tanggal->toDateString() !== $sekarang->toDateString()
                || ! $tokenRow->expires_at->greaterThan($sekarang)
            ) {
                $this->catatLog($guru, $siswa, StatusScan::Expired, $ipAddress, [
                    'token' => $token,
                    'jadwal_id' => $jadwal->id,
                ]);

                return $this->hasil(
                    StatusScan::Expired,
                    'Token sudah kedaluwarsa. Minta siswa membuat QR baru.',
                    $siswa,
                    $jadwalRingkas,
                    null,
                    null,
                    $this->jumlahBerhasilHariIni($guru, $sekarang),
                );
            }

            if ($tokenRow->is_used) {
                $this->catatLog($guru, $siswa, StatusScan::Used, $ipAddress, [
                    'token' => $token,
                    'jadwal_id' => $jadwal->id,
                ]);

                return $this->hasil(
                    StatusScan::Used,
                    'Token ini sudah pernah dipakai.',
                    $siswa,
                    $jadwalRingkas,
                    null,
                    null,
                    $this->jumlahBerhasilHariIni($guru, $sekarang),
                );
            }

            $absensiAda = Absensi::query()
                ->where('siswa_id', $siswa->id)
                ->where('jadwal_id', $jadwal->id)
                ->where('tanggal', $sekarang->toDateString())
                ->exists();

            if ($absensiAda) {
                $this->catatLog($guru, $siswa, StatusScan::Duplicate, $ipAddress, [
                    'token' => $token,
                    'jadwal_id' => $jadwal->id,
                ]);

                return $this->hasil(
                    StatusScan::Duplicate,
                    'Siswa sudah tercatat absen pada jadwal ini.',
                    $siswa,
                    $jadwalRingkas,
                    null,
                    null,
                    $this->jumlahBerhasilHariIni($guru, $sekarang),
                );
            }

            $statusAbsensi = $this->statusDariWaktu($jadwal, $sekarang);

            $absensi = Absensi::create([
                'siswa_id' => $siswa->id,
                'jadwal_id' => $jadwal->id,
                'tanggal' => $sekarang->toDateString(),
                'status' => $statusAbsensi,
                'keterangan' => null,
                'metode' => MetodeAbsensi::Qr,
                'waktu_scan' => $sekarang,
                'diubah_oleh' => null,
            ]);

            $tokenRow->update(['is_used' => true]);

            $this->catatLog($guru, $siswa, StatusScan::Success, $ipAddress, [
                'token' => $token,
                'jadwal_id' => $jadwal->id,
                'status_absensi' => $statusAbsensi->value,
            ]);

            return $this->hasil(
                StatusScan::Success,
                "Absensi {$siswa->name} tercatat sebagai {$statusAbsensi->value}.",
                $siswa,
                $jadwalRingkas,
                $statusAbsensi,
                $absensi->waktu_scan?->format('H:i:s'),
                $this->jumlahBerhasilHariIni($guru, $sekarang),
            );
        });
    }

    /**
     * Hadir bila scan paling lambat 15 menit setelah jam mulai; setelah
     * itu terlambat.
     */
    private function statusDariWaktu(JadwalPelajaran $jadwal, CarbonInterface $sekarang): StatusAbsensi
    {
        $batasHadir = $sekarang->copy()
            ->setTimeFromTimeString($jadwal->jam_mulai)
            ->addMinutes(self::TOLERANSI_MENIT);

        return $sekarang->lessThanOrEqualTo($batasHadir)
            ? StatusAbsensi::Hadir
            : StatusAbsensi::Terlambat;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function catatLog(
        User $guru,
        ?User $siswa,
        StatusScan $status,
        string $ipAddress,
        array $payload,
    ): void {
        ScanLog::create([
            'siswa_id' => $siswa?->id,
            'guru_id' => $guru->id,
            'status_scan' => $status,
            'ip_address' => $ipAddress,
            'raw_payload' => $payload,
        ]);
    }

    private function jumlahBerhasilHariIni(User $guru, CarbonInterface $sekarang): int
    {
        return ScanLog::query()
            ->where('guru_id', $guru->id)
            ->where('status_scan', StatusScan::Success)
            ->whereDate('created_at', $sekarang->toDateString())
            ->count();
    }

    /**
     * @param  array{id: int, mapel: string, kelas: string}|null  $jadwal
     * @return array{
     *     status: 'success'|'expired'|'used'|'duplicate'|'invalid',
     *     berhasil: bool,
     *     pesan: string,
     *     siswa: array{id: int, nama: string, nis: string|null}|null,
     *     jadwal: array{id: int, mapel: string, kelas: string}|null,
     *     status_absensi: 'hadir'|'terlambat'|null,
     *     waktu_scan: string|null,
     *     jumlah_hari_ini: int
     * }
     */
    private function hasil(
        StatusScan $status,
        string $pesan,
        ?User $siswa,
        ?array $jadwal,
        ?StatusAbsensi $statusAbsensi,
        ?string $waktuScan,
        int $jumlahHariIni,
    ): array {
        return [
            'status' => $status->value,
            'berhasil' => $status === StatusScan::Success,
            'pesan' => $pesan,
            'siswa' => $siswa === null ? null : [
                'id' => $siswa->id,
                'nama' => $siswa->name,
                'nis' => $siswa->nis,
            ],
            'jadwal' => $jadwal,
            'status_absensi' => match ($statusAbsensi) {
                StatusAbsensi::Hadir => 'hadir',
                StatusAbsensi::Terlambat => 'terlambat',
                default => null,
            },
            'waktu_scan' => $waktuScan,
            'jumlah_hari_ini' => $jumlahHariIni,
        ];
    }
}
