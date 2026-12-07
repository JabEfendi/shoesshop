<?php

/**
 * database/migrations/2026_11_17_000005_add_weight_to_products_table.php
 * Menambah kolom weight_grams pada products untuk perhitungan ongkir.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi penambahan berat produk untuk kalkulasi pengiriman.
 */
return new class extends Migration
{
    /**
     * Menambah kolom weight_grams (default 1200) pada tabel products.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('weight_grams')->default(1200)->after('base_price');
        });
    }

    /**
     * Menghapus kolom weight_grams dari tabel products.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('weight_grams');
        });
    }
};
