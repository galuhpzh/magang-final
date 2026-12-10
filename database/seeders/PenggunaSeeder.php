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
        ['20260001', 'Adinda Pramita Putri'],
        ['20260002', 'Ahmad Daniel Thoriq Elhaq Tamam'],
        ['20260003', "Akmal Nafi'ul Ulum"],
        ['20260004', 'Asmawati'],
        ['20260005', 'Bilqis Dwi Ananta'],
        ['20260006', 'Cinta Nofiana Nur Habibah'],
        ['20260007', 'Daffa Mei Zulfikar'],
        ['20260008', 'Fian Syahreza Maulana'],
        ['20260009', 'Inatus Syafa Ah'],
        ['20260010', 'Kevin Juli Susanto'],
        ['20260011', 'Muhammad Dwi Evanda'],
        ['20260012', 'Muhammad Mahfudin'],
        ['20260020', 'Ahmad Fauzi'],
        ['20260021', 'Bella Anindya'],
        ['20260022', 'Citra Dewi'],
        ['20260023', 'Dwi Saputra'],
        ['20260024', 'Eka Prasetyo'],
        ['20260025', 'Fitri Handayani'],
        ['20260026', 'Galih Ramadhan'],
        ['20260027', 'Indah Sari'],
        ['20260028', 'Joko Susilo'],
        ['20260029', 'Kartika Sari'],
        ['20260030', 'Lutfi Hakim'],
        ['20260031', 'Maya Putri'],
        ['20260013', 'Muhammad Muhajirin'],
        ['20260014', 'Muhammad Suyuthi Ihsan'],
        ['20260015', 'Najwa Nur Aulia'],
        ['20260016', 'Ovy Lutvia Ferdina Putri'],
        ['20260017', 'Riana Dwi Septiana'],
        ['20260018', "Siti Qori'ah"],
        ['20260019', 'Ananda Marchelina Putri Agnessa'],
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
