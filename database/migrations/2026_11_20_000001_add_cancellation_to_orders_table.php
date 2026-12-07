<?php

/**
 * database/migrations/2026_11_20_000001_add_cancellation_to_orders_table.php
 * Menambah kolom cancelled_at dan cancel_reason pada orders untuk pembatalan.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi penambahan kolom pembatalan pada pesanan.
 */
return new class extends Migration
{
    /**
     * Menambah kolom cancelled_at dan cancel_reason pada orders.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');
            $table->string('cancel_reason')->nullable()->after('cancelled_at');
        });
    }

    /**
     * Menghapus kolom cancelled_at dan cancel_reason dari orders.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
        });
    }
};
