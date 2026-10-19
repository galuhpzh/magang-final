<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun demo untuk mendemokan seluruh alur login NIS/NIP (Phase 1a).
 *
 * Kredensial (password semua akun: `password`) didokumentasikan di
 * README.md bagian "Akun Demo" — bukan di kode produksi.
 */
class PenggunaSeeder extends Seeder
{
    /**
     * Password demo semua akun — lihat README.md "Akun Demo".
     */
    private const PASSWORD = 'password';

    /**
     * Guru: nip, nama, apakah wali kelas.
     *
     * @var array<int, array{string, string, bool}>
     */
    private const GURU = [
        ['100000011', 'Budi Santoso', true],
        ['100000012', 'Siti Aminah', true],
        ['100000013', 'Andi Pratama', false],
        ['100000014', 'Dewi Lestari', true],
    ];

    /**
     * Siswa: nis, nama.
     *
     * @var array<int, array{string, string}>
     */
    private const SISWA = [
        ['20250001', 'Ahmad Fauzi'],
        ['20250002', 'Bella Anindya'],
        ['20250003', 'Citra Dewi'],
        ['20250004', 'Dwi Saputra'],
        ['20250005', 'Eka Prasetyo'],
        ['20250006', 'Fitri Handayani'],
        ['20250007', 'Galih Ramadhan'],
        ['20250008', 'Indah Sari'],
        ['20250009', 'Joko Susilo'],
        ['20250010', 'Kartika Sari'],
        ['20250011', 'Lutfi Hakim'],
        ['20250012', 'Maya Putri'],
    ];

    /**
     * Buat akun demo. Aman dijalankan berulang (firstOrCreate).
     */
    public function run(): void
    {
        User::firstOrCreate(['nip' => '100000001'], [
            'name' => 'Super Admin',
            'role' => Role::Superadmin,
            'password' => Hash::make(self::PASSWORD),
        ]);

        User::firstOrCreate(['nip' => '100000002'], [
            'name' => 'Admin Sekolah',
            'role' => Role::Admin,
            'password' => Hash::make(self::PASSWORD),
        ]);

        foreach (self::GURU as [$nip, $nama, $waliKelas]) {
            User::firstOrCreate(['nip' => $nip], [
                'name' => $nama,
                'role' => Role::Guru,
                'is_wali_kelas' => $waliKelas,
                'password' => Hash::make(self::PASSWORD),
            ]);
        }

        foreach (self::SISWA as [$nis, $nama]) {
            User::firstOrCreate(['nis' => $nis], [
                'name' => $nama,
                'role' => Role::Siswa,
                'password' => Hash::make(self::PASSWORD),
            ]);
        }
    }
}
