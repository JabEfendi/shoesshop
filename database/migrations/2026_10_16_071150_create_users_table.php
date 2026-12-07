<?php

/**
 * database/migrations/2026_10_16_071150_create_users_table.php
 * Membuat tabel users untuk akun pengguna (nama, email, password, verifikasi).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel akun pengguna.
 */
return new class extends Migration
{
    /**
     * Membuat tabel users dengan identitas, email unik, dan token remember.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel users.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
