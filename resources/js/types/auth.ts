/**
 * Role pengguna — selaras dengan enum App\Enums\Role (PRD.md §7).
 * Wali kelas bukan role terpisah: guru dengan is_wali_kelas = true.
 * Login: siswa memakai NIS, guru/admin memakai NIP (Phase 1a).
 */
export type Peran = 'siswa' | 'guru' | 'admin' | 'superadmin';

export type User = {
    id: number;
    name: string;
    email: string | null;
    avatar?: string;
    role?: Peran | null;
    /** null = belum pernah ganti kata sandi sejak akun dibuat */
    password_changed_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};
