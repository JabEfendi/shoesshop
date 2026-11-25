<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_courier')->nullable()->after('shipping_method');
            $table->string('shipping_service')->nullable()->after('shipping_courier');
            $table->string('shipping_etd')->nullable()->after('shipping_service');
            $table->string('payment_provider')->nullable()->after('payment_status');
            $table->timestamp('dp_paid_at')->nullable()->after('payment_provider');
            $table->timestamp('paid_at')->nullable()->after('dp_paid_at');
            $table->timestamp('payment_expires_at')->nullable()->after('paid_at');
            $table->index(['payment_status', 'payment_provider']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status', 'payment_provider']);
            $table->dropColumn([
                'shipping_courier',
                'shipping_service',
                'shipping_etd',
                'payment_provider',
                'dp_paid_at',
                'paid_at',
                'payment_expires_at',
            ]);
        });
    }
};
