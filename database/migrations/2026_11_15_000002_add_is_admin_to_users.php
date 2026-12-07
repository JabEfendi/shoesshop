<?php

/**
 * database/migrations/2026_11_15_000002_add_is_admin_to_users.php
 * Menambah kolom is_admin pada tabel users sebagai penanda akun admin.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi penambahan flag admin pada akun pengguna.
 */
return new class extends Migration
{
    /**
     * Menambah kolom is_admin (default false) pada tabel users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });
    }

    /**
     * Menghapus kolom is_admin dari tabel users.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
