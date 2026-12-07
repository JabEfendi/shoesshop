<?php

/**
 * database/migrations/2026_11_15_000001_create_order_shipments_and_tracking_events.php
 * Menambah kolom tahap produksi di orders serta membuat tabel order_shipments dan order_tracking_events.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi pengiriman pesanan: tahap produksi, kiriman, dan riwayat tracking.
 */
return new class extends Migration
{
    /**
     * Menambah kolom produksi di orders, lalu membuat tabel order_shipments dan order_tracking_events.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Tahap produksi internal (dikelola sendiri, bukan dari kurir).
            $table->string('production_stage')->default('queued')->after('status');
            $table->timestamp('production_stage_updated_at')->nullable()->after('production_stage');
        });

        Schema::create('order_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider')->default('manual');   // manual | biteship | kiriminaja
            $table->string('courier');                        // jne | sicepat | ...
            $table->string('service')->nullable();            // REG | YES | ...
            $table->string('tracking_number')->nullable()->index();
            $table->string('status')->default('pending');     // ShipmentStatus
            $table->unsignedInteger('shipping_cost')->nullable();
            $table->string('destination_city')->nullable();
            $table->string('destination_postal_code', 12)->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedTinyInteger('sync_failures')->default(0);
            $table->text('last_sync_error')->nullable();
            $table->json('provider_payload')->nullable();
            $table->timestamps();
        });

        Schema::create('order_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_shipment_id')->constrained()->cascadeOnDelete();
            $table->string('status');
            $table->string('description');
            $table->string('location')->nullable();
            $table->timestamp('occurred_at');
            $table->string('source')->default('manual'); // manual | provider | system
            $table->string('dedupe_key')->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();

            $table->unique(['order_shipment_id', 'dedupe_key']);
            $table->index(['order_shipment_id', 'occurred_at']);
        });
    }

    /**
     * Menghapus tabel tracking lalu kiriman, dan kolom produksi pada orders.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_tracking_events');
        Schema::dropIfExists('order_shipments');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['production_stage', 'production_stage_updated_at']);
        });
    }
};
