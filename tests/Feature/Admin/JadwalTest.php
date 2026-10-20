<?php

use App\Models\JadwalPelajaran;
use App\Models\Kelas;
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
