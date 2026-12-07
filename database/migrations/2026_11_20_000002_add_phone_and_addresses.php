<?php

/**
 * database/migrations/2026_11_20_000002_add_phone_and_addresses.php
 * Menambah kolom phone di users serta membuat tabel addresses (alamat pengiriman).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi kontak & alamat: telepon user dan tabel alamat pengiriman.
 */
return new class extends Migration
{
    /**
     * Menambah kolom phone pada users lalu membuat tabel alamat addresses.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40)->nullable();
            $table->string('recipient_name', 100);
            $table->string('phone', 30);
            $table->text('address');
            $table->string('city', 100);
            $table->string('postal_code', 5);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'is_default']);
        });
    }

    /**
     * Menghapus tabel addresses lalu menghapus kolom phone dari users.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
