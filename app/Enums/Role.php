<?php

namespace App\Enums;

/**
 * Role pengguna — nilai selaras dengan kolom enum `users.role` (PRD.md §7).
 * Wali kelas bukan role terpisah: guru dengan is_wali_kelas = true.
 */
enum Role: string
{
    case Superadmin = 'superadmin';
    case Admin = 'admin';
    case Guru = 'guru';
    case Siswa = 'siswa';
}
