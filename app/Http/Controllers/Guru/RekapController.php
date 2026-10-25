<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\RekapFilterRequest;
use App\Models\User;
use App\Services\RekapService;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class RekapController extends Controller
{
    public function __construct(private readonly RekapService $rekap) {}

    /**
     * Rekap kehadiran untuk guru dan wali kelas — ISSUE.md Phase 4b.
     *
     * Tab "mapel" hanya memuat jadwal yang diampu guru. Tab "kelas" hanya
     * tersedia untuk wali kelas dan memuat seluruh jadwal kelas yang
     * diwalikan, termasuk mata pelajaran guru lain.
     */
    public function index(RekapFilterRequest $request): Response
    {
        /** @var User $guru */
        $guru = $request->user();
        $data = $request->validated();

        $punyaJadwal = $guru->jadwalMengajar()->exists();
        $isWaliKelas = $guru->kelasDiwali()->exists();

        $tab = $data['tab'] ?? ($punyaJadwal ? 'mapel' : 'kelas');

        if ($tab === 'kelas' && ! $isWaliKelas) {
            $tab = 'mapel';
        }

        $dari = isset($data['dari'])
            ? Carbon::parse($data['dari'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $sampai = isset($data['sampai'])
            ? Carbon::parse($data['sampai'])->endOfDay()
            : now()->endOfDay();

        $rekap = $this->rekap->rekapGuru(
            $guru,
            $tab,
            $dari,
            $sampai,
            isset($data['kelas']) ? (int) $data['kelas'] : null,
            isset($data['mapel']) ? (int) $data['mapel'] : null,
        );

        return Inertia::render('guru/Rekap', [
            'tab' => $tab,
            'is_wali_kelas' => $isWaliKelas,
            'filters' => [
                'dari' => $dari->toDateString(),
                'sampai' => $sampai->toDateString(),
                'kelas' => isset($data['kelas']) ? (int) $data['kelas'] : null,
                'mapel' => isset($data['mapel']) ? (int) $data['mapel'] : null,
            ],
            'ringkasan' => $rekap['ringkasan'],
            'opsi' => $rekap['opsi'],
            'kolom' => $rekap['kolom'],
            'baris' => $rekap['baris'],
        ]);
    }
}
