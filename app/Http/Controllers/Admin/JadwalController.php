<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJadwalRequest;
use App\Http\Requests\Admin\UpdateJadwalRequest;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
            'pilihan' => [
                'mapel' => MataPelajaran::query()
                    ->orderBy('kode')
                    ->get(['id', 'kode', 'nama'])
                    ->values(),
                'guru' => User::query()
                    ->where('role', Role::Guru->value)
                    ->with('mataPelajaranDiampu:id,kode,nama')
                    ->orderBy('name')
                    ->get(['id', 'name', 'nip', 'is_active'])
                    ->map(fn (User $guru) => [
                        'id' => $guru->id,
                        'name' => $guru->name,
                        'is_active' => $guru->is_active,
                        'mapel_ids' => $guru->mataPelajaranDiampu->pluck('id')->all(),
                    ])
                    ->values(),
            ],
        ]);
    }

    /**
     * Tambah slot jadwal — Phase 2d.
     */
    public function store(StoreJadwalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        JadwalPelajaran::create($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Slot jadwal berhasil ditambahkan.']);

        return redirect()->route('admin.jadwal', ['kelas' => $data['kelas_id']]);
    }

    /**
     * Edit slot jadwal — Phase 2d.
     */
    public function update(UpdateJadwalRequest $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $data = $request->validated();

        $jadwal->fill($data);
        $jadwal->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Slot jadwal berhasil diperbarui.']);

        return redirect()->route('admin.jadwal', ['kelas' => $data['kelas_id']]);
    }

    /**
     * Hapus slot jadwal — Phase 2d.
     */
    public function destroy(JadwalPelajaran $jadwal): RedirectResponse
    {
        $kelasId = $jadwal->kelas_id;
        $jadwal->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Slot jadwal berhasil dihapus.']);

        return redirect()->route('admin.jadwal', ['kelas' => $kelasId]);
    }
}
