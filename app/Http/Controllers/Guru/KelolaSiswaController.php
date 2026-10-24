<?php

namespace App\Http\Controllers\Guru;

use App\Enums\Hari;
use App\Enums\MetodeAbsensi;
use App\Enums\Role;
use App\Enums\StatusAbsensi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\UpdateAbsensiRequest;
use App\Models\Absensi;
use App\Models\JadwalPelajaran;
use App\Models\KelasSiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class KelolaSiswaController extends Controller
{
    /**
     * Daftar siswa per jadwal yang diampu/diwalikan — ISSUE.md Phase 3c.
     */
    public function index(Request $request): Response
    {
        $guru = $request->user();
        $sekarang = now();

        $semuaJadwal = JadwalPelajaran::query()
            ->with(['mapel:id,nama', 'kelas:id,nama'])
            ->where('hari', Hari::dariCarbon($sekarang)->value)
            ->where(function ($query) use ($guru): void {
                $query->where('guru_id', $guru->id)
                    ->orWhereHas('kelas', fn ($kelas) => $kelas->where('wali_kelas_id', $guru->id));
            })
            ->orderBy('jam_mulai')
            ->get();

        $filterKelas = $request->integer('kelas');

        if ($filterKelas > 0 && ! $semuaJadwal->contains('kelas_id', $filterKelas)) {
            $filterKelas = 0;
        }

        $jadwalKelas = ($filterKelas > 0
            ? $semuaJadwal->where('kelas_id', $filterKelas)
            : $semuaJadwal)->values();

        $filterJadwal = $request->integer('jadwal');
        $terpilih = $jadwalKelas->firstWhere('id', $filterJadwal) ?? $jadwalKelas->first();

        if ($filterKelas === 0 && $terpilih !== null) {
            $filterKelas = $terpilih->kelas_id;
            $jadwalKelas = $semuaJadwal->where('kelas_id', $filterKelas)->values();
        }

        $siswa = [];

        if ($terpilih !== null) {
            $anggota = KelasSiswa::query()
                ->with('siswa:id,name,nis,role')
                ->where('kelas_id', $terpilih->kelas_id)
                ->whereHas('siswa', fn ($query) => $query->where('role', Role::Siswa))
                ->get();

            $absensi = Absensi::query()
                ->with('diubahOleh:id,name')
                ->where('jadwal_id', $terpilih->id)
                ->where('tanggal', $sekarang->toDateString())
                ->get()
                ->keyBy('siswa_id');

            foreach ($anggota as $anggotaKelas) {
                /** @var User|null $dataSiswa */
                $dataSiswa = $anggotaKelas->siswa;

                if ($dataSiswa === null) {
                    continue;
                }

                $absen = $absensi->get($dataSiswa->id);

                $siswa[] = [
                    'id' => $dataSiswa->id,
                    'nama' => $dataSiswa->name,
                    'nis' => $dataSiswa->nis,
                    'status' => $absen?->status?->value,
                    'keterangan' => $absen?->keterangan,
                    'metode' => $absen?->metode?->value,
                    'waktu_scan' => $absen?->waktu_scan?->format('H:i'),
                    'diubah_oleh' => $absen?->diubahOleh?->name,
                ];
            }
        }

        return Inertia::render('guru/KelolaSiswa', [
            'kelas' => $semuaJadwal
                ->map(fn (JadwalPelajaran $jadwal) => [
                    'id' => $jadwal->kelas_id,
                    'nama' => $jadwal->kelas->nama,
                ])
                ->unique('id')
                ->values(),
            'jadwal' => $jadwalKelas
                ->map(fn (JadwalPelajaran $jadwal) => [
                    'id' => $jadwal->id,
                    'mapel' => $jadwal->mapel->nama,
                    'jam_mulai' => substr($jadwal->jam_mulai, 0, 5),
                    'jam_selesai' => substr($jadwal->jam_selesai, 0, 5),
                ])
                ->values(),
            'filters' => [
                'kelas' => $filterKelas > 0 ? $filterKelas : null,
                'jadwal' => $terpilih?->id,
            ],
            'terpilih' => $terpilih === null ? null : [
                'id' => $terpilih->id,
                'mapel' => $terpilih->mapel->nama,
                'kelas' => $terpilih->kelas->nama,
                'jam_mulai' => substr($terpilih->jam_mulai, 0, 5),
                'jam_selesai' => substr($terpilih->jam_selesai, 0, 5),
            ],
            'siswa' => $siswa,
            'tanggal' => $sekarang->isoFormat('dddd, D MMMM YYYY'),
        ]);
    }

    /**
     * Ubah status absensi siswa secara manual — Phase 3c.
     */
    public function update(
        UpdateAbsensiRequest $request,
        JadwalPelajaran $jadwal,
        User $siswa,
    ): RedirectResponse {
        $anggota = KelasSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->where('kelas_id', $jadwal->kelas_id)
            ->exists();

        abort_unless($anggota, 404);

        $sekarang = now();

        $absensi = Absensi::query()->firstOrNew([
            'siswa_id' => $siswa->id,
            'jadwal_id' => $jadwal->id,
            'tanggal' => $sekarang->toDateString(),
        ]);

        Gate::authorize('update', $absensi);

        $data = $request->validated();
        $status = StatusAbsensi::from($data['status']);

        $waktuScan = $absensi->waktu_scan;

        if ($waktuScan === null && in_array($status, [StatusAbsensi::Hadir, StatusAbsensi::Terlambat], true)) {
            $waktuScan = $sekarang;
        }

        $absensi->fill([
            'status' => $status,
            'keterangan' => $data['keterangan'] ?? null,
            'metode' => MetodeAbsensi::Manual,
            'waktu_scan' => $waktuScan,
            'diubah_oleh' => $request->user()->id,
        ]);

        $absensi->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Status {$siswa->name} berhasil diperbarui.",
        ]);

        return redirect()->route('guru.siswa', [
            'kelas' => $jadwal->kelas_id,
            'jadwal' => $jadwal->id,
        ]);
    }
}
