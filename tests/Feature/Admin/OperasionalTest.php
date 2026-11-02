<?php

use App\Models\DispensasiJadwal;
use App\Models\Holiday;
use App\Models\Kelas;
use App\Models\PengaturanSekolah;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin melihat halaman operasional dengan pengaturan dan daftar kelas', function () {
    $admin = User::factory()->admin()->create();
    Kelas::factory()->create(['nama' => 'X TKJ 1']);

    $this->actingAs($admin)
        ->get('/admin/operasional')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Operasional')
            ->where('pengaturan.jam_masuk_default', '07:00:00')
            ->where('pengaturan.jam_pulang_default', '16:00:00')
            ->where('jam_harian.0.hari', 'senin')
            ->where('jam_harian.0.jam_pulang', '16:00')
            ->has('jam_harian', 6)
            ->has('kelas')
        );
});

test('admin mengubah jam default global sekolah', function () {
    $admin = User::factory()->admin()->create();
    $pengaturan = PengaturanSekolah::utama();

    $this->actingAs($admin)
        ->put('/admin/operasional/pengaturan', [
            'jam_masuk_default' => '06:30',
            'jam_pulang_default' => '15:30',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('pengaturan_sekolah', [
        'id' => $pengaturan->id,
        'jam_masuk_default' => '06:30:00',
        'jam_pulang_default' => '15:30:00',
    ]);
});

test('jam pulang default harus setelah jam masuk default', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put('/admin/operasional/pengaturan', [
            'jam_masuk_default' => '07:00',
            'jam_pulang_default' => '07:00',
        ])
        ->assertSessionHasErrors('jam_pulang_default');
});

test('admin mengatur jam operasional untuk satu hari', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put('/admin/operasional/jam-harian/sabtu', [
            'jam_masuk' => '07:00',
            'jam_pulang' => '13:00',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('pengaturan_jam_harian', [
        'hari' => 'sabtu',
        'jam_masuk' => '07:00:00',
        'jam_pulang' => '13:00:00',
    ]);
});

test('jam pulang per hari harus setelah jam masuk', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put('/admin/operasional/jam-harian/senin', [
            'jam_masuk' => '07:00',
            'jam_pulang' => '07:00',
        ])
        ->assertSessionHasErrors('jam_pulang');
});

test('hari operasional yang tidak dikenal ditolak', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put('/admin/operasional/jam-harian/nyepi', [
            'jam_masuk' => '07:00',
            'jam_pulang' => '13:00',
        ])
        ->assertNotFound();
});

test('admin mengatur jam khusus untuk satu kelas', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create(['jam_masuk_default' => null, 'jam_pulang_default' => null]);

    $this->actingAs($admin)
        ->put("/admin/operasional/jam-kelas/{$kelas->id}", [
            'jam_masuk_default' => '07:15',
            'jam_pulang_default' => '14:45',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('kelas', [
        'id' => $kelas->id,
        'jam_masuk_default' => '07:15:00',
        'jam_pulang_default' => '14:45:00',
    ]);
});

test('jam kelas dapat dikosongkan agar ikut jam default global', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create([
        'jam_masuk_default' => '07:15:00',
        'jam_pulang_default' => '14:45:00',
    ]);

    $this->actingAs($admin)
        ->put("/admin/operasional/jam-kelas/{$kelas->id}", [
            'jam_masuk_default' => '',
            'jam_pulang_default' => '',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('kelas', [
        'id' => $kelas->id,
        'jam_masuk_default' => null,
        'jam_pulang_default' => null,
    ]);
});

test('jam kelas harus diisi keduanya atau kosong keduanya', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();

    $this->actingAs($admin)
        ->put("/admin/operasional/jam-kelas/{$kelas->id}", [
            'jam_masuk_default' => '07:15',
            'jam_pulang_default' => '',
        ])
        ->assertSessionHasErrors('jam_masuk_default');
});

test('admin menambah hari libur sekolah', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/admin/operasional/libur', [
            'tanggal' => '2026-12-25',
            'keterangan' => 'Hari Raya',
        ])
        ->assertRedirect('/admin/operasional?tab=libur');

    $this->assertDatabaseHas('holidays', [
        'tanggal' => '2026-12-25',
        'keterangan' => 'Hari Raya',
    ]);
});

