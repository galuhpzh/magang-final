<?php

use App\Models\JadwalPelajaran;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin melihat halaman kelas dengan jumlah siswa per kelas', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create(['nama' => 'X TKJ 1']);
    $siswaAktif = User::factory()->siswa()->create();
    $siswaNonaktif = User::factory()->siswa()->state(['is_active' => false])->create();

    KelasSiswa::factory()->create([
        'siswa_id' => $siswaAktif->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2025/2026',
    ]);
    KelasSiswa::factory()->create([
        'siswa_id' => $siswaNonaktif->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2025/2026',
    ]);

    $this->actingAs($admin)
        ->get('/admin/kelas')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Kelas')
            ->where('tab', 'kelas')
            ->has('kelas.data', 1)
            ->where('kelas.data.0.nama', 'X TKJ 1')
            ->where('kelas.data.0.jumlah_siswa', 1)
            ->where('kelas.data.0.jam_masuk', '07:00')
            ->has('jurusan')
            ->has('pilihan.wali')
        );
});

test('tab jurusan menampilkan jurusan dengan jumlah kelas', function () {
    $admin = User::factory()->admin()->create();
    $jurusan = Jurusan::factory()->create(['kode' => 'TKJ']);
    Kelas::factory()->count(2)->create(['jurusan_id' => $jurusan->id]);

    $this->actingAs($admin)
        ->get('/admin/kelas?tab=jurusan')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Kelas')
            ->where('tab', 'jurusan')
            ->has('jurusan', 1)
            ->where('jurusan.0.kode', 'TKJ')
            ->where('jurusan.0.jumlah_kelas', 2)
        );
});

test('admin menambah kelas baru', function () {
    $admin = User::factory()->admin()->create();
    $jurusan = Jurusan::factory()->create();

    $this->actingAs($admin)->post('/admin/kelas', [
        'nama' => 'XI TKJ 2',
        'tingkat' => 11,
        'jurusan_id' => $jurusan->id,
        'wali_kelas_id' => null,
        'jam_masuk_default' => '07:00',
        'jam_pulang_default' => '15:30',
    ])->assertRedirect(route('admin.kelas'));

    $this->assertDatabaseHas('kelas', [
        'nama' => 'XI TKJ 2',
        'tingkat' => 11,
        'jam_masuk_default' => '07:00',
    ]);
});

test('form kelas wajib terisi dan nama kelas unik', function () {
    $admin = User::factory()->admin()->create();
    Kelas::factory()->create(['nama' => 'X DKV 1']);

    $this->actingAs($admin)
        ->post('/admin/kelas', [])
        ->assertSessionHasErrors([
            'nama',
            'tingkat',
            'jurusan_id',
            'jam_masuk_default',
            'jam_pulang_default',
        ]);

    $this->actingAs($admin)->post('/admin/kelas', [
        'nama' => 'X DKV 1',
        'tingkat' => 10,
        'jurusan_id' => Jurusan::factory()->create()->id,
        'jam_masuk_default' => '07:00',
        'jam_pulang_default' => '15:00',
    ])->assertSessionHasErrors('nama');
});

test('wali kelas harus berupa guru', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($admin)->post('/admin/kelas', [
        'nama' => 'X RPL 1',
        'tingkat' => 10,
        'jurusan_id' => Jurusan::factory()->create()->id,
        'wali_kelas_id' => $siswa->id,
        'jam_masuk_default' => '07:00',
        'jam_pulang_default' => '15:00',
    ])->assertSessionHasErrors('wali_kelas_id');
});

test('admin mengedit kelas', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();

    $this->actingAs($admin)->put("/admin/kelas/{$kelas->id}", [
        'nama' => 'XII TKJ 9',
        'tingkat' => 12,
        'jurusan_id' => $kelas->jurusan_id,
        'jam_masuk_default' => '06:45',
        'jam_pulang_default' => '16:00',
    ])->assertRedirect(route('admin.kelas'));

    $this->assertDatabaseHas('kelas', [
        'id' => $kelas->id,
        'nama' => 'XII TKJ 9',
        'tingkat' => 12,
        'jam_masuk_default' => '06:45',
    ]);

    expect($kelas->refresh()->wali_kelas_id)->not->toBeNull();
});

test('mengganti wali kelas menyinkronkan flag is_wali_kelas dua arah', function () {
    $admin = User::factory()->admin()->create();
    $waliLama = User::factory()->guru()->state(['is_wali_kelas' => true])->create();
    $waliBaru = User::factory()->guru()->create();
    $kelas = Kelas::factory()->create(['wali_kelas_id' => $waliLama->id]);

    $this->actingAs($admin)->put("/admin/kelas/{$kelas->id}", [
        'nama' => $kelas->nama,
        'tingkat' => $kelas->tingkat,
        'jurusan_id' => $kelas->jurusan_id,
        'wali_kelas_id' => $waliBaru->id,
        'jam_masuk_default' => '07:00',
        'jam_pulang_default' => '15:00',
    ])->assertRedirect(route('admin.kelas'));

    expect($waliLama->refresh()->is_wali_kelas)->toBeFalse()
        ->and($waliBaru->refresh()->is_wali_kelas)->toBeTrue()
        ->and($kelas->refresh()->wali_kelas_id)->toBe($waliBaru->id);
});

