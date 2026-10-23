<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pengaturan operasional sekolah (ISSUE.md Phase 2e): tabel single-row
     * untuk jam masuk/pulang default global, dan kolom jam kelas menjadi
     * nullable (null = ikut default global).
     */
    public function up(): void
    {
        Schema::create('pengaturan_sekolah', function (Blueprint $table) {
            $table->id();
            $table->time('jam_masuk_default')->default('07:00:00');
            $table->time('jam_pulang_default')->default('16:00:00');
            $table->timestamps();
        });

        DB::table('pengaturan_sekolah')->insert([
            'jam_masuk_default' => '07:00:00',
            'jam_pulang_default' => '16:00:00',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('kelas', function (Blueprint $table) {
            $table->time('jam_masuk_default')->nullable()->change();
            $table->time('jam_pulang_default')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->time('jam_masuk_default')->nullable(false)->change();
            $table->time('jam_pulang_default')->nullable(false)->change();
        });

        Schema::dropIfExists('pengaturan_sekolah');
    }
};
