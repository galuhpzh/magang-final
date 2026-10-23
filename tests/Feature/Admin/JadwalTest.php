<?php

use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('admin melihat grid jadwal untuk kelas pertama secara default', function () {
    $admin = User::factory()->admin()->create();
    $kelasA = Kelas::factory()->create(['nama' => 'X TKJ 1']);
    $kelasB = Kelas::factory()->create(['nama' => 'XI TKJ 2']);
    JadwalPelajaran::factory()->create(['kelas_id' => $kelasA->id, 'hari' => 'senin']);
    JadwalPelajaran::factory()->create(['kelas_id' => $kelasA->id, 'hari' => 'selasa']);
    JadwalPelajaran::factory()->create(['kelas_id' => $kelasB->id]);

    $this->actingAs($admin)
        ->get('/admin/jadwal')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Jadwal')
            ->where('filters.kelas', $kelasA->id)
            ->has('kelas', 2)
            ->has('jadwal', 2)
            ->has('jadwal.0.mapel.nama')
            ->has('jadwal.0.guru.name')
        );
});

test('grid jadwal mengikuti kelas yang dipilih lewat query string', function () {
    $admin = User::factory()->admin()->create();
    $kelasA = Kelas::factory()->create();
    $kelasB = Kelas::factory()->create();
    JadwalPelajaran::factory()->create(['kelas_id' => $kelasB->id]);

    $this->actingAs($admin)
        ->get('/admin/jadwal?kelas='.$kelasB->id)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.kelas', $kelasB->id)
            ->has('jadwal', 1)
        );
});

test('admin menambah slot jadwal valid', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create();
    $guru->mataPelajaranDiampu()->attach($mapel->id);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ])
        ->assertRedirect(route('admin.jadwal', ['kelas' => $kelas->id]));

    $this->assertDatabaseHas('jadwal_pelajaran', [
        'kelas_id' => $kelas->id,
        'mapel_id' => $mapel->id,
        'guru_id' => $guru->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
    ]);
});

test('guru yang bukan pengampu mapel tidak bisa dipilih untuk jadwal mapel tersebut', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create();

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ])
        ->assertSessionHasErrors('guru_id');

    $this->assertDatabaseCount('jadwal_pelajaran', 0);
});

test('guru dengan status bukan guru ditolak untuk slot jadwal', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $mapel = MataPelajaran::factory()->create();
    $siswa = User::factory()->siswa()->create();
    $mapel->pengampu()->attach($siswa->id);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $siswa->id,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ])
        ->assertSessionHasErrors('guru_id');
});

test('jam selesai wajib setelah jam mulai', function () {
    $admin = User::factory()->admin()->create();
    $kelas = Kelas::factory()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create();
    $guru->mataPelajaranDiampu()->attach($mapel->id);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:45',
            'jam_selesai' => '07:00',
        ])
        ->assertSessionHasErrors('jam_selesai');
});

test('kelas tidak bisa punya dua jadwal dengan jam mulai yang sama pada hari yang sama', function () {
    $admin = User::factory()->admin()->create();
    $jadwal = JadwalPelajaran::factory()->create([
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
    ]);
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create();
    $guru->mataPelajaranDiampu()->attach($mapel->id);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $jadwal->kelas_id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ])
        ->assertSessionHasErrors('jam_mulai');
});

test('admin mengedit dan menghapus slot jadwal', function () {
    $admin = User::factory()->admin()->create();
    $jadwal = JadwalPelajaran::factory()->create([
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
    ]);
    $jadwal->mapel->pengampu()->attach($jadwal->guru_id);
    $mapelBaru = MataPelajaran::factory()->create();
    $guruBaru = User::factory()->guru()->create();
    $guruBaru->mataPelajaranDiampu()->attach($mapelBaru->id);

    $this->actingAs($admin)
        ->put("/admin/jadwal/{$jadwal->id}", [
            'kelas_id' => $jadwal->kelas_id,
            'mapel_id' => $mapelBaru->id,
            'guru_id' => $guruBaru->id,
            'hari' => 'selasa',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ])
        ->assertRedirect(route('admin.jadwal', ['kelas' => $jadwal->kelas_id]));

    $this->assertDatabaseHas('jadwal_pelajaran', [
        'id' => $jadwal->id,
        'mapel_id' => $mapelBaru->id,
        'hari' => 'selasa',
    ]);

    $this->actingAs($admin)
        ->delete("/admin/jadwal/{$jadwal->id}")
        ->assertRedirect(route('admin.jadwal', ['kelas' => $jadwal->kelas_id]));

    $this->assertDatabaseMissing('jadwal_pelajaran', ['id' => $jadwal->id]);
});

