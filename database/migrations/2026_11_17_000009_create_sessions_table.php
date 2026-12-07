<?php

/**
 * database/migrations/2026_11_17_000009_create_sessions_table.php
 * Membuat tabel sessions untuk penyimpanan sesi pengguna di database.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel sesi pengguna.
 */
return new class extends Migration
{
    /**
     * Membuat tabel sessions untuk menyimpan payload sesi per id.
     */
    public function up(): void
    {
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Menghapus tabel sessions.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
