<?php

use App\Models\JadwalPelajaran;
use App\Models\MataPelajaran;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin melihat halaman mata pelajaran dengan daftar pengampu', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create(['name' => 'Pak Budi']);
    $mapel = MataPelajaran::factory()->create(['nama' => 'Informatika', 'kode' => 'INF']);
    $mapel->pengampu()->attach($guru->id);

    $this->actingAs($admin)
        ->get('/admin/mata-pelajaran')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/MataPelajaran')
            ->has('mapel', 1)
            ->where('mapel.0.nama', 'Informatika')
            ->where('mapel.0.pengampu.0.name', 'Pak Budi')
            ->has('pilihan.guru')
        );
});

test('admin menambah dan mengedit mata pelajaran', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/admin/mata-pelajaran', [
        'kode' => 'PWP',
        'nama' => 'Pemrograman Web dan Perangkat Bergerak',
    ])->assertRedirect(route('admin.mata-pelajaran'));

    $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'PWP']);

    $mapel = MataPelajaran::where('kode', 'PWP')->firstOrFail();

    $this->actingAs($admin)->put("/admin/mata-pelajaran/{$mapel->id}", [
        'kode' => 'PWP',
        'nama' => 'Pemrograman Web',
    ]);

    $this->assertDatabaseHas('mata_pelajaran', [
        'id' => $mapel->id,
        'nama' => 'Pemrograman Web',
    ]);
});

test('kode mata pelajaran wajib dan unik', function () {
    $admin = User::factory()->admin()->create();
    MataPelajaran::factory()->create(['kode' => 'MTK']);

    $this->actingAs($admin)
        ->post('/admin/mata-pelajaran', [])
        ->assertSessionHasErrors(['kode', 'nama']);

    $this->actingAs($admin)->post('/admin/mata-pelajaran', [
        'kode' => 'MTK',
        'nama' => 'Matematika',
    ])->assertSessionHasErrors('kode');
});

test('mata pelajaran tanpa jadwal dapat dihapus beserta penugasan pengampu', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create();
    $mapel = MataPelajaran::factory()->create();
    $mapel->pengampu()->attach($guru->id);

    $this->actingAs($admin)
        ->delete("/admin/mata-pelajaran/{$mapel->id}")
        ->assertRedirect(route('admin.mata-pelajaran'));

    $this->assertDatabaseMissing('mata_pelajaran', ['id' => $mapel->id]);
    $this->assertDatabaseMissing('guru_mapel', ['mapel_id' => $mapel->id]);
});

test('mata pelajaran yang masih dipakai jadwal tidak bisa dihapus', function () {
    $admin = User::factory()->admin()->create();
    $mapel = MataPelajaran::factory()->create();
    JadwalPelajaran::factory()->create(['mapel_id' => $mapel->id]);

    $this->actingAs($admin)
        ->delete("/admin/mata-pelajaran/{$mapel->id}")
        ->assertSessionHasErrors('hapus');

    $this->assertDatabaseHas('mata_pelajaran', ['id' => $mapel->id]);
});

test('admin mengatur guru pengampu dengan multi-select', function () {
    $admin = User::factory()->admin()->create();
    $guruLama = User::factory()->guru()->create();
    $guruBaru = User::factory()->guru()->create();
    $mapel = MataPelajaran::factory()->create();
    $mapel->pengampu()->attach($guruLama->id);

    $this->actingAs($admin)
        ->patch("/admin/mata-pelajaran/{$mapel->id}/pengampu", ['guru_ids' => [$guruBaru->id]])
        ->assertRedirect(route('admin.mata-pelajaran'));

    $this->assertDatabaseMissing('guru_mapel', [
        'mapel_id' => $mapel->id,
        'guru_id' => $guruLama->id,
    ]);
    $this->assertDatabaseHas('guru_mapel', [
        'mapel_id' => $mapel->id,
        'guru_id' => $guruBaru->id,
    ]);
});

test('pengampu yang masih memiliki jadwal pada mapel tersebut tidak bisa dicabut', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create();
    $mapel = MataPelajaran::factory()->create();
    $mapel->pengampu()->attach($guru->id);
    JadwalPelajaran::factory()->create([
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
    ]);

    $this->actingAs($admin)
        ->patch("/admin/mata-pelajaran/{$mapel->id}/pengampu", ['guru_ids' => []])
        ->assertSessionHasErrors('guru_ids');

    $this->assertDatabaseHas('guru_mapel', [
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
    ]);
});

test('pengampu dengan jadwal di mapel lain tetap boleh dicabut', function () {
    $admin = User::factory()->admin()->create();
    $guru = User::factory()->guru()->create();
    $mapel = MataPelajaran::factory()->create();
    $mapelLain = MataPelajaran::factory()->create();
    $mapel->pengampu()->attach($guru->id);
    JadwalPelajaran::factory()->create([
        'mapel_id' => $mapelLain->id,
        'guru_id' => $guru->id,
    ]);

    $this->actingAs($admin)
        ->patch("/admin/mata-pelajaran/{$mapel->id}/pengampu", ['guru_ids' => []])
        ->assertRedirect(route('admin.mata-pelajaran'));

    $this->assertDatabaseMissing('guru_mapel', [
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
    ]);
});

test('daftar guru pengampu hanya boleh berisi guru', function () {
    $admin = User::factory()->admin()->create();
    $siswa = User::factory()->siswa()->create();
    $mapel = MataPelajaran::factory()->create();

    $this->actingAs($admin)
        ->patch("/admin/mata-pelajaran/{$mapel->id}/pengampu", ['guru_ids' => [$siswa->id]])
        ->assertSessionHasErrors('guru_ids.0');
});
