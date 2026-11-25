<?php

namespace App\Console\Commands;

use App\Enums\ProductionStage;
use App\Models\Order;
use App\Shipping\ShipmentTracker;
use App\Shipping\ShippingConfig;
use Illuminate\Console\Command;

class ShippingAssignCommand extends Command
{
    protected $signature = 'shipping:assign
        {order : Nomor invoice, mis. INV/20261115/00001}
        {--courier=jne : Kode kurir (lihat config/shipping.php)}
        {--service= : Layanan kurir, mis. REG}
        {--resi= : Nomor resi / AWB}
        {--cost= : Biaya kirim (opsional)}';

    protected $description = 'Simpan data pengiriman (kurir + resi) ke sebuah order';

    public function handle(ShipmentTracker $tracker): int
    {
        $order = Order::query()->where('number', $this->argument('order'))->first();

        if (! $order) {
            $this->error('Order tidak ditemukan.');

            return self::FAILURE;
        }

        if (! ShippingConfig::courier((string) $this->option('courier'))) {
            $this->error('Kurir tidak dikenal: '.$this->option('courier'));

            return self::FAILURE;
        }

        if ($error = ShippingConfig::trackingNumberError($this->option('resi'))) {
            $this->error($error);

            return self::FAILURE;
        }

        $shipment = $tracker->assign($order, [
            'courier' => (string) $this->option('courier'),
            'service' => $this->option('service') ? strtoupper((string) $this->option('service')) : null,
            'tracking_number' => ShippingConfig::cleanTrackingNumber($this->option('resi')),
            'shipping_cost' => $this->option('cost') !== null ? (int) $this->option('cost') : null,
        ]);

        $this->info("Shipment #{$shipment->id} tersimpan untuk {$order->number}.");
        $this->line('  Kurir : '.ShippingConfig::courierName($shipment->courier));
        $this->line('  Resi  : '.($shipment->tracking_number ?: '—'));
        $this->line('  Status: '.$shipment->status?->label());

        return self::SUCCESS;
    }
}
