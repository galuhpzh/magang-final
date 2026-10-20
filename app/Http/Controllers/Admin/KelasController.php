<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnggotaRequest;
use App\Http\Requests\Admin\StoreKelasRequest;
use App\Http\Requests\Admin\UpdateKelasRequest;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KelasController extends Controller
{
    /**
     * Halaman Kelas & Jurusan (sub-tab) — ISSUE.md Phase 2b.
     * Termasuk jumlah siswa aktif per kelas dan pilihan form (jurusan, wali).
     */
    public function index(Request $request): Response
    {
        $tabParam = $request->string('tab', 'kelas')->toString();
        $tab = in_array($tabParam, ['kelas', 'jurusan'], true) ? $tabParam : 'kelas';

        $q = trim($request->string('q')->toString());

        $jumlahSiswa = KelasSiswa::query()
            ->join('users', 'users.id', '=', 'kelas_siswa.siswa_id')
            ->where('users.is_active', true)
            ->groupBy('kelas_siswa.kelas_id')
            ->selectRaw('kelas_siswa.kelas_id, COUNT(DISTINCT kelas_siswa.siswa_id) AS jumlah')
            ->pluck('jumlah', 'kelas_id');

        $dataKelas = Kelas::query()
            ->with(['jurusan:id,kode,nama', 'waliKelas:id,name,nip', 'anggota.siswa:id,name,nis'])
            ->when($q !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('kelas.nama', 'like', "%{$q}%")
                    ->orWhereHas('jurusan', fn ($jurusan) => $jurusan
                        ->where('nama', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%"))
            ))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Kelas $kelas) => [
                'id' => $kelas->id,
                'nama' => $kelas->nama,
                'tingkat' => $kelas->tingkat,
                'jurusan' => [
                    'id' => $kelas->jurusan->id,
                    'kode' => $kelas->jurusan->kode,
                    'nama' => $kelas->jurusan->nama,
                ],
                'wali' => $kelas->waliKelas === null ? null : [
                    'id' => $kelas->waliKelas->id,
                    'name' => $kelas->waliKelas->name,
                    'nip' => $kelas->waliKelas->nip,
                ],
                'jam_masuk' => substr($kelas->jam_masuk_default, 0, 5),
                'jam_pulang' => substr($kelas->jam_pulang_default, 0, 5),
                'jumlah_siswa' => (int) ($jumlahSiswa[$kelas->id] ?? 0),
                'anggota' => $kelas->anggota
                    ->sortBy(fn (KelasSiswa $anggota) => $anggota->siswa->name)
                    ->sortByDesc('tahun_ajaran')
                    ->map(fn (KelasSiswa $anggota) => [
                        'id' => $anggota->id,
                        'tahun_ajaran' => $anggota->tahun_ajaran,
                        'siswa' => $anggota->siswa === null ? null : [
                            'id' => $anggota->siswa->id,
                            'name' => $anggota->siswa->name,
                            'nis' => $anggota->siswa->nis,
                        ],
                    ])
                    ->values(),
            ]);

        $dataJurusan = Jurusan::query()
            ->withCount('kelas')
            ->when($q !== '', fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('nama', 'like', "%{$q}%")
                    ->orWhere('kode', 'like', "%{$q}%")
            ))
            ->orderBy('kode')
            ->get()
            ->map(fn (Jurusan $jurusan) => [
                'id' => $jurusan->id,
                'kode' => $jurusan->kode,
                'nama' => $jurusan->nama,
                'jumlah_kelas' => (int) $jurusan->kelas_count,
            ]);

        return Inertia::render('admin/Kelas', [
            'tab' => $tab,
            'filters' => ['q' => $q],
            'kelas' => $dataKelas,
            'jurusan' => $dataJurusan,
            'pilihan' => [
                'jurusan' => Jurusan::query()
                    ->orderBy('kode')
                    ->get(['id', 'kode', 'nama'])
                    ->values(),
                'wali' => User::query()
                    ->where('role', Role::Guru->value)
                    ->orderBy('name')
                    ->get(['id', 'name', 'nip'])
                    ->values(),
                'siswa' => User::query()
                    ->where('role', Role::Siswa->value)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'nis'])
                    ->values(),
            ],
        ]);
    }

    /**
     * Assign siswa ke kelas per tahun ajaran — Phase 2b (keputusan owner:
     * satu siswa hanya boleh punya satu kelas per tahun ajaran, konflik
     * ditolak dengan pesan jelas).
     */
    public function storeAnggota(StoreAnggotaRequest $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validated();
        $siswaIds = array_values(array_unique(array_map('intval', $data['siswa_ids'])));
        $tahunAjaran = $data['tahun_ajaran'];

        $konflik = KelasSiswa::query()
            ->with('siswa:id,name')
            ->where('tahun_ajaran', $tahunAjaran)
            ->whereIn('siswa_id', $siswaIds)
            ->where('kelas_id', '!=', $kelas->id)
            ->get();

        if ($konflik->isNotEmpty()) {
            $daftarNama = $konflik->pluck('siswa.name')->implode(', ');

            throw ValidationException::withMessages([
                'siswa_ids' => "Siswa berikut sudah terdaftar di kelas lain pada tahun ajaran {$tahunAjaran}: {$daftarNama}. Keluarkan dulu dari kelas tersebut.",
            ]);
        }

        $sudahTerdaftar = KelasSiswa::query()
            ->where('tahun_ajaran', $tahunAjaran)
            ->whereIn('siswa_id', $siswaIds)
            ->where('kelas_id', $kelas->id)
            ->pluck('siswa_id')
            ->all();

        $baru = array_values(array_diff($siswaIds, $sudahTerdaftar));

        DB::transaction(function () use ($kelas, $baru, $tahunAjaran): void {
            foreach ($baru as $siswaId) {
                KelasSiswa::create([
                    'kelas_id' => $kelas->id,
                    'siswa_id' => $siswaId,
                    'tahun_ajaran' => $tahunAjaran,
                ]);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => count($baru) === 0
                ? 'Semua siswa tersebut sudah terdaftar di kelas ini.'
                : count($baru).' siswa berhasil ditambahkan ke '.$kelas->nama.'.',
        ]);

        return redirect()->route('admin.kelas');
    }

    /**
     * Keluarkan siswa dari kelas — Phase 2b. Hanya anggota kelas terkait.
     */
    public function destroyAnggota(Kelas $kelas, KelasSiswa $anggota): RedirectResponse
    {
        if ($anggota->kelas_id !== $kelas->id) {
            abort(404);
        }

        $anggota->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Siswa dikeluarkan dari kelas.']);

        return redirect()->route('admin.kelas');
    }

    /**
     * Tambah kelas (sinkron flag wali kelas) — Phase 2b.
     */
    public function store(StoreKelasRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $waliBaru = $data['wali_kelas_id'] ?? null;

        DB::transaction(function () use ($data, $waliBaru): void {
            $kelas = Kelas::create($data);

            $this->sinkronkanWali($kelas, null, $waliBaru);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil ditambahkan.']);

        return redirect()->route('admin.kelas');
    }

    /**
     * Edit kelas — Phase 2b.
     */
    public function update(UpdateKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validated();
        $waliLama = $kelas->wali_kelas_id;
        $waliBaru = array_key_exists('wali_kelas_id', $data) ? $data['wali_kelas_id'] : $waliLama;

        DB::transaction(function () use ($kelas, $data, $waliLama, $waliBaru): void {
            $kelas->fill($data);
            $kelas->wali_kelas_id = $waliBaru;
            $kelas->save();

            $this->sinkronkanWali($kelas, $waliLama, $waliBaru);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil diperbarui.']);

        return redirect()->route('admin.kelas');
    }

    /**
     * Hapus kelas — ditolak selama masih punya siswa, jadwal, atau dispensasi (Phase 2b).
     */
    public function destroy(Kelas $kelas): RedirectResponse
    {
        if ($kelas->anggota()->exists() || $kelas->jadwal()->exists() || $kelas->dispensasi()->exists()) {
            return back()->withErrors([
                'hapus' => 'Kelas masih memiliki siswa, jadwal, atau dispensasi. Kosongkan dulu sebelum menghapus.',
            ]);
        }

        $waliLama = $kelas->wali_kelas_id;

        DB::transaction(function () use ($kelas, $waliLama): void {
            $kelas->delete();

            if ($waliLama !== null) {
                $guru = User::find($waliLama);

                if ($guru !== null && ! $guru->kelasDiwali()->exists() && $guru->is_wali_kelas) {
                    $guru->is_wali_kelas = false;
                    $guru->save();
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil dihapus.']);

        return redirect()->route('admin.kelas');
    }

    /**
     * Sinkron dua arah flag is_wali_kelas guru dengan wali_kelas_id (keputusan owner, Phase 2b):
     * guru lama dicabut (kecuali masih wali kelas lain), guru baru ditandai.
     */
    private function sinkronkanWali(Kelas $kelas, ?int $waliLama, ?int $waliBaru): void
    {
        if ($waliLama !== null && $waliLama !== $waliBaru) {
            $guruLama = User::find($waliLama);

            if ($guruLama !== null
                && ! $guruLama->kelasDiwali()->whereKeyNot($kelas->id)->exists()
                && $guruLama->is_wali_kelas
            ) {
                $guruLama->is_wali_kelas = false;
                $guruLama->save();
            }
        }

        if ($waliBaru !== null) {
            $guruBaru = User::find($waliBaru);

            if ($guruBaru !== null && ! $guruBaru->is_wali_kelas) {
                $guruBaru->is_wali_kelas = true;
                $guruBaru->save();
            }
        }
    }
}