test('wali lama tetap ditandai jika masih wali kelas lain', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->state(['is_wali_kelas' => true])->create();
    $kelasA = Kelas::factory()->create(['wali_kelas_id' => $guru->id]);
    $kelasB = Kelas::factory()->create(['wali_kelas_id' => $guru->id]);
    $waliBaru = User::factory()->guru()->create();

    $this->actingAs($admin)->put("/admin/kelas/{$kelasA->id}", [
        'nama' => $kelasA->nama,
        'tingkat' => $kelasA->tingkat,
        'jurusan_id' => $kelasA->jurusan_id,
        'wali_kelas_id' => $waliBaru->id,
        'jam_masuk_default' => '07:00',
        'jam_pulang_default' => '15:00',
    ]);

    expect($guru->refresh()->is_wali_kelas)->toBeTrue()
        ->and($guru->kelasDiwali()->count())->toBe(1)
        ->and($kelasB->refresh()->wali_kelas_id)->toBe($guru->id);
});

test('membuat kelas dengan wali menandai guru sebagai wali kelas', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create();
    $jurusan = Jurusan::factory()->create();

    expect($guru->refresh()->is_wali_kelas)->toBeFalse();

    $this->actingAs($admin)->post('/admin/kelas', [
        'nama' => 'X TKJ 3',
        'tingkat' => 10,
        'jurusan_id' => $jurusan->id,
        'wali_kelas_id' => $guru->id,
        'jam_masuk_default' => '07:00',
        'jam_pulang_default' => '15:00',
    ]);

    expect($guru->refresh()->is_wali_kelas)->toBeTrue();
});

test('menghapus kelas kosong berhasil dan menurunkan flag wali', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $wali = $kelas->waliKelas;

    $this->actingAs($admin)
        ->delete("/admin/kelas/{$kelas->id}")
        ->assertRedirect(route('admin.kelas'));

    $this->assertDatabaseMissing('kelas', ['id' => $kelas->id]);
    expect($wali->refresh()->is_wali_kelas)->toBeFalse();
});

test('kelas yang masih punya siswa tidak bisa dihapus', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    KelasSiswa::factory()->create(['kelas_id' => $kelas->id]);

    $this->actingAs($admin)
        ->delete("/admin/kelas/{$kelas->id}")
        ->assertSessionHasErrors('hapus');

    $this->assertDatabaseHas('kelas', ['id' => $kelas->id]);
});

test('kelas yang masih punya jadwal tidak bisa dihapus', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    JadwalPelajaran::factory()->create(['kelas_id' => $kelas->id]);

    $this->actingAs($admin)
        ->delete("/admin/kelas/{$kelas->id}")
        ->assertSessionHasErrors('hapus');

    $this->assertDatabaseHas('kelas', ['id' => $kelas->id]);
});

test('admin menambah dan mengedit jurusan', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/jurusan', [
        'kode' => 'TKR',
        'nama' => 'Teknik Kendaraan Ringan',
    ])->assertRedirect(route('admin.kelas', ['tab' => 'jurusan']));

    $this->assertDatabaseHas('jurusan', ['kode' => 'TKR']);

    $jurusan = Jurusan::where('kode', 'TKR')->firstOrFail();

    $this->actingAs($admin)->put("/admin/jurusan/{$jurusan->id}", [
        'kode' => 'TKR',
        'nama' => 'Teknik Kendaraan Ringan dan Diesel',
    ]);

    $this->assertDatabaseHas('jurusan', [
        'id' => $jurusan->id,
        'nama' => 'Teknik Kendaraan Ringan dan Diesel',
    ]);
});

test('kode jurusan unik dan wajib diisi', function () {
    $admin = User::factory()->admin()->create();
    Jurusan::factory()->create(['kode' => 'DKV']);

    $this->actingAs($admin)
        ->post('/admin/jurusan', [])
        ->assertSessionHasErrors(['kode', 'nama']);

    $this->actingAs($admin)->post('/admin/jurusan', [
        'kode' => 'DKV',
        'nama' => 'Desain Komunikasi Visual',
    ])->assertSessionHasErrors('kode');
});

test('jurusan yang masih punya kelas tidak bisa dihapus', function () {
    $admin = User::factory()->admin()->create();
    $jurusan = Jurusan::factory()->create();
    Kelas::factory()->create(['jurusan_id' => $jurusan->id]);

    $this->actingAs($admin)
        ->delete("/admin/jurusan/{$jurusan->id}")
        ->assertSessionHasErrors('hapus');

    $this->assertDatabaseHas('jurusan', ['id' => $jurusan->id]);
});

test('jurusan kosong dapat dihapus', function () {
    $admin = User::factory()->admin()->create();
    $jurusan = Jurusan::factory()->create();

    $this->actingAs($admin)
        ->delete("/admin/jurusan/{$jurusan->id}")
        ->assertRedirect(route('admin.kelas', ['tab' => 'jurusan']));

    $this->assertDatabaseMissing('jurusan', ['id' => $jurusan->id]);
});

