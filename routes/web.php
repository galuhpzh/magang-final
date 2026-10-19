<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->get('dashboard', function (Request $request) {
    return redirect()->to($request->user()->homeUrl());
})->name('dashboard');

Route::middleware(['auth', 'role:siswa'])->group(function () {
    Route::inertia('siswa/absen', 'siswa/Absen')->name('siswa.absen');
});

Route::middleware(['auth', 'role:guru'])->group(function () {
    Route::inertia('guru/scan', 'guru/Scan')->name('guru.scan');
});

Route::middleware(['auth', 'role:admin,superadmin'])->group(function () {
    Route::inertia('admin/pengguna', 'admin/Pengguna')->name('admin.pengguna');
});

require __DIR__.'/settings.php';
