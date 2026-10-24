<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Absensi;
use App\Models\User;

class AbsensiPolicy
{
    /**
     * Guru boleh mengubah absensi pada jadwal yang diampunya, atau pada
     * kelas yang ia walikan (lintas mata pelajaran) — ISSUE.md Phase 3c.
     */
    public function update(User $user, Absensi $absensi): bool
    {
        if ($user->role !== Role::Guru) {
            return false;
        }

        $jadwal = $absensi->jadwal;

        if ($jadwal === null) {
            return false;
        }

        if ($jadwal->guru_id === $user->id) {
            return true;
        }

        return $jadwal->kelas()->where('wali_kelas_id', $user->id)->exists();
    }
}
