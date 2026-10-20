<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JadwalController extends Controller
{
    /**
     * Halaman Jadwal: grid mingguan per kelas (hari × jam) — ISSUE.md Phase 2d.
     * Kelas aktif dipilih lewat query string `kelas`.
     */
    public function index(Request $request): Response
    {
        $daftarKelas = Kelas::query()->orderBy('nama')->get(['id', 'nama']);

        $diminta = (int) $request->integer('kelas');
        $kelasTerpilih = $daftarKelas->first(fn (Kelas $kelas) => $kelas->id === $diminta)
            ?? $daftarKelas->first();

        $jadwal = $kelasTerpilih
            ? JadwalPelajaran::query()
                ->with(['mapel:id,kode,nama', 'guru:id,name'])
                ->where('kelas_id', $kelasTerpilih->id)
                ->orderBy('jam_mulai')
                ->get()
                ->map(fn (JadwalPelajaran $slot) => [
                    'id' => $slot->id,
                    'hari' => $slot->hari->value,
                    'jam_mulai' => $slot->jam_mulai,
                    'jam_selesai' => $slot->jam_selesai,
                    'mapel' => [
                        'id' => $slot->mapel->id,
                        'kode' => $slot->mapel->kode,
                        'nama' => $slot->mapel->nama,
                    ],
                    'guru' => [
                        'id' => $slot->guru->id,
                        'name' => $slot->guru->name,
                    ],
                ])
            : collect();

        return Inertia::render('admin/Jadwal', [
            'filters' => ['kelas' => $kelasTerpilih?->id],
            'kelas' => $daftarKelas->values(),
            'jadwal' => $jadwal->values(),
        ]);
    }
}
