<?php

use App\Models\JadwalPelajaran;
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

test('admin dapat menambahkan siswa baru', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/pengguna', [
        'role' => 'siswa',
        'name' => 'Citra Dewi',
        'nis' => '20250099',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect();

    $this->assertDatabaseHas('users', [
        'name' => 'Citra Dewi',
        'nis' => '20250099',
        'role' => 'siswa',
        'is_active' => true,
    ]);
});

test('admin dapat menambahkan guru baru dengan tanda wali kelas', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/pengguna', [
        'role' => 'guru',
        'name' => 'Rina Marlina',
        'nip' => '199000001',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'is_wali_kelas' => '1',
    ])->assertRedirect();

    $this->assertDatabaseHas('users', [
        'name' => 'Rina Marlina',
        'nip' => '199000001',
        'role' => 'guru',
        'is_wali_kelas' => true,
    ]);
});

test('nis duplikat ditolak saat menambah siswa', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->siswa()->create(['nis' => '20250055']);

    $this->actingAs($admin)->from('/admin/pengguna')->post('/admin/pengguna', [
        'role' => 'siswa',
        'name' => 'Siswa Baru',
        'nis' => '20250055',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect('/admin/pengguna')->assertSessionHasErrors('nis');

    $this->assertDatabaseMissing('users', ['name' => 'Siswa Baru']);
});

test('nip duplikat ditolak saat menambah guru', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->guru()->create(['nip' => '199000002']);

    $this->actingAs($admin)->post('/admin/pengguna', [
        'role' => 'guru',
        'name' => 'Guru Baru',
        'nip' => '199000002',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('nip');

    $this->assertDatabaseMissing('users', ['name' => 'Guru Baru']);
});

test('edit siswa boleh mempertahankan nis miliknya sendiri', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create(['name' => 'Nama Lama']);

    $this->actingAs($admin)->put("/admin/pengguna/{$siswa->id}", [
        'name' => 'Nama Baru',
        'nis' => $siswa->nis,
    ])->assertRedirect();

    $this->assertDatabaseHas('users', ['id' => $siswa->id, 'name' => 'Nama Baru', 'nis' => $siswa->nis]);
});

test('edit siswa dengan nis milik pengguna lain ditolak', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();
    User::factory()->siswa()->create(['nis' => '20250077']);

    $this->actingAs($admin)->put("/admin/pengguna/{$siswa->id}", [
        'name' => $siswa->name,
        'nis' => '20250077',
    ])->assertSessionHasErrors('nis');
});

test('status wali kelas guru bisa diubah lewat edit', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create(['is_wali_kelas' => false]);

    $this->actingAs($admin)->put("/admin/pengguna/{$guru->id}", [
        'name' => $guru->name,
        'nip' => $guru->nip,
        'is_wali_kelas' => '1',
    ])->assertRedirect();

    expect($guru->fresh()->is_wali_kelas)->toBeTrue();
});

test('admin dapat menonaktifkan dan mengaktifkan kembali pengguna', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($admin)->patch("/admin/pengguna/{$siswa->id}/aktif")->assertRedirect();
    expect($siswa->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->patch("/admin/pengguna/{$siswa->id}/aktif")->assertRedirect();
    expect($siswa->fresh()->is_active)->toBeTrue();
});

test('admin tidak bisa menonaktifkan akunnya sendiri', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->patch("/admin/pengguna/{$admin->id}/aktif")->assertSessionHasErrors('aktivasi');

    expect($admin->fresh()->is_active)->toBeTrue();
});

test('admin dapat mereset password siswa dan siswa bisa login dengan sandi baru', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create(['password_changed_at' => null]);

    $this->actingAs($admin)->patch("/admin/pengguna/{$siswa->id}/reset-password", [
        'password' => 'SandiBaru123',
        'password_confirmation' => 'SandiBaru123',
    ])->assertRedirect();

    auth()->logout();

    $this->post(route('login'), [
        'login' => $siswa->nis,
        'password' => 'SandiBaru123',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect($siswa->fresh()->password_changed_at)->not->toBeNull();
});

test('reset password gagal tanpa konfirmasi yang cocok', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($admin)->patch("/admin/pengguna/{$siswa->id}/reset-password", [
        'password' => 'SandiBaru123',
        'password_confirmation' => 'Salah',
    ])->assertSessionHasErrors('password');
});

test('guru yang masih memiliki jadwal tidak bisa dinonaktifkan', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create();
    JadwalPelajaran::factory()->create(['guru_id' => $guru->id]);

    $this->actingAs($admin)
        ->patch(route('admin.pengguna.toggle-active', $guru))
        ->assertSessionHasErrors('aktivasi');

    expect($guru->refresh()->is_active)->toBeTrue();
});
