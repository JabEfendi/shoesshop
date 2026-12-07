<?php

/**
 * database/migrations/2026_11_17_000004_add_fit_snapshot_to_order_items_table.php
 * Menambah kolom fit, foot_photo_path, dan fit_notes pada order_items (data ukuran kaki).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi penambahan data ukuran kaki pada item pesanan.
 */
return new class extends Migration
{
    /**
     * Menambah kolom fit, foot_photo_path, dan fit_notes pada order_items.
     */
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->json('fit')->nullable()->after('configuration');
            $table->string('foot_photo_path')->nullable()->after('fit');
            $table->text('fit_notes')->nullable()->after('foot_photo_path');
        });
    }

    /**
     * Menghapus kolom fit, foot_photo_path, dan fit_notes dari order_items.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['fit', 'foot_photo_path', 'fit_notes']);
        });
    }
};
