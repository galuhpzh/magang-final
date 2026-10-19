<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dispensasi jadwal pulang (PRD.md §7): diinput admin sebelum tanggal
     * berlaku. kelas_id null = berlaku untuk semua kelas.
     */
    public function up(): void
    {
        Schema::create('dispensasi_jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas');
            $table->date('tanggal');
            $table->time('jam_pulang_pengganti');
            $table->string('keterangan');
            $table->foreignId('dibuat_oleh')->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispensasi_jadwal');
    }
};
