<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel kelas (PRD.md §7).
     *
     * wali_kelas_id nullable — guru belum tentu ditugaskan saat kelas dibuat.
     * jam_masuk/pulang_default bertipe time sesuai PRD.
     */
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedTinyInteger('tingkat');
            $table->foreignId('jurusan_id')->constrained('jurusan');
            $table->foreignId('wali_kelas_id')->nullable()->constrained('users');
            $table->time('jam_masuk_default');
            $table->time('jam_pulang_default');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
