<?php

namespace Database\Seeders;

use App\Models\GuruMapel;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data master demo: jurusan, kelas, mata pelajaran, penugasan guru,
 * dan keanggotaan siswa (PRD.md §7). Aman dijalankan berulang.
 */
class DataMasterSeeder extends Seeder
{
    /**
     * Jurusan: kode, nama.
     *
     * @var array<int, array{string, string}>
     */
    private const JURUSAN = [
        ['TKJ', 'Teknik Komputer dan Jaringan'],
        ['DKV', 'Desain Komunikasi Visual'],
        ['RPL', 'Rekayasa Perangkat Lunak'],
    ];

    /**
     * Mata pelajaran: kode, nama.
     *
     * @var array<int, array{string, string}>
     */
    private const MAPEL = [
        ['MTK', 'Matematika'],
        ['BIN', 'Bahasa Indonesia'],
        ['BIG', 'Bahasa Inggris'],
        ['INF', 'Informatika'],
        ['PWP', 'Pemrograman Web dan Perangkat Bergerak'],
        ['BAS', 'Basis Data'],
        ['SJK', 'Sistem Jaringan Komputer'],
        ['PJK', 'Pendidikan Jasmani dan Kesehatan'],
        ['AGM', 'Pendidikan Agama dan Budi Pekerti'],
    ];

    /**
     * Kelas: nama, tingkat, kode jurusan, nip wali kelas.
     *
     * @var array<int, array{string, int, string, string}>
     */
    private const KELAS = [
        ['X TKJ 1', 10, 'TKJ', '100000011'],
        ['XI TKJ 1', 11, 'TKJ', '100000012'],
        ['X DKV 1', 10, 'DKV', '100000014'],
    ];

    /**
     * Penugasan mengampu: nip guru → kode mapel.
     *
     * @var array<string, array<int, string>>
     */
    private const PENUGASAN = [
        '100000011' => ['INF', 'SJK'],
        '100000012' => ['PWP', 'BAS'],
        '100000013' => ['MTK', 'BIG', 'PJK'],
        '100000014' => ['BIN', 'AGM'],
    ];

    /**
     * Keanggotaan siswa: nama kelas → daftar nis.
     *
     * @var array<string, array<int, string>>
     */
    private const ANGGOTA = [
        'X TKJ 1' => ['20250001', '20250002', '20250003', '20250004'],
        'XI TKJ 1' => ['20250005', '20250006', '20250007', '20250008'],
        'X DKV 1' => ['20250009', '20250010', '20250011', '20250012'],
    ];

    public function run(): void
    {
        foreach (self::JURUSAN as [$kode, $nama]) {
            Jurusan::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        foreach (self::MAPEL as [$kode, $nama]) {
            MataPelajaran::firstOrCreate(['kode' => $kode], ['nama' => $nama]);
        }

        foreach (self::KELAS as [$nama, $tingkat, $kodeJurusan, $nipWali]) {
            Kelas::firstOrCreate(['nama' => $nama], [
                'tingkat' => $tingkat,
                'jurusan_id' => Jurusan::where('kode', $kodeJurusan)->sole()->id,
                'wali_kelas_id' => User::where('nip', $nipWali)->sole()->id,
                'jam_masuk_default' => '07:00:00',
                'jam_pulang_default' => '15:00:00',
            ]);
        }

        foreach (self::PENUGASAN as $nip => $daftarKode) {
            $guru = User::where('nip', $nip)->sole();

            foreach ($daftarKode as $kode) {
                GuruMapel::firstOrCreate([
                    'guru_id' => $guru->id,
                    'mapel_id' => MataPelajaran::where('kode', $kode)->sole()->id,
                ]);
            }
        }

        foreach (self::ANGGOTA as $namaKelas => $daftarNis) {
            $kelas = Kelas::where('nama', $namaKelas)->sole();

            foreach ($daftarNis as $nis) {
                KelasSiswa::firstOrCreate([
                    'siswa_id' => User::where('nis', $nis)->sole()->id,
                    'tahun_ajaran' => '2025/2026',
                ], [
                    'kelas_id' => $kelas->id,
                ]);
            }
        }
    }
}
