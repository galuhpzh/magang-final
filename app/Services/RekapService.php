<?php

namespace App\Services;

use App\Enums\Role;
use App\Enums\StatusAbsensi;
use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\KelasSiswa;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Rekap kehadiran siswa, guru, dan wali kelas — ISSUE.md Phase 4a & 4b.
 *
 * Semua perhitungan memakai baris `absensi` yang sudah tercatat pada rentang
 * tanggal yang dipilih. Rekap guru selalu dibatasi pada jadwal yang diampu
 * atau kelas yang diwalikan agar data lintas kewenangan tidak bocor.
 */
class RekapService
{
    /**
     * Rekap milik satu siswa untuk rentang tanggal dan mapel tertentu.
     *
     * @return array{
     *     ringkasan: array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, total: int, persentase_kehadiran: float},
     *     per_mapel: list<array{mapel_id: int, mapel: string, kode: string, hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, total: int}>,
     *     riwayat: list<array{tanggal: string, tanggal_label: string, mapel: string, kode: string, kelas: string, jam_mulai: string, jam_selesai: string, status: string, keterangan: string|null, waktu_scan: string|null}>
     * }
     */
    public function rekapSiswa(
        User $siswa,
        CarbonInterface $dari,
        CarbonInterface $sampai,
        ?int $mapelId = null,
    ): array {
        $absensi = Absensi::query()
            ->with([
                'jadwal:id,kelas_id,mapel_id,jam_mulai,jam_selesai',
                'jadwal.mapel:id,nama,kode',
                'jadwal.kelas:id,nama',
            ])
            ->where('siswa_id', $siswa->id)
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->when($mapelId !== null, fn ($query) => $query->whereHas(
                'jadwal',
                fn ($jadwal) => $jadwal->where('mapel_id', $mapelId),
            ))
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_scan')
            ->get();

        return [
            'ringkasan' => $this->hitungRingkasan($absensi),
            'per_mapel' => $this->hitungPerMapel($absensi),
            'riwayat' => $absensi
                ->map(fn (Absensi $baris) => [
                    'tanggal' => $baris->tanggal->toDateString(),
                    'tanggal_label' => $baris->tanggal->isoFormat('dddd, D MMM YYYY'),
                    'mapel' => $baris->jadwal?->mapel?->nama ?? '—',
                    'kode' => $baris->jadwal?->mapel?->kode ?? '—',
                    'kelas' => $baris->jadwal?->kelas?->nama ?? '—',
                    'jam_mulai' => substr((string) $baris->jadwal?->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $baris->jadwal?->jam_selesai, 0, 5),
                    'status' => $baris->status->value,
                    'keterangan' => $baris->keterangan,
                    'waktu_scan' => $baris->waktu_scan?->format('H:i'),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Rekap lintas siswa untuk guru.
     *
     * `$tab = 'mapel'` membatasi ke jadwal yang diampu guru; `$tab = 'kelas'`
     * membatasi ke seluruh jadwal kelas yang diwalikan (lintas mapel).
     *
     * @return array{
     *     ringkasan: array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, total: int, persentase_kehadiran: float},
     *     opsi: array{kelas: list<array{id: int, nama: string}>, mapel: list<array{id: int, nama: string}>},
     *     kolom: list<array{kunci: string, tanggal: string, tanggal_label: string, mapel: string, kelas: string, jam_mulai: string, jam_selesai: string}>,
     *     baris: list<array{id: int, nama: string, nis: string|null, sel: array<string, array{status: string, keterangan: string|null, waktu_scan: string|null}>}>
     * }
     */
    public function rekapGuru(
        User $guru,
        string $tab,
        CarbonInterface $dari,
        CarbonInterface $sampai,
        ?int $kelasId = null,
        ?int $mapelId = null,
    ): array {
        $jadwalScope = JadwalPelajaran::query()
            ->with(['kelas:id,nama', 'mapel:id,nama'])
            ->when(
                $tab === 'kelas',
                fn ($query) => $query->whereHas(
                    'kelas',
                    fn ($kelas) => $kelas->where('wali_kelas_id', $guru->id),
                ),
                fn ($query) => $query->where('guru_id', $guru->id),
            )
            ->get();

        $opsiKelas = $jadwalScope
            ->map(fn (JadwalPelajaran $jadwal) => [
                'id' => $jadwal->kelas_id,
                'nama' => $jadwal->kelas->nama,
            ])
            ->unique('id')
            ->sortBy('nama')
            ->values();

        $opsiMapel = $jadwalScope
            ->map(fn (JadwalPelajaran $jadwal) => [
                'id' => $jadwal->mapel_id,
                'nama' => $jadwal->mapel->nama,
            ])
            ->unique('id')
            ->sortBy('nama')
            ->values();

        if ($kelasId !== null && ! $opsiKelas->contains('id', $kelasId)) {
            $kelasId = null;
        }

        if ($mapelId !== null && ! $opsiMapel->contains('id', $mapelId)) {
            $mapelId = null;
        }

        $daftarKelas = $kelasId !== null
            ? $opsiKelas->where('id', $kelasId)
            : $opsiKelas;

        $absensi = Absensi::query()
            ->with([
                'jadwal:id,kelas_id,mapel_id,jam_mulai,jam_selesai',
                'jadwal.mapel:id,nama',
                'jadwal.kelas:id,nama',
            ])
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->whereHas('jadwal', function ($query) use ($guru, $tab, $kelasId, $mapelId): void {
                if ($tab === 'kelas') {
                    $query->whereHas(
                        'kelas',
                        fn ($kelas) => $kelas->where('wali_kelas_id', $guru->id),
                    );
                } else {
                    $query->where('guru_id', $guru->id);
                }

                if ($kelasId !== null) {
                    $query->where('kelas_id', $kelasId);
                }

                if ($mapelId !== null) {
                    $query->where('mapel_id', $mapelId);
                }
            })
            ->orderBy('tanggal')
            ->orderBy('jadwal_id')
            ->get();

        $kunciBaris = fn (Absensi $baris): string => $baris->tanggal->toDateString().'#'.$baris->jadwal_id;

        $kolom = $absensi
            ->sortBy(fn (Absensi $baris): string => sprintf(
                '%s#%s',
                $baris->tanggal->toDateString(),
                $baris->jadwal?->jam_mulai ?? '',
            ))
            ->unique($kunciBaris)
            ->map(fn (Absensi $baris) => [
                'kunci' => $kunciBaris($baris),
                'tanggal' => $baris->tanggal->toDateString(),
                'tanggal_label' => $baris->tanggal->isoFormat('D MMM'),
                'mapel' => $baris->jadwal?->mapel?->nama ?? '—',
                'kelas' => $baris->jadwal?->kelas?->nama ?? '—',
                'jam_mulai' => substr((string) $baris->jadwal?->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $baris->jadwal?->jam_selesai, 0, 5),
            ])
            ->values();

        $sel = $absensi->mapWithKeys(fn (Absensi $baris) => [
            $baris->siswa_id.'|'.$kunciBaris($baris) => [
                'status' => $baris->status->value,
                'keterangan' => $baris->keterangan,
                'waktu_scan' => $baris->waktu_scan?->format('H:i'),
            ],
        ]);

        $anggota = KelasSiswa::query()
            ->with('siswa:id,name,nis,role')
            ->whereIn('kelas_id', $daftarKelas->pluck('id'))
            ->whereHas('siswa', fn ($query) => $query->where('role', Role::Siswa))
            ->get()
            ->unique('siswa_id')
            ->sortBy(fn (KelasSiswa $baris) => $baris->siswa?->name ?? '')
            ->values();

        $baris = $anggota
            ->map(function (KelasSiswa $anggotaKelas) use ($kolom, $sel): array {
                $siswa = $anggotaKelas->siswa;

                return [
                    'id' => $siswa->id,
                    'nama' => $siswa->name,
                    'nis' => $siswa->nis,
                    'sel' => $kolom
                        ->mapWithKeys(fn (array $kolomItem) => [
                            $kolomItem['kunci'] => $sel->get($siswa->id.'|'.$kolomItem['kunci']),
                        ])
                        ->filter()
                        ->all(),
                ];
            })
            ->values();

        return [
            'ringkasan' => $this->hitungRingkasan($absensi),
            'opsi' => [
                'kelas' => $opsiKelas->all(),
                'mapel' => $opsiMapel->all(),
            ],
            'kolom' => $kolom->all(),
            'baris' => $baris->all(),
        ];
    }

    /**
     * @param  Collection<int, Absensi>  $absensi
     * @return array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, total: int, persentase_kehadiran: float}
     */
    private function hitungRingkasan(Collection $absensi): array
    {
        $ringkasan = [];

        foreach (StatusAbsensi::cases() as $status) {
            $ringkasan[$status->value] = $absensi
                ->where('status', $status)
                ->count();
        }

        $total = $absensi->count();

        $ringkasan['total'] = $total;
        $ringkasan['persentase_kehadiran'] = $total > 0
            ? round((($ringkasan[StatusAbsensi::Hadir->value] + $ringkasan[StatusAbsensi::Terlambat->value]) / $total) * 100, 1)
            : 0.0;

        return $ringkasan;
    }

    /**
     * @param  Collection<int, Absensi>  $absensi
     * @return list<array{mapel_id: int, mapel: string, kode: string, hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, total: int}>
     */
    private function hitungPerMapel(Collection $absensi): array
    {
        return $absensi
            ->filter(fn (Absensi $baris) => $baris->jadwal?->mapel !== null)
            ->groupBy(fn (Absensi $baris) => $baris->jadwal->mapel_id)
            ->map(function (Collection $grup, int $mapelId): array {
                $ringkasan = $this->hitungRingkasan($grup);

                return [
                    'mapel_id' => $mapelId,
                    'mapel' => $grup->first()->jadwal->mapel->nama,
                    'kode' => $grup->first()->jadwal->mapel->kode,
                    'hadir' => $ringkasan['hadir'],
                    'terlambat' => $ringkasan['terlambat'],
                    'izin' => $ringkasan['izin'],
                    'sakit' => $ringkasan['sakit'],
                    'alpa' => $ringkasan['alpa'],
                    'total' => $ringkasan['total'],
                ];
            })
            ->sortBy('mapel')
            ->values()
            ->all();
    }
}
