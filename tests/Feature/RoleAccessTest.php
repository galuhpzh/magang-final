<?php

use App\Models\User;

test('guest is redirected to login when accessing a role page', function () {
    $this->get('/siswa/absen')->assertRedirect(route('login'));
    $this->get('/siswa/rekap')->assertRedirect(route('login'));
    $this->get('/guru/scan')->assertRedirect(route('login'));
    $this->get('/admin/pengguna')->assertRedirect(route('login'));
});

test('siswa can access own page and is denied other role pages', function () {
    $user = User::factory()->siswa()->create();

    $this->actingAs($user)->get('/siswa/absen')->assertOk();
    $this->actingAs($user)->get('/siswa/rekap')->assertOk();
    $this->actingAs($user)->get('/guru/scan')->assertForbidden();
    $this->actingAs($user)->get('/guru/rekap')->assertForbidden();
    $this->actingAs($user)->get('/admin/pengguna')->assertForbidden();
});

test('guru can access own page and is denied other role pages', function () {
    $user = User::factory()->guru()->create();

    $this->actingAs($user)->get('/guru/scan')->assertOk();
    $this->actingAs($user)->get('/guru/rekap')->assertOk();
    $this->actingAs($user)->get('/siswa/absen')->assertForbidden();
    $this->actingAs($user)->get('/admin/pengguna')->assertForbidden();
    $this->actingAs($user)->get('/admin/kelas')->assertForbidden();
    $this->actingAs($user)->get('/admin/mata-pelajaran')->assertForbidden();
    $this->actingAs($user)->get('/admin/jadwal')->assertForbidden();
    $this->actingAs($user)->get('/admin/operasional')->assertForbidden();
});

test('admin can access admin page and is denied other role pages', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)->get('/admin/pengguna')->assertOk();
    $this->actingAs($user)->get('/admin/kelas')->assertOk();
    $this->actingAs($user)->get('/admin/mata-pelajaran')->assertOk();
    $this->actingAs($user)->get('/admin/jadwal')->assertOk();
    $this->actingAs($user)->get('/admin/operasional')->assertOk();
    $this->actingAs($user)->get('/siswa/absen')->assertForbidden();
    $this->actingAs($user)->get('/siswa/rekap')->assertForbidden();
    $this->actingAs($user)->get('/guru/scan')->assertForbidden();
    $this->actingAs($user)->get('/guru/rekap')->assertForbidden();
});

test('superadmin can access admin page', function () {
    $user = User::factory()->superadmin()->create();

    $this->actingAs($user)->get('/admin/pengguna')->assertOk();
});

test('logged in user visiting login page is redirected to role home', function () {
    $user = User::factory()->siswa()->create();

    $this->actingAs($user)->get(route('login'))->assertRedirect('/siswa/absen');
});
