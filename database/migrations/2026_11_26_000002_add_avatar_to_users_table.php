<?php

/**
 * database/migrations/2026_11_26_000002_add_avatar_to_users_table.php
 * Menambah kolom avatar_path pada users untuk menyimpan path foto profil.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi penambahan kolom avatar pada akun pengguna.
 */
return new class extends Migration
{
    /**
     * Menambah kolom avatar_path (nullable) pada tabel users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable()->after('phone');
        });
    }

    /**
     * Menghapus kolom avatar_path dari tabel users.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_path');
        });
    }
};
