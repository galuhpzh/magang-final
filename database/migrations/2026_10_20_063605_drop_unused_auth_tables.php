<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabel milik fitur passkey dan reset password via email tidak dipakai
     * SIAKAD (lihat PRD §7 yang hanya memuat tabel data akademik).
     */
    public function up(): void
    {
        Schema::dropIfExists('passkeys');
        Schema::dropIfExists('password_reset_tokens');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('credential_id')->unique();
            $table->string('type');
            $table->binary('attestation_object');
            $table->binary('public_key');
            $table->bigInteger('counter');
            $table->string('alias')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
    }
};
