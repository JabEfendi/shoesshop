<?php

/**
 * app/Console/Commands/ShippingStatusCommand.php
 * Command `shipping:status` untuk mengubah status pengiriman sebuah order
 * secara manual dan mencatatnya ke timeline tracking.
 */

namespace App\Console\Commands;

use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Shipping\ShipmentTracker;
use Illuminate\Console\Command;

/**
 * Command pengubah status pengiriman manual (tanpa provider otomatis).
 */
class ShippingStatusCommand extends Command
{
    protected $signature = 'shipping:status
        {order : Nomor invoice}
        {status : pending|picked_up|in_transit|out_for_delivery|delivered|failed|returned}
        {--note= : Keterangan tambahan untuk timeline}
        {--location= : Lokasi kejadian (opsional)}';

    protected $description = 'Ubah status pengiriman sebuah order dan catat ke timeline';

    /**
     * Pastikan order sudah punya shipment, lalu ubah status lewat tracker dan
     * simpan lokasi kejadian bila diberikan.
     */
    public function handle(ShipmentTracker $tracker): int
    {
        $order = Order::query()->where('number', $this->argument('order'))->with('shipment')->first();

        if (! $order) {
            $this->error('Order tidak ditemukan.');

            return self::FAILURE;
        }

        if (! $order->shipment) {
            $this->error('Order ini belum punya data pengiriman. Jalankan shipping:assign dulu.');

            return self::FAILURE;
        }

        $status = ShipmentStatus::tryFrom((string) $this->argument('status'));

        if (! $status) {
            $this->error('Status tidak valid. Pilihan: '.implode(', ', array_column(ShipmentStatus::options(), 'value')));

            return self::FAILURE;
        }

        $tracker->updateStatus($order->shipment, $status, $this->option('note'), null, 'manual');

        if ($this->option('location')) {
            $order->shipment->events()->latest('id')->first()?->update(['location' => $this->option('location')]);
        }

        $this->info("Status {$order->number} → {$status->label()}");

        return self::SUCCESS;
    }
}
