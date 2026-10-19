<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom identitas & role ke users (PRD.md §7).
     *
     * Migrasi baru, tidak mengedit migrasi bawaan starter kit.
     * email diubah jadi nullable karena login memakai NIS/NIP (Phase 1a).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nis', 20)->nullable()->unique()->after('email');
            $table->string('nip', 20)->nullable()->unique()->after('nis');
            $table->enum('role', ['superadmin', 'admin', 'guru', 'siswa'])
                ->default('siswa')
                ->after('nip');
            $table->boolean('is_wali_kelas')->default(false)->after('role');
            $table->boolean('is_active')->default(true)->after('is_wali_kelas');
            $table->string('email', 150)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 150)->nullable(false)->change();
            $table->dropUnique(['nis']);
            $table->dropUnique(['nip']);
            $table->dropColumn(['nis', 'nip', 'role', 'is_wali_kelas', 'is_active']);
        });
    }
};
