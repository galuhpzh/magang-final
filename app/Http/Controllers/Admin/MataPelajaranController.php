<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMataPelajaranRequest;
use App\Http\Requests\Admin\SyncPengampuRequest;
use App\Http\Requests\Admin\UpdateMataPelajaranRequest;
use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MataPelajaranController extends Controller
{
    /**
     * Halaman Mata Pelajaran (CRUD + pengampu) — ISSUE.md Phase 2c.
     */
    public function index(Request $request): Response
    {
        $q = trim($request->string('q')->toString());

        $daftar = MataPelajaran::query()
            ->with('pengampu:id,name,nip,is_active')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('nama', 'like', "%{$q}%")
                    ->orWhere('kode', 'like', "%{$q}%")
            ))
            ->orderBy('kode')
            ->get()
            ->map(fn (MataPelajaran $mapel) => [
                'id' => $mapel->id,
                'kode' => $mapel->kode,
                'nama' => $mapel->nama,
                'pengampu' => $mapel->pengampu
                    ->sortBy('name')
                    ->map(fn (User $guru) => [
                        'id' => $guru->id,
                        'name' => $guru->name,
                        'is_active' => $guru->is_active,
                    ])
                    ->values(),
            ]);

        return Inertia::render('admin/MataPelajaran', [
            'filters' => ['q' => $q],
            'mapel' => $daftar,
            'pilihan' => [
                'guru' => User::query()
                    ->where('role', Role::Guru->value)
                    ->orderBy('name')
                    ->get(['id', 'name', 'nip', 'is_active'])
                    ->values(),
            ],
        ]);
    }

    /**
     * Tambah mata pelajaran — Phase 2c.
     */
    public function store(StoreMataPelajaranRequest $request): RedirectResponse
    {
        MataPelajaran::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mata pelajaran berhasil ditambahkan.']);

        return redirect()->route('admin.mata-pelajaran');
    }

    /**
     * Edit mata pelajaran — Phase 2c.
     */
    public function update(UpdateMataPelajaranRequest $request, MataPelajaran $mapel): RedirectResponse
    {
        $mapel->fill($request->validated());
        $mapel->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mata pelajaran berhasil diperbarui.']);

        return redirect()->route('admin.mata-pelajaran');
    }

    /**
     * Hapus mata pelajaran — ditolak selama masih dipakai jadwal (Phase 2c).
     * Penugasan pengampu ikut dihapus dalam satu transaksi.
     */
    public function destroy(MataPelajaran $mapel): RedirectResponse
    {
        if ($mapel->jadwal()->exists()) {
            return back()->withErrors([
                'hapus' => 'Mata pelajaran masih dipakai jadwal pelajaran. Hapus atau ubah jadwalnya terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($mapel): void {
            $mapel->penugasan()->delete();
            $mapel->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mata pelajaran berhasil dihapus.']);

        return redirect()->route('admin.mata-pelajaran');
    }

    /**
     * Sync guru pengampu (multi-select) — Phase 2c. Pencabutan ditolak jika guru
     * masih memiliki jadwal pada mata pelajaran ini (keputusan owner).
     */
    public function syncPengampu(SyncPengampuRequest $request, MataPelajaran $mapel): RedirectResponse
    {
        $baru = array_values(array_unique(array_map('intval', $request->validated()['guru_ids'] ?? [])));
        $lama = $mapel->pengampu()->pluck('users.id')->all();
        $terlepas = array_values(array_diff($lama, $baru));

        if ($terlepas !== []) {
            $berjadwal = JadwalPelajaran::query()
                ->with('guru:id,name')
                ->where('mapel_id', $mapel->id)
                ->whereIn('guru_id', $terlepas)
                ->get();

            if ($berjadwal->isNotEmpty()) {
                $daftarNama = $berjadwal->pluck('guru.name')->implode(', ');

                throw ValidationException::withMessages([
                    'guru_ids' => "Guru berikut masih memiliki jadwal {$mapel->nama} dan tidak bisa dicabut sebagai pengampu: {$daftarNama}. Hapus atau ubah jadwalnya dulu.",
                ]);
            }
        }

        DB::transaction(function () use ($mapel, $baru): void {
            $mapel->pengampu()->sync($baru);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengampu mata pelajaran diperbarui.']);

        return redirect()->route('admin.mata-pelajaran');
    }
}
