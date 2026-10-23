<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateJamKelasRequest;
use App\Http\Requests\Admin\UpdatePengaturanRequest;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OperasionalController extends Controller
{
    /**
     * Halaman Operasional: jam default sekolah & per kelas, hari libur,
     * dispensasi — ISSUE.md Phase 2e.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Operasional', [
            'pengaturan' => PengaturanSekolah::utama()->only(['jam_masuk_default', 'jam_pulang_default']),
            'kelas' => Kelas::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'jam_masuk_default', 'jam_pulang_default']),
        ]);
    }

    /**
     * Simpan jam masuk/pulang default global sekolah — Phase 2e.
     */
    public function updatePengaturan(UpdatePengaturanRequest $request): RedirectResponse
    {
        PengaturanSekolah::utama()->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jam default global sekolah disimpan.']);

        return back();
    }

    /**
     * Simpan override jam masuk/pulang per kelas (null = ikut global) — Phase 2e.
     */
    public function updateJamKelas(UpdateJamKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $kelas->fill($request->validated());
        $kelas->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $kelas->jam_masuk_default === null
                ? "Jam {$kelas->nama} mengikuti jam default global."
                : "Jam default kelas {$kelas->nama} disimpan.",
        ]);

        return back();
    }
}
