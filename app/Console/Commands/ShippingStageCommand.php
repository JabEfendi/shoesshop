<?php

/**
 * app/Console/Commands/ShippingStageCommand.php
 * Command `shipping:stage` untuk memajukan tahap produksi internal sebuah
 * order lewat ShipmentTracker.
 */

namespace App\Console\Commands;

use App\Enums\ProductionStage;
use App\Models\Order;
use App\Shipping\ShipmentTracker;
use Illuminate\Console\Command;

/**
 * Command pengubah tahap produksi pesanan.
 */
class ShippingStageCommand extends Command
{
    protected $signature = 'shipping:stage
        {order : Nomor invoice}
        {stage : queued|cutting|stitching|soling|qc|ready_to_ship|shipped|delivered|returned}';

    protected $description = 'Perbarui tahap produksi internal sebuah order';

    /**
     * Validasi order & tahap, lalu serahkan perubahan ke ShipmentTracker.
     */
    public function handle(ShipmentTracker $tracker): int
    {
        $order = Order::query()->where('number', $this->argument('order'))->first();

        if (! $order) {
            $this->error('Order tidak ditemukan.');

            return self::FAILURE;
        }

        $stage = ProductionStage::tryFrom((string) $this->argument('stage'));

        if (! $stage) {
            $this->error('Tahap tidak valid. Pilihan: '.implode(', ', array_column(ProductionStage::options(), 'value')));

            return self::FAILURE;
        }

        $tracker->advanceProduction($order, $stage);

        $this->info("Tahap {$order->number} → {$stage->label()}");

        return self::SUCCESS;
    }
}
