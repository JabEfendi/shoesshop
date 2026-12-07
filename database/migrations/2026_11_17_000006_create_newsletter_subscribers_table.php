<?php

/**
 * database/migrations/2026_11_17_000006_create_newsletter_subscribers_table.php
 * Membuat tabel newsletter_subscribers untuk pendaftar newsletter.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel pelanggan newsletter.
 */
return new class extends Migration
{
    /**
     * Membuat tabel newsletter_subscribers dengan email unik dan info pendaftar.
     */
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('source', 60)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel newsletter_subscribers.
     */
    public function down(): void
    {
        Schema::dropIfExists('newsletter_subscribers');
    }
};
