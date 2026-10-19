<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('user can login using NIS', function () {
    $user = User::factory()->siswa()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->nis,
        'password' => 'password',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('user can login using NIP', function () {
    $user = User::factory()->admin()->create();

    $response = $this->post(route('login.store'), [
        'login' => $user->nip,
        'password' => 'password',
    ]);

    $response->assertSessionHasNoErrors();
    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('login fails with uniform message when password is wrong', function () {
    $user = User::factory()->siswa()->create();

    $response = $this->from(route('login'))->post(route('login.store'), [
        'login' => $user->nis,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'login' => 'NIS/NIP atau kata sandi salah.',
    ]);
});

test('login fails with the same uniform message when identifier is unknown', function () {
    $user = User::factory()->siswa()->create();

    $response = $this->from(route('login'))->post(route('login.store'), [
        'login' => '999999999999',
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'login' => 'NIS/NIP atau kata sandi salah.',
    ]);
});

test('inactive user cannot login and gets the same uniform message', function () {
    $user = User::factory()->siswa()->create(['is_active' => false]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'login' => $user->nis,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors([
        'login' => 'NIS/NIP atau kata sandi salah.',
    ]);
});

test('users can logout', function () {
    $user = User::factory()->siswa()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('after login users are redirected to their role home', function () {
    $kasus = [
        [User::factory()->siswa(), '/siswa/absen'],
        [User::factory()->guru(), '/guru/scan'],
        [User::factory()->admin(), '/admin/pengguna'],
        [User::factory()->superadmin(), '/admin/pengguna'],
    ];

    foreach ($kasus as [$pembuat, $tujuan]) {
        $user = $pembuat->create();

        $this->post(route('login.store'), [
            'login' => $user->nis ?? $user->nip,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertRedirect($tujuan);

        $this->post(route('logout'));
    }
});

test('users are rate limited', function () {
    $user = User::factory()->siswa()->create();

    $response = null;

    for ($attempt = 0; $attempt < 6; $attempt++) {
        $response = $this->post(route('login.store'), [
            'login' => $user->nis,
            'password' => 'wrong-password',
        ]);

        if ($response->status() === 429) {
            break;
        }
    }

    $response->assertTooManyRequests();
});
