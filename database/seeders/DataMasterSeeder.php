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
     * Penugasan mengampu: nip guru → daftar kode mapel.
     *
     * @var array<int, list<string>>
     */
    private const PENUGASAN = [
        '100000011' => ['INF', 'SJK'],
        '100000012' => ['PWP'],
        '100000013' => ['MTK', 'BIG', 'PJK'],
        '100000014' => ['BIN', 'AGM', 'BAS'],
    ];

    /**
     * Keanggotaan siswa: nama kelas → daftar nis.
     *
     * @var array<string, array<int, string>>
     */
    private const ANGGOTA = [
        'X TKJ 1' => ['20260020', '20260021', '20260022', '20260023', '20260024', '20260025', '20260026', '20260027', '20260028', '20260029', '20260030', '20260031'],
        'XI TKJ 1' => [],
        'X DKV 1' => ['20260001', '20260002', '20260003', '20260004', '20260005', '20260006', '20260007', '20260008', '20260009', '20260010', '20260011', '20260012', '20260013', '20260014', '20260015', '20260016', '20260017', '20260018', '20260019'],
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
                'jam_masuk_default' => null,
                'jam_pulang_default' => null,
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
                    'tahun_ajaran' => '2026/2027',
                ], [
                    'kelas_id' => $kelas->id,
                ]);
            }
        }
    }
}
