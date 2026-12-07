<?php

/**
 * database/migrations/2026_11_04_000002_create_designs_table.php
 * Membuat tabel designs (katalog desain unik) dan menautkannya ke order_items via design_id.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pembuatan tabel desain dan relasinya ke item pesanan.
 */
return new class extends Migration
{
    /**
     * Membuat tabel designs lalu menambah foreign key design_id di order_items.
     */
    public function up(): void
    {
        Schema::create('designs', function (Blueprint $table) {
            $table->id();
            $table->string('signature')->unique();
            $table->string('model_slug');
            $table->json('configuration');
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('design_id')->nullable()->after('design_signature')->constrained('designs')->nullOnDelete();
        });
    }

    /**
     * Menghapus kolom design_id di order_items lalu menghapus tabel designs.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('design_id');
        });
        Schema::dropIfExists('designs');
    }
};
