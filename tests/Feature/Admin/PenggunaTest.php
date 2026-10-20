<?php

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\MataPelajaran;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin melihat daftar siswa dengan tab default', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Ahmad Fauzi']);
    KelasSiswa::factory()->create([
        'siswa_id' => $siswa->id,
        'kelas_id' => $kelas->id,
        'tahun_ajaran' => '2025/2026',
    ]);

    $this->actingAs($admin)
        ->get('/admin/pengguna')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Pengguna')
            ->where('tab', 'siswa')
            ->has('pengguna.data', 1)
            ->where('pengguna.data.0.name', 'Ahmad Fauzi')
            ->where('pengguna.data.0.kelas', $kelas->nama)
            ->where('pengguna.data.0.is_active', true)
        );
});

test('tab guru menampilkan daftar guru dengan mapel diampu', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create();
    $mapel = MataPelajaran::factory()->create(['nama' => 'Informatika']);
    $guru->mataPelajaranDiampu()->attach($mapel->id);

    $this->actingAs($admin)
        ->get('/admin/pengguna?tab=guru')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Pengguna')
            ->where('tab', 'guru')
            ->has('pengguna.data', 1)
            ->where('pengguna.data.0.nip', $guru->nip)
            ->where('pengguna.data.0.mapel_diampu.0', 'Informatika')
        );
});

test('pencarian menyaring berdasarkan nama atau nis', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->siswa()->create(['name' => 'Ahmad Fauzi']);
    User::factory()->siswa()->create(['name' => 'Bella Anindya']);

    $this->actingAs($admin)
        ->get('/admin/pengguna?q=Bella')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pengguna.data', 1)
            ->where('pengguna.data.0.name', 'Bella Anindya')
        );
});

test('filter status menyaring siswa aktif atau nonaktif', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->siswa()->create(['name' => 'Siswa Aktif']);
    User::factory()->siswa()->create(['name' => 'Siswa Nonaktif', 'is_active' => false]);

    $this->actingAs($admin)
        ->get('/admin/pengguna?status=aktif')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pengguna.data', 1)
            ->where('pengguna.data.0.name', 'Siswa Aktif')
        );

    $this->actingAs($admin)
        ->get('/admin/pengguna?status=nonaktif')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pengguna.data', 1)
            ->where('pengguna.data.0.name', 'Siswa Nonaktif')
        );
});

test('query tab tidak valid jatuh ke tab siswa', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/pengguna?tab=admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'siswa'));
});
