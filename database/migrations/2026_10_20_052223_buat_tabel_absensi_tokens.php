<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Token QR absensi (PRD.md §7): acak, berlaku 60 detik, sekali pakai,
     * terikat siswa + jadwal + tanggal, tidak memuat data pribadi.
     */
    public function up(): void
    {
        Schema::create('absensi_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('users');
            $table->foreignId('jadwal_id')->constrained('jadwal_pelajaran');
            $table->string('token')->unique();
            $table->date('tanggal');
            $table->timestamp('expires_at');
            $table->boolean('is_used')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensi_tokens');
    }
};