test('admin melihat daftar hari libur di halaman operasional', function () {
    $admin = User::factory()->admin()->create();
    Holiday::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya']);

    $this->actingAs($admin)
        ->get('/admin/operasional?tab=libur')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Operasional')
            ->where('tab', 'libur')
            ->has('libur', 1)
            ->where('libur.0.tanggal', '2026-12-25')
            ->where('libur.0.keterangan', 'Hari Raya')
        );
});

test('tanggal hari libur yang sama tidak dapat didaftarkan dua kali', function () {
    $admin = User::factory()->admin()->create();
    Holiday::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya']);

    $this->actingAs($admin)
        ->post('/admin/operasional/libur', [
            'tanggal' => '2026-12-25',
            'keterangan' => 'Hari Raya lagi',
        ])
        ->assertSessionHasErrors('tanggal');
});

test('admin menghapus hari libur', function () {
    $admin = User::factory()->admin()->create();
    $libur = Holiday::create(['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya']);

    $this->actingAs($admin)
        ->delete("/admin/operasional/libur/{$libur->id}")
        ->assertRedirect('/admin/operasional?tab=libur');

    $this->assertDatabaseMissing('holidays', ['id' => $libur->id]);
});

test('tanggal dan keterangan hari libur wajib diisi', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/admin/operasional/libur', ['tanggal' => '', 'keterangan' => ''])
        ->assertSessionHasErrors(['tanggal', 'keterangan']);
});

test('admin menambah dispensasi untuk semua kelas', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/admin/operasional/dispensasi', [
            'kelas_id' => null,
            'tanggal' => '2026-11-01',
            'jam_pulang_pengganti' => '11:30',
            'keterangan' => 'Kegiatan luar sekolah',
        ])
        ->assertRedirect('/admin/operasional?tab=dispensasi');

    $this->assertDatabaseHas('dispensasi_jadwal', [
        'kelas_id' => null,
        'tanggal' => '2026-11-01',
        'jam_pulang_pengganti' => '11:30:00',
        'keterangan' => 'Kegiatan luar sekolah',
        'dibuat_oleh' => $admin->id,
    ]);
});

test('admin menambah dispensasi untuk satu kelas', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create(['nama' => 'X TKJ 1']);

    $this->actingAs($admin)
        ->post('/admin/operasional/dispensasi', [
            'kelas_id' => $kelas->id,
            'tanggal' => '2026-11-01',
            'jam_pulang_pengganti' => '11:30',
            'keterangan' => 'Kegiatan luar sekolah',
        ])
        ->assertRedirect('/admin/operasional?tab=dispensasi');

    $this->assertDatabaseHas('dispensasi_jadwal', [
        'kelas_id' => $kelas->id,
        'tanggal' => '2026-11-01',
    ]);
});

test('admin melihat daftar dispensasi di halaman operasional', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create(['nama' => 'X TKJ 1']);
    DispensasiJadwal::create([
        'kelas_id' => $kelas->id,
        'tanggal' => '2026-11-01',
        'jam_pulang_pengganti' => '11:30:00',
        'keterangan' => 'Kegiatan luar sekolah',
        'dibuat_oleh' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get('/admin/operasional?tab=dispensasi')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Operasional')
            ->where('tab', 'dispensasi')
            ->has('dispensasi', 1)
            ->where('dispensasi.0.nama_kelas', 'X TKJ 1')
            ->where('dispensasi.0.jam_pulang_pengganti', '11:30')
            ->where('dispensasi.0.keterangan', 'Kegiatan luar sekolah')
        );
});

test('admin menghapus dispensasi', function () {
    $admin = User::factory()->admin()->create();
    $dispensasi = DispensasiJadwal::create([
        'kelas_id' => null,
        'tanggal' => '2026-11-01',
        'jam_pulang_pengganti' => '11:30:00',
        'keterangan' => 'Kegiatan luar sekolah',
        'dibuat_oleh' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->delete("/admin/operasional/dispensasi/{$dispensasi->id}")
        ->assertRedirect('/admin/operasional?tab=dispensasi');

    $this->assertDatabaseMissing('dispensasi_jadwal', ['id' => $dispensasi->id]);
});

test('tanggal, jam, dan keterangan dispensasi wajib diisi', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/admin/operasional/dispensasi', [
            'kelas_id' => null,
            'tanggal' => '',
            'jam_pulang_pengganti' => '',
            'keterangan' => '',
        ])
        ->assertSessionHasErrors(['tanggal', 'jam_pulang_pengganti', 'keterangan']);
});
