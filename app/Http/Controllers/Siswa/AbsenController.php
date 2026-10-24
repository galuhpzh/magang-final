<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StoreTokenRequest;
use App\Models\JadwalPelajaran;
use App\Services\TokenQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbsenController extends Controller
{
    public function __construct(private readonly TokenQrService $tokenQr) {}

    /**
     * Halaman generate QR absensi siswa — ISSUE.md Phase 3a.
     */
    public function index(Request $request): Response
    {
        $siswa = $request->user();

        $jadwalAktif = $this->tokenQr->jadwalAktif($siswa);

        $terpilih = $jadwalAktif->firstWhere('id', $request->integer('jadwal'));

        return Inertia::render('siswa/Absen', [
            'jadwal' => $jadwalAktif
                ->map(fn (JadwalPelajaran $jadwal) => [
                    'id' => $jadwal->id,
                    'mapel' => [
                        'kode' => $jadwal->mapel->kode,
                        'nama' => $jadwal->mapel->nama,
                    ],
                    'guru' => $jadwal->guru->name,
                    'jam_mulai' => substr($jadwal->jam_mulai, 0, 5),
                    'jam_selesai' => substr($jadwal->jam_selesai, 0, 5),
                ])
                ->values(),
            'terpilih' => $terpilih?->id,
            'absensi' => $terpilih === null
                ? null
                : $this->tokenQr->statusUntuk($siswa, $terpilih),
            'masa_berlaku' => TokenQrService::MASA_BERLAKU_DETIK,
        ]);
    }

    /**
     * Buat/ganti token QR untuk jadwal yang dipilih.
     */
    public function storeToken(StoreTokenRequest $request): RedirectResponse
    {
        $jadwal = JadwalPelajaran::query()->findOrFail($request->integer('jadwal_id'));

        $this->tokenQr->buatToken($request->user(), $jadwal);

        return redirect()->route('siswa.absen', ['jadwal' => $jadwal->id]);
    }

    /**
     * Status token terkini untuk polling halaman siswa.
     */
    public function status(Request $request, JadwalPelajaran $jadwal): JsonResponse
    {
        if (! $this->tokenQr->jadwalMilikSiswa($request->user(), $jadwal)) {
            abort(403, 'Jadwal ini bukan untuk kelas Anda.');
        }

        return response()->json($this->tokenQr->statusUntuk($request->user(), $jadwal));
    }
}
