<?php

namespace App\Services;

use App\Models\JadwalPelajaran;
use Illuminate\Support\Collection;

/**
 * Validasi bentrok jadwal pelajaran (kelas & guru) — ISSUE.md Phase 2d.
 *
 * Dua slot dianggap bentrok bila hari yang sama dan jamnya beririsan:
 * `jam_mulai` slot baru < `jam_selesai` slot lama DAN
 * `jam_selesai` slot baru > `jam_mulai` slot lama (slot yang abut tidak bentrok).
 */
class JadwalService
{
    /**
     * Cari jadwal yang beririsan dengan slot yang akan disimpan, baik pada
     * kelas yang sama maupun guru yang sama.
     *
     * @param  array{kelas_id: int, guru_id: int, hari: string, jam_mulai: string, jam_selesai: string}  $slot
     * @return list<array{jenis: 'kelas'|'guru', jadwal: JadwalPelajaran}>
     */
    public function cariBentrok(array $slot, ?int $kecualiJadwalId = null): array
    {
        $hasil = [];

        foreach ($this->cariIrisan('kelas_id', (int) $slot['kelas_id'], $slot, $kecualiJadwalId) as $jadwal) {
            $hasil[] = ['jenis' => 'kelas', 'jadwal' => $jadwal];
        }

        foreach ($this->cariIrisan('guru_id', (int) $slot['guru_id'], $slot, $kecualiJadwalId) as $jadwal) {
            $hasil[] = ['jenis' => 'guru', 'jadwal' => $jadwal];
        }

        return $hasil;
    }

    /**
     * Susun pesan error yang jelas dari daftar konflik.
     *
     * @param  list<array{jenis: 'kelas'|'guru', jadwal: JadwalPelajaran}>  $bentrok
     */
    public function susunPesanBentrok(array $bentrok): string
    {
        $pesan = [];

        foreach ($bentrok as $item) {
            $jadwal = $item['jadwal'];
            $waktu = sprintf(
                '%s %s–%s',
                ucfirst($jadwal->hari->value),
                substr($jadwal->jam_mulai, 0, 5),
                substr($jadwal->jam_selesai, 0, 5),
            );

            if ($item['jenis'] === 'kelas') {
                $pesan[] = "Bentrok dengan jadwal kelas: {$jadwal->mapel->nama} ({$waktu}).";

                continue;
            }

            $pesan[] = "Bentrok dengan jadwal guru {$jadwal->guru->name}: {$jadwal->mapel->nama} ({$waktu}).";
        }

        return implode(' ', $pesan);
    }

    /**
     * Ambil jadwal pada kolom tertentu (kelas/guru) yang jamnya beririsan
     * dengan slot, pada hari yang sama.
     *
     * @param  array{kelas_id: int, guru_id: int, hari: string, jam_mulai: string, jam_selesai: string}  $slot
     * @return Collection<int, JadwalPelajaran>
     */
    private function cariIrisan(string $kolom, int $nilai, array $slot, ?int $kecualiJadwalId): Collection
    {
        return JadwalPelajaran::query()
            ->with(['mapel:id,nama', 'guru:id,name'])
            ->where($kolom, $nilai)
            ->where('hari', $slot['hari'])
            ->where('jam_mulai', '<', $slot['jam_selesai'])
            ->where('jam_selesai', '>', $slot['jam_mulai'])
            ->when($kecualiJadwalId !== null, fn ($query) => $query->where('id', '!=', $kecualiJadwalId))
            ->get();
    }
}
