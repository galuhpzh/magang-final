<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\RekapFilterRequest;
use App\Models\MataPelajaran;
use App\Services\RekapService;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class RekapController extends Controller
{
    public function __construct(private readonly RekapService $rekap) {}

    /**
     * Rekap kehadiran siswa — ISSUE.md Phase 4a.
     *
     * Hanya memakai data milik user yang sedang login; tidak ada parameter
     * siswa pada route sehingga data siswa lain tidak mungkin diminta.
     */
    public function index(RekapFilterRequest $request): Response
    {
        $data = $request->validated();

        $dari = isset($data['dari'])
            ? Carbon::parse($data['dari'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $sampai = isset($data['sampai'])
            ? Carbon::parse($data['sampai'])->endOfDay()
            : now()->endOfDay();

        $mapelId = isset($data['mapel']) ? (int) $data['mapel'] : null;

        $rekap = $this->rekap->rekapSiswa($request->user(), $dari, $sampai, $mapelId);

        return Inertia::render('siswa/Rekap', [
            'filters' => [
                'dari' => $dari->toDateString(),
                'sampai' => $sampai->toDateString(),
                'mapel' => $mapelId,
            ],
            'mapel' => MataPelajaran::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'kode']),
            'ringkasan' => $rekap['ringkasan'],
            'per_mapel' => $rekap['per_mapel'],
            'riwayat' => $rekap['riwayat'],
        ]);
    }
}
