<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Hari;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDispensasiRequest;
use App\Http\Requests\Admin\StoreLiburRequest;
use App\Http\Requests\Admin\UpdateJamHarianRequest;
use App\Http\Requests\Admin\UpdateJamKelasRequest;
use App\Http\Requests\Admin\UpdatePengaturanRequest;
use App\Models\DispensasiJadwal;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\PengaturanJamHarian;
use App\Models\PengaturanSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OperasionalController extends Controller
{
    /**
     * Halaman Operasional: jam default sekolah & per kelas, hari libur,
     * dispensasi — ISSUE.md Phase 2e.
     */
    public function index(Request $request): Response
    {
        $tabDiminta = $request->string('tab')->toString();
        $tab = in_array($tabDiminta, ['jam', 'libur', 'dispensasi'], true) ? $tabDiminta : 'jam';
        $pengaturan = PengaturanSekolah::utama();
        $jamHarian = PengaturanJamHarian::query()
            ->get()
            ->keyBy(fn (PengaturanJamHarian $item) => $item->hari->value);

        return Inertia::render('admin/Operasional', [
            'tab' => $tab,
            'pengaturan' => $pengaturan->only(['jam_masuk_default', 'jam_pulang_default']),
            'jam_harian' => collect(Hari::cases())
                ->reject(fn (Hari $hari) => $hari === Hari::Minggu)
                ->map(function (Hari $hari) use ($jamHarian, $pengaturan): array {
                    $item = $jamHarian->get($hari->value);

                    return [
                        'hari' => $hari->value,
                        'label' => ucfirst($hari->value),
                        'jam_masuk' => substr($item->jam_masuk ?? $pengaturan->jam_masuk_default, 0, 5),
                        'jam_pulang' => substr($item->jam_pulang ?? $pengaturan->jam_pulang_default, 0, 5),
                        'dikonfigurasi' => $item !== null,
                    ];
                })
                ->values(),
            'kelas' => Kelas::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'jam_masuk_default', 'jam_pulang_default']),
            'libur' => Holiday::query()
                ->orderBy('tanggal')
                ->get()
                ->map(fn (Holiday $libur) => [
                    'id' => $libur->id,
                    'tanggal' => $libur->tanggal->format('Y-m-d'),
                    'keterangan' => $libur->keterangan,
                ])
                ->values(),
            'dispensasi' => DispensasiJadwal::query()
                ->with(['kelas:id,nama', 'dibuatOleh:id,name'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get()
                ->map(fn (DispensasiJadwal $item) => [
                    'id' => $item->id,
                    'kelas_id' => $item->kelas_id,
                    'nama_kelas' => $item->kelas?->nama,
                    'tanggal' => $item->tanggal->format('Y-m-d'),
                    'jam_pulang_pengganti' => substr($item->jam_pulang_pengganti, 0, 5),
                    'keterangan' => $item->keterangan,
                    'dibuat_oleh' => $item->dibuatOleh?->name,
                ])
                ->values(),
            'pilihan' => [
                'kelas' => Kelas::query()->orderBy('nama')->get(['id', 'nama'])->values(),
            ],
        ]);
    }

    /**
     * Simpan jam masuk/pulang default global sekolah — Phase 2e.
     */
    public function updatePengaturan(UpdatePengaturanRequest $request): RedirectResponse
    {
        PengaturanSekolah::utama()->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jam default global sekolah disimpan.']);

        return back();
    }

    /**
     * Tambah hari libur sekolah — Phase 2e.
     */
    public function storeLibur(StoreLiburRequest $request): RedirectResponse
    {
        Holiday::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hari libur berhasil ditambahkan.']);

        return redirect()->route('admin.operasional', ['tab' => 'libur']);
    }

    /**
     * Hapus hari libur — Phase 2e.
     */
    public function destroyLibur(Holiday $libur): RedirectResponse
    {
        $libur->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hari libur berhasil dihapus.']);

        return redirect()->route('admin.operasional', ['tab' => 'libur']);
    }

    /**
     * Tambah dispensasi jam pulang — Phase 2e.
     */
    public function storeDispensasi(StoreDispensasiRequest $request): RedirectResponse
    {
        DispensasiJadwal::create([
            ...$request->validated(),
            'dibuat_oleh' => $request->user()->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dispensasi berhasil ditambahkan.']);

        return redirect()->route('admin.operasional', ['tab' => 'dispensasi']);
    }

    /**
     * Hapus dispensasi — Phase 2e.
     */
    public function destroyDispensasi(DispensasiJadwal $dispensasi): RedirectResponse
    {
        $dispensasi->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dispensasi berhasil dihapus.']);

        return redirect()->route('admin.operasional', ['tab' => 'dispensasi']);
    }

    /**
     * Simpan override jam masuk/pulang per kelas (null = ikut global) — Phase 2e.
     */
    public function updateJamKelas(UpdateJamKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $kelas->fill($request->validated());
        $kelas->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $kelas->jam_masuk_default === null
                ? "Jam {$kelas->nama} mengikuti jam default global."
                : "Jam default kelas {$kelas->nama} disimpan.",
        ]);

        return back();
    }

    /**
     * Simpan jam masuk/pulang default untuk satu hari.
     */
    public function updateJamHarian(UpdateJamHarianRequest $request, string $hari): RedirectResponse
    {
        $namaHari = Hari::tryFrom($hari);
        abort_if($namaHari === null, 404);

        PengaturanJamHarian::query()->updateOrCreate(
            ['hari' => $namaHari->value],
            $request->validated(),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Jam operasional hari {$namaHari->value} disimpan.",
        ]);

        return back();
    }
}
