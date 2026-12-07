<?php

/**
 * database/migrations/2026_11_17_000003_create_payments_table.php
 * Membuat tabel payments untuk transaksi DP/pelunasan per pesanan.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel pembayaran per pesanan.
 */
return new class extends Migration
{
    /**
     * Membuat tabel payments beserta index gabungan untuk query status per pesanan.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // dp | settlement
            $table->string('provider', 30)->default('midtrans');
            $table->string('external_id')->unique();
            $table->string('status', 30)->default('pending'); // pending | paid | expired | failed | refunded
            $table->unsignedInteger('amount');
            $table->string('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('note')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'type', 'status']);
        });
    }

    /**
     * Menghapus tabel payments.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
