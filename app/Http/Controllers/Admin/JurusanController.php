<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreJurusanRequest;
use App\Http\Requests\Admin\UpdateJurusanRequest;
use App\Models\Jurusan;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class JurusanController extends Controller
{
    /**
     * Tambah jurusan (sub-tab Kelas) — ISSUE.md Phase 2b.
     */
    public function store(StoreJurusanRequest $request): RedirectResponse
    {
        Jurusan::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jurusan berhasil ditambahkan.']);

        return redirect()->route('admin.kelas', ['tab' => 'jurusan']);
    }

    /**
     * Edit jurusan — Phase 2b.
     */
    public function update(UpdateJurusanRequest $request, Jurusan $jurusan): RedirectResponse
    {
        $jurusan->fill($request->validated());
        $jurusan->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jurusan berhasil diperbarui.']);

        return redirect()->route('admin.kelas', ['tab' => 'jurusan']);
    }

    /**
     * Hapus jurusan — ditolak selama masih punya kelas (Phase 2b).
     */
    public function destroy(Jurusan $jurusan): RedirectResponse
    {
        if ($jurusan->kelas()->exists()) {
            return back()->withErrors([
                'hapus' => 'Jurusan masih memiliki kelas. Pindahkan atau hapus kelasnya terlebih dahulu.',
            ]);
        }

        $jurusan->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jurusan berhasil dihapus.']);

        return redirect()->route('admin.kelas', ['tab' => 'jurusan']);
    }
}
