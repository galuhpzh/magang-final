<?php

use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\JurusanController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\OperasionalController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Guru\KelolaSiswaController;
use App\Http\Controllers\Guru\RekapController as GuruRekapController;
use App\Http\Controllers\Guru\ScanController;
use App\Http\Controllers\Siswa\AbsenController;
use App\Http\Controllers\Siswa\RekapController as SiswaRekapController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->user() === null
        ? redirect()->route('login')
        : redirect()->to($request->user()->homeUrl());
})->name('home');

Route::middleware(['auth'])->get('dashboard', function (Request $request) {
    return redirect()->to($request->user()->homeUrl());
})->name('dashboard');

Route::middleware(['auth', 'role:siswa'])->group(function () {
    Route::get('siswa/absen', [AbsenController::class, 'index'])->name('siswa.absen');
    Route::post('siswa/absen/token', [AbsenController::class, 'storeToken'])->name('siswa.absen.token');
    Route::get('siswa/absen/status/{jadwal}', [AbsenController::class, 'status'])->name('siswa.absen.status');

    Route::get('siswa/rekap', [SiswaRekapController::class, 'index'])->name('siswa.rekap');
});

Route::middleware(['auth', 'role:guru'])->group(function () {
    Route::get('guru/scan', [ScanController::class, 'index'])->name('guru.scan');
    Route::post('guru/scan', [ScanController::class, 'store'])->name('guru.scan.store');

    Route::get('guru/siswa', [KelolaSiswaController::class, 'index'])->name('guru.siswa');
    Route::patch('guru/siswa/{jadwal}/{siswa}', [KelolaSiswaController::class, 'update'])->name('guru.siswa.update');

    Route::get('guru/rekap', [GuruRekapController::class, 'index'])->name('guru.rekap');
});

Route::middleware(['auth', 'role:admin,superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna');
    Route::post('pengguna', [PenggunaController::class, 'store'])->name('pengguna.store');
    Route::put('pengguna/{user}', [PenggunaController::class, 'update'])->name('pengguna.update');
    Route::patch('pengguna/{user}/aktif', [PenggunaController::class, 'toggleActive'])->name('pengguna.toggle-active');
    Route::patch('pengguna/{user}/reset-password', [PenggunaController::class, 'resetPassword'])->name('pengguna.reset-password');

    Route::get('kelas', [KelasController::class, 'index'])->name('kelas');
    Route::post('kelas', [KelasController::class, 'store'])->name('kelas.store');
    Route::put('kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
    Route::delete('kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
    Route::post('kelas/{kelas}/anggota', [KelasController::class, 'storeAnggota'])->name('kelas.anggota.store');
    Route::delete('kelas/{kelas}/anggota/{anggota}', [KelasController::class, 'destroyAnggota'])->name('kelas.anggota.destroy');

    Route::post('jurusan', [JurusanController::class, 'store'])->name('jurusan.store');
    Route::put('jurusan/{jurusan}', [JurusanController::class, 'update'])->name('jurusan.update');
    Route::delete('jurusan/{jurusan}', [JurusanController::class, 'destroy'])->name('jurusan.destroy');

    Route::get('mata-pelajaran', [MataPelajaranController::class, 'index'])->name('mata-pelajaran');
    Route::post('mata-pelajaran', [MataPelajaranController::class, 'store'])->name('mata-pelajaran.store');
    Route::put('mata-pelajaran/{mapel}', [MataPelajaranController::class, 'update'])->name('mata-pelajaran.update');
    Route::delete('mata-pelajaran/{mapel}', [MataPelajaranController::class, 'destroy'])->name('mata-pelajaran.destroy');
    Route::patch('mata-pelajaran/{mapel}/pengampu', [MataPelajaranController::class, 'syncPengampu'])->name('mata-pelajaran.pengampu');

    Route::get('jadwal', [JadwalController::class, 'index'])->name('jadwal');
    Route::post('jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
    Route::put('jadwal/{jadwal}', [JadwalController::class, 'update'])->name('jadwal.update');
    Route::delete('jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');

    Route::get('operasional', [OperasionalController::class, 'index'])->name('operasional');
    Route::put('operasional/pengaturan', [OperasionalController::class, 'updatePengaturan'])->name('operasional.pengaturan');
    Route::put('operasional/jam-harian/{hari}', [OperasionalController::class, 'updateJamHarian'])->name('operasional.jam-harian');
    Route::put('operasional/jam-kelas/{kelas}', [OperasionalController::class, 'updateJamKelas'])->name('operasional.jam-kelas');
    Route::post('operasional/libur', [OperasionalController::class, 'storeLibur'])->name('operasional.libur.store');
    Route::delete('operasional/libur/{libur}', [OperasionalController::class, 'destroyLibur'])->name('operasional.libur.destroy');
    Route::post('operasional/dispensasi', [OperasionalController::class, 'storeDispensasi'])->name('operasional.dispensasi.store');
    Route::delete('operasional/dispensasi/{dispensasi}', [OperasionalController::class, 'destroyDispensasi'])->name('operasional.dispensasi.destroy');
});

require __DIR__.'/settings.php';
