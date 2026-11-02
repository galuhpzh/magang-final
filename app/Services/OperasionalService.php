<?php

namespace App\Services;

use App\Enums\Hari;
use App\Models\DispensasiJadwal;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\PengaturanJamHarian;
use App\Models\PengaturanSekolah;
use Illuminate\Support\Carbon;

/**
 * Status operasional kelas per tanggal — ISSUE.md Phase 2e.
 *
 * Menjawab pertanyaan "apakah kelas X masuk pada tanggal Y dan jam
 * pulangnya berapa" dengan memperhitungkan hari libur, dispensasi, jam
 * khusus kelas, jam default per hari, dan jam default global sekolah.
 */
class OperasionalService
{
    /**
     * @return array{
     *     masuk: bool,
     *     jam_masuk: string|null,
     *     jam_pulang: string|null,
     *     keterangan_libur: string|null,
     *     dispensasi: array{id: int, jam_pulang_pengganti: string, keterangan: string}|null
     * }
     */
    public function statusHariIni(Kelas $kelas, ?string $tanggal = null): array
    {
        $tanggal ??= now()->toDateString();

        $libur = Holiday::query()->where('tanggal', $tanggal)->first();

        if ($libur !== null) {
            $hasil = [
                'masuk' => false,
                'jam_masuk' => null,
                'jam_pulang' => null,
                'keterangan_libur' => $libur->keterangan,
                'dispensasi' => null,
            ];

            return $hasil;
        }

        $pengaturan = PengaturanSekolah::utama();
        $hari = Hari::dariCarbon(Carbon::parse($tanggal));
        $jamHarian = PengaturanJamHarian::query()
            ->where('hari', $hari->value)
            ->first();

        $jamMasuk = $kelas->jam_masuk_default
            ?? $jamHarian->jam_masuk
            ?? $pengaturan->jam_masuk_default;
        $jamPulang = $kelas->jam_pulang_default
            ?? $jamHarian->jam_pulang
            ?? $pengaturan->jam_pulang_default;

        $dispensasi = $this->cariDispensasi($kelas, $tanggal);

        $infoDispensasi = null;

        if ($dispensasi !== null) {
            $jamPulang = $dispensasi->jam_pulang_pengganti;
            $infoDispensasi = [
                'id' => $dispensasi->id,
                'jam_pulang_pengganti' => substr($dispensasi->jam_pulang_pengganti, 0, 5),
                'keterangan' => $dispensasi->keterangan,
            ];
        }

        $hasil = [
            'masuk' => true,
            'jam_masuk' => substr($jamMasuk, 0, 5),
            'jam_pulang' => substr($jamPulang, 0, 5),
            'keterangan_libur' => null,
            'dispensasi' => $infoDispensasi,
        ];

        return $hasil;
    }

    /**
     * Dispensasi berlaku untuk kelas ini (spesifik atau semua kelas).
     * Dispensasi khusus kelas menang atas dispensasi semua kelas.
     */
    private function cariDispensasi(Kelas $kelas, string $tanggal): ?DispensasiJadwal
    {
        $daftar = DispensasiJadwal::query()
            ->where('tanggal', $tanggal)
            ->where(fn ($query) => $query
                ->whereNull('kelas_id')
                ->orWhere('kelas_id', $kelas->id))
            ->get();

        return $daftar->firstWhere('kelas_id', $kelas->id) ?? $daftar->first();
    }
}
