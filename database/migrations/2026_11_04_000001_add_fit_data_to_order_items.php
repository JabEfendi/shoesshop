<?php

/**
 * database/migrations/2026_11_04_000001_add_fit_data_to_order_items.php
 * Menambah kolom design_signature pada order_items sebagai penanda desain.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi penambahan kolom penanda desain pada item pesanan.
 */
return new class extends Migration
{
    /**
     * Menambah kolom design_signature berindeks pada order_items.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('design_signature')->nullable()->index()->after('model_slug');
        });
    }

    /**
     * Menghapus kolom design_signature dari order_items.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('design_signature');
        });
    }
};
