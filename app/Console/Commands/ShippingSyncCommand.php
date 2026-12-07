<?php

/**
 * app/Console/Commands/ShippingSyncCommand.php
 * Command `shipping:sync` untuk menarik status resi dari provider tracking
 * lalu menyimpannya ke DB; dijalankan oleh scheduler.
 */

namespace App\Console\Commands;

use App\Enums\ShipmentStatus;
use App\Models\OrderShipment;
use App\Shipping\ShipmentTracker;
use App\Shipping\ShippingTrackingManager;
use Illuminate\Console\Command;

/**
 * Command sinkronisasi status pengiriman dari provider.
 */
class ShippingSyncCommand extends Command
{
    protected $signature = 'shipping:sync
        {--order= : Hanya satu nomor invoice}
        {--force : Jalankan walau SHIPPING_TRACKING_SYNC=false}';

    protected $description = 'Tarik status dari provider tracking lalu simpan ke DB (dipanggil scheduler)';

    /**
     * Ambil shipment yang masih aktif & belum melewati batas gagal, lalu
     * sinkronkan satu per satu lewat ShipmentTracker.
     */
    public function handle(ShipmentTracker $tracker, ShippingTrackingManager $manager): int
    {
        if (! $this->option('force') && ! config('shipping.sync.enabled')) {
            $this->warn('Sync dinonaktifkan (SHIPPING_TRACKING_SYNC=false). Pakai --force untuk mencoba.');

            return self::SUCCESS;
        }

        if (! $manager->canAutoSync()) {
            $this->warn('Provider aktif belum dikonfigurasi ('.$manager->activeName().'). Tidak ada yang bisa disinkronkan.');

            return self::SUCCESS;
        }

        $query = OrderShipment::query()
            ->whereNotNull('tracking_number')
            ->whereNotIn('status', [ShipmentStatus::Delivered->value, ShipmentStatus::Returned->value])
            ->where('sync_failures', '<', (int) config('shipping.sync.max_failures', 5))
            ->with('order');

        if ($orderNumber = $this->option('order')) {
            $query->whereHas('order', fn ($q) => $q->where('number', $orderNumber));
        }

        $shipments = $query->get();

        if ($shipments->isEmpty()) {
            $this->info('Tidak ada shipment yang perlu disinkronkan.');

            return self::SUCCESS;
        }

        $updated = 0;
        $failed = 0;

        foreach ($shipments as $shipment) {
            $result = $tracker->sync($shipment);

            if ($result->ok) {
                $updated++;
                $this->line("  ✓ {$shipment->order?->number} → ".($shipment->status?->label() ?? '-'));
            } else {
                $failed++;
                $this->warn("  ✗ {$shipment->order?->number}: {$result->error}");
            }
        }

        $this->info("Selesai. {$updated} berhasil, {$failed} gagal dari {$shipments->count()} shipment.");

        return self::SUCCESS;
    }
}
