<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pivot kelas ↔ siswa (PRD.md §7): satu siswa hanya satu kelas
     * per tahun ajaran.
     */
    public function up(): void
    {
        Schema::create('kelas_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas');
            $table->foreignId('siswa_id')->constrained('users');
            $table->string('tahun_ajaran', 9);
            $table->timestamps();

            $table->unique(['siswa_id', 'tahun_ajaran']);
            $table->index(['kelas_id', 'tahun_ajaran']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas_siswa');
    }
};
