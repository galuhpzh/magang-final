/**
 * Role pengguna — selaras dengan enum App\Enums\Role (PRD.md §7).
 * Wali kelas bukan role terpisah: guru dengan is_wali_kelas = true.
 * Login: siswa memakai NIS, guru/admin memakai NIP (Phase 1a).
 */
export type Peran = 'siswa' | 'guru' | 'admin' | 'superadmin';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role?: Peran | null;
    two_factor_enabled?: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
