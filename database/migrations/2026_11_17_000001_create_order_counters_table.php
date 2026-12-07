<?php

/**
 * database/migrations/2026_11_17_000001_create_order_counters_table.php
 * Membuat tabel order_counters untuk penomoran pesanan harian (per tanggal).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel counter nomor pesanan harian.
 */
return new class extends Migration
{
    /**
     * Membuat tabel order_counters dengan date sebagai primary key.
     */
    public function up(): void
    {
        Schema::create('order_counters', function (Blueprint $table) {
            $table->date('date')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel order_counters.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_counters');
    }
};
