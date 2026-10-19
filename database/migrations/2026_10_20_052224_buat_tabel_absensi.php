<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Absensi siswa (PRD.md §7).
     *
     * - unique (siswa_id, jadwal_id, tanggal): cegah duplikat presensi per
     *   siswa per sesi mapel per hari — dicegah di level database,
     *   bukan hanya cek di kode.
     */
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users');
            $table->foreignId('jadwal_id')->constrained('jadwal_pelajaran');
            $table->date('tanggal');
            $table->enum('status', ['hadir', 'terlambat', 'izin', 'sakit', 'alpa']);
            $table->string('keterangan')->nullable();
            $table->enum('metode', ['qr', 'manual'])->default('qr');
            $table->timestamp('waktu_scan')->nullable();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['siswa_id', 'jadwal_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
