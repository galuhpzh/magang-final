<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PenggunaController extends Controller
{
    /**
     * Daftar pengguna (tab siswa/guru) dengan pencarian & filter status — ISSUE.md Phase 2a.
     */
    public function index(Request $request): Response
    {
        $tabParam = $request->string('tab', 'siswa')->toString();
        $tab = in_array($tabParam, ['siswa', 'guru'], true) ? $tabParam : 'siswa';

        $q = trim($request->string('q')->toString());

        $statusParam = $request->string('status', 'semua')->toString();
        $status = in_array($statusParam, ['semua', 'aktif', 'nonaktif'], true) ? $statusParam : 'semua';

        $role = $tab === 'guru' ? Role::Guru : Role::Siswa;

        $query = User::query()
            ->where('role', $role)
            ->when($q !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('nis', 'like', "%{$q}%")
                    ->orWhere('nip', 'like', "%{$q}%")
            ))
            ->when($status !== 'semua', fn ($query) => $query->where('is_active', $status === 'aktif'))
            ->orderBy('name');

        if ($role === Role::Siswa) {
            $query->with('riwayatKelas.kelas');
        } else {
            $query->with('mataPelajaranDiampu');
        }

        return Inertia::render('admin/Pengguna', [
            'tab' => $tab,
            'filters' => ['q' => $q, 'status' => $status],
            'pengguna' => $query->paginate(10)->withQueryString()->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'nis' => $user->nis,
                'nip' => $user->nip,
                'is_active' => $user->is_active,
                'is_wali_kelas' => $user->is_wali_kelas,
                'kelas' => $role === Role::Siswa ? $this->kelasTerkini($user) : null,
                'mapel_diampu' => $role === Role::Guru
                    ? $user->mataPelajaranDiampu->pluck('nama')->values()
                    : collect(),
            ]),
        ]);
    }

    /**
     * Nama kelas terkini milik siswa (keanggotaan dengan tahun ajaran terbaru).
     */
    private function kelasTerkini(User $user): ?string
    {
        $keanggotaan = $user->riwayatKelas->sortByDesc('tahun_ajaran')->first();

        return $keanggotaan?->kelas?->nama;
    }
}
