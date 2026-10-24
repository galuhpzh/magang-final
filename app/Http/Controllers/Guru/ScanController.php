<?php

namespace App\Http\Controllers\Guru;

use App\Enums\StatusScan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\ScanQrRequest;
use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\ScanLog;
use App\Services\AbsensiService;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScanController extends Controller
{
    public function __construct(private readonly AbsensiService $absensi) {}

    /**
     * Halaman scan QR absensi guru — ISSUE.md Phase 3b.
     */
    public function index(Request $request): Response
    {
        $guru = $request->user();
        $sekarang = now();

        $jadwal = JadwalPelajaran::query()
            ->with(['mapel:id,nama', 'kelas:id,nama'])
            ->where('guru_id', $guru->id)
            ->where('hari', $this->hariDari($sekarang))
            ->orderBy('jam_mulai')
            ->get();

        $jumlahPerJadwal = Absensi::query()
            ->selectRaw('jadwal_id, count(*) as jumlah')
            ->whereIn('jadwal_id', $jadwal->pluck('id'))
            ->where('tanggal', $sekarang->toDateString())
            ->groupBy('jadwal_id')
            ->pluck('jumlah', 'jadwal_id');

        return Inertia::render('guru/Scan', [
            'jadwal' => $jadwal
                ->map(fn (JadwalPelajaran $item) => [
                    'id' => $item->id,
                    'mapel' => $item->mapel->nama,
                    'kelas' => $item->kelas->nama,
                    'jam_mulai' => substr($item->jam_mulai, 0, 5),
                    'jam_selesai' => substr($item->jam_selesai, 0, 5),
                    'jumlah_discan' => (int) ($jumlahPerJadwal[$item->id] ?? 0),
                ])
                ->values(),
            'total_hari_ini' => ScanLog::query()
                ->where('guru_id', $guru->id)
                ->where('status_scan', StatusScan::Success)
                ->whereDate('created_at', $sekarang->toDateString())
                ->count(),
            'toleransi_menit' => AbsensiService::TOLERANSI_MENIT,
        ]);
    }

    /**
     * Proses token hasil scan kamera atau input manual.
     */
    public function store(ScanQrRequest $request): JsonResponse
    {
        $hasil = $this->absensi->prosesScan(
            $request->user(),
            $request->string('token')->toString(),
            $request->ip() ?? '0.0.0.0',
        );

        return response()->json($hasil);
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
