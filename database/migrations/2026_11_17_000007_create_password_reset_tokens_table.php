<?php

/**
 * database/migrations/2026_11_17_000007_create_password_reset_tokens_table.php
 * Membuat tabel password_reset_tokens untuk token reset password per email.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel token reset password.
 */
return new class extends Migration
{
    /**
     * Membuat tabel password_reset_tokens dengan email sebagai primary key.
     */
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Menghapus tabel password_reset_tokens.
     */
    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
