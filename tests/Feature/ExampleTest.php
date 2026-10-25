<?php

use App\Models\User;

test('halaman utama mengarahkan tamu ke login', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('halaman utama mengarahkan pengguna login ke halaman role-nya', function () {
    $kasus = [
        [User::factory()->siswa(), '/siswa/absen'],
        [User::factory()->guru(), '/guru/scan'],
        [User::factory()->admin(), '/admin/pengguna'],
        [User::factory()->superadmin(), '/admin/pengguna'],
    ];

    foreach ($kasus as [$pembuat, $tujuan]) {
        $this->actingAs($pembuat->create())
            ->get(route('home'))
            ->assertRedirect($tujuan);
    }
});