test('edit slot tetap boleh mempertahankan jam mulainya sendiri', function () {
    $admin = User::factory()->admin()->create();
    $jadwal = JadwalPelajaran::factory()->create([
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
    ]);
    $jadwal->mapel->pengampu()->attach($jadwal->guru_id);

    $this->actingAs($admin)
        ->put("/admin/jadwal/{$jadwal->id}", [
            'kelas_id' => $jadwal->kelas_id,
            'mapel_id' => $jadwal->mapel_id,
            'guru_id' => $jadwal->guru_id,
            'hari' => 'senin',
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:30',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('jadwal_pelajaran', [
        'id' => $jadwal->id,
        'jam_selesai' => '08:30:00',
    ]);
});

test('slot baru bentrok dengan jadwal kelas pada jam beririsan', function () {
    $admin = User::factory()->admin()->create();
    $mapel = MataPelajaran::factory()->create(['nama' => 'Matematika']);
    $guru = User::factory()->guru()->create();
    $guru->mataPelajaranDiampu()->attach($mapel->id);
    $kelas = Kelas::factory()->create();
    JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
        'mapel_id' => $mapel->id,
        'guru_id' => User::factory()->guru()->create()->id,
    ]);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:10',
        ])
        ->assertSessionHasErrors('bentrok');

    $pesan = session('errors')->first('bentrok');
    expect($pesan)->toContain('Bentrok dengan jadwal kelas')
        ->and($pesan)->toContain('Matematika');
});

test('slot baru bentrok dengan jadwal guru di kelas lain', function () {
    $admin = User::factory()->admin()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create(['name' => 'Pak Budi']);
    $guru->mataPelajaranDiampu()->attach($mapel->id);
    JadwalPelajaran::factory()->create([
        'kelas_id' => Kelas::factory()->create()->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
        'guru_id' => $guru->id,
        'mapel_id' => $mapel->id,
    ]);
    $kelasBaru = Kelas::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelasBaru->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:10',
        ])
        ->assertSessionHasErrors('bentrok');

    $pesan = session('errors')->first('bentrok');
    expect($pesan)->toContain('Bentrok dengan jadwal guru Pak Budi');
});

test('slot yang jamnya berurutan tidak dianggap bentrok', function () {
    $admin = User::factory()->admin()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create();
    $guru->mataPelajaranDiampu()->attach($mapel->id);
    $kelas = Kelas::factory()->create();
    JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
        'guru_id' => User::factory()->guru()->create()->id,
    ]);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:45',
            'jam_selesai' => '08:30',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('jadwal_pelajaran', [
        'kelas_id' => $kelas->id,
        'jam_mulai' => '07:45:00',
    ]);
});

test('bentrok hanya dihitung pada hari yang sama', function () {
    $admin = User::factory()->admin()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create();
    $guru->mataPelajaranDiampu()->attach($mapel->id);
    $kelas = Kelas::factory()->create();
    JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
        'guru_id' => User::factory()->guru()->create()->id,
    ]);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'selasa',
            'jam_mulai' => '07:00',
            'jam_selesai' => '07:45',
        ])
        ->assertSessionHasNoErrors();
});

test('konflik kelas dan guru sekaligus disebutkan keduanya dalam pesan', function () {
    $admin = User::factory()->admin()->create();
    $mapel = MataPelajaran::factory()->create();
    $guru = User::factory()->guru()->create(['name' => 'Pak Budi']);
    $guru->mataPelajaranDiampu()->attach($mapel->id);
    $kelas = Kelas::factory()->create();
    JadwalPelajaran::factory()->create([
        'kelas_id' => $kelas->id,
        'hari' => 'senin',
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '07:45:00',
        'mapel_id' => $mapel->id,
        'guru_id' => User::factory()->guru()->create()->id,
    ]);
    JadwalPelajaran::factory()->create([
        'kelas_id' => Kelas::factory()->create()->id,
        'hari' => 'senin',
        'jam_mulai' => '07:30:00',
        'jam_selesai' => '08:10:00',
        'guru_id' => $guru->id,
        'mapel_id' => $mapel->id,
    ]);

    $this->actingAs($admin)
        ->post('/admin/jadwal', [
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:10',
        ])
        ->assertSessionHasErrors('bentrok');

    $pesan = session('errors')->first('bentrok');
    expect($pesan)->toContain('Bentrok dengan jadwal kelas')
        ->and($pesan)->toContain('Bentrok dengan jadwal guru Pak Budi');
});