test('admin menambahkan beberapa siswa ke kelas per tahun ajaran', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $siswaA = User::factory()->siswa()->create();
    $siswaB = User::factory()->siswa()->create();

    $this->actingAs($admin)->post("/admin/kelas/{$kelas->id}/anggota", [
        'tahun_ajaran' => '2025/2026',
        'siswa_ids' => [$siswaA->id, $siswaB->id],
    ])->assertRedirect(route('admin.kelas'));

    $this->assertDatabaseHas('kelas_siswa', [
        'kelas_id' => $kelas->id,
        'siswa_id' => $siswaA->id,
        'tahun_ajaran' => '2025/2026',
    ]);
    $this->assertDatabaseHas('kelas_siswa', [
        'kelas_id' => $kelas->id,
        'siswa_id' => $siswaB->id,
        'tahun_ajaran' => '2025/2026',
    ]);
});

test('siswa yang sudah terdaftar di kelas lain pada tahun sama ditolak', function () {
    $admin = User::factory()->admin()->create();
    $kelasA = Kelas::factory()->create();
    $kelasB = Kelas::factory()->create();
    $siswaTerdaftar = User::factory()->siswa()->create();
    $siswaBebas = User::factory()->siswa()->create();

    KelasSiswa::factory()->create([
        'siswa_id' => $siswaTerdaftar->id,
        'kelas_id' => $kelasB->id,
        'tahun_ajaran' => '2025/2026',
    ]);

    $this->actingAs($admin)
        ->post("/admin/kelas/{$kelasA->id}/anggota", [
            'tahun_ajaran' => '2025/2026',
            'siswa_ids' => [$siswaTerdaftar->id, $siswaBebas->id],
        ])
        ->assertSessionHasErrors('siswa_ids');

    $this->assertDatabaseMissing('kelas_siswa', [
        'kelas_id' => $kelasA->id,
        'siswa_id' => $siswaTerdaftar->id,
    ]);
    $this->assertDatabaseMissing('kelas_siswa', [
        'kelas_id' => $kelasA->id,
        'siswa_id' => $siswaBebas->id,
    ]);
});

test('penambahan siswa yang sudah terdaftar di kelas yang sama tidak menggandakan data', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $siswa = User::factory()->siswa()->create();

    KelasSiswa::factory()->create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2025/2026',
    ]);

    $this->actingAs($admin)
        ->post("/admin/kelas/{$kelas->id}/anggota", [
            'tahun_ajaran' => '2025/2026',
            'siswa_ids' => [$siswa->id],
        ])
        ->assertRedirect(route('admin.kelas'));

    expect(KelasSiswa::where('siswa_id', $siswa->id)->count())->toBe(1);
});

test('format tahun ajaran divalidasi', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($admin)
        ->post("/admin/kelas/{$kelas->id}/anggota", [
            'tahun_ajaran' => '2025-2026',
            'siswa_ids' => [$siswa->id],
        ])
        ->assertSessionHasErrors('tahun_ajaran');

    $this->actingAs($admin)
        ->post("/admin/kelas/{$kelas->id}/anggota", [
            'tahun_ajaran' => '2025/2027',
            'siswa_ids' => [$siswa->id],
        ])
        ->assertSessionHasErrors('tahun_ajaran');
});

test('penambahan tanpa pilihan siswa ditolak', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();

    $this->actingAs($admin)
        ->post("/admin/kelas/{$kelas->id}/anggota", ['tahun_ajaran' => '2025/2026'])
        ->assertSessionHasErrors('siswa_ids');
});

test('siswa_ids harus berisi siswa, bukan guru', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $guru = User::factory()->guru()->create();

    $this->actingAs($admin)
        ->post("/admin/kelas/{$kelas->id}/anggota", [
            'tahun_ajaran' => '2025/2026',
            'siswa_ids' => [$guru->id],
        ])
        ->assertSessionHasErrors('siswa_ids.0');
});

test('admin mengeluarkan siswa dari kelas', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $siswa = User::factory()->siswa()->create();
    $anggota = KelasSiswa::factory()->create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2025/2026',
    ]);

    $this->actingAs($admin)
        ->delete("/admin/kelas/{$kelas->id}/anggota/{$anggota->id}")
        ->assertRedirect(route('admin.kelas'));

    $this->assertDatabaseMissing('kelas_siswa', ['id' => $anggota->id]);
});

test('anggota kelas lain tidak bisa dikeluarkan lewat kelas ini', function () {
    $admin = User::factory()->admin()->create();
    $kelasA = Kelas::factory()->create();
    $kelasB = Kelas::factory()->create();
    $anggota = KelasSiswa::factory()->create(['kelas_id' => $kelasB->id]);

    $this->actingAs($admin)
        ->delete("/admin/kelas/{$kelasA->id}/anggota/{$anggota->id}")
        ->assertNotFound();

    $this->assertDatabaseHas('kelas_siswa', ['id' => $anggota->id]);
});
