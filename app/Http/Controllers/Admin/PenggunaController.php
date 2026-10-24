<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
     * Tambah siswa/guru baru (validasi NIS/NIP duplikat lewat request) — Phase 2a.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = Role::from($data['role']);

        $user = User::create([
            'name' => $data['name'],
            'role' => $role,
            'nis' => $data['nis'] ?? null,
            'nip' => $data['nip'] ?? null,
            'password' => $data['password'],
            'is_wali_kelas' => $role === Role::Guru && (bool) ($data['is_wali_kelas'] ?? false),
            'is_active' => true,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => ($role === Role::Siswa ? 'Siswa' : 'Guru').' berhasil ditambahkan.',
        ]);

        return back();
    }

    /**
     * Edit nama, NIS/NIP, dan status wali kelas guru — Phase 2a.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->name = $data['name'];
        $user->nis = $data['nis'] ?? null;
        $user->nip = $data['nip'] ?? null;

        if ($user->role === Role::Guru) {
            $user->is_wali_kelas = (bool) ($data['is_wali_kelas'] ?? false);
        }

        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data pengguna berhasil diperbarui.']);

        return back();
    }

    /**
     * Nonaktifkan/aktifkan pengguna (riwayat absensi tetap tersimpan) — Phase 2a.
     * Akun sendiri tidak bisa dinonaktifkan agar admin tidak terkunci.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['aktivasi' => 'Anda tidak bisa menonaktifkan akun sendiri.']);
        }

        if ($user->is_active
            && $user->role === Role::Guru
            && $user->jadwalMengajar()->exists()
        ) {
            return back()->withErrors([
                'aktivasi' => 'Guru tersebut masih memiliki jadwal pelajaran dan belum bisa dinonaktifkan.',
            ]);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengguna berhasil '.($user->is_active ? 'diaktifkan' : 'dinonaktifkan').'.',
        ]);

        return back();
    }

    /**
     * Reset kata sandi pengguna (manual atau hasil generate di frontend) — Phase 2a.
     * password_changed_at ikut diperbarui agar pengingat ganti sandi tidak muncul.
     */
    public function resetPassword(ResetPasswordRequest $request, User $user): RedirectResponse
    {
        $user->password = $request->validated()['password'];
        $user->password_changed_at = Carbon::now();
        $user->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kata sandi pengguna berhasil direset.']);

        return back();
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
