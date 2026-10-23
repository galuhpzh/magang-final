<?php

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
