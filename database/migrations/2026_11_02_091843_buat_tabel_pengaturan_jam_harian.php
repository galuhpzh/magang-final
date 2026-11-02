<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jam operasional sekolah per hari.
     */
    public function up(): void
    {
        Schema::create('pengaturan_jam_harian', function (Blueprint $table) {
            $table->id();
            $table->string('hari', 10)->unique();
            $table->time('jam_masuk');
            $table->time('jam_pulang');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_jam_harian');
    }
};
