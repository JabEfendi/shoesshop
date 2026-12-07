<?php

/**
 * app/Shipping/ManualProvider.php
 * Provider tracking default tanpa API; status/resi diinput manual oleh admin.
 */

namespace App\Shipping;

use App\Models\OrderShipment;

/**
 * Provider default: tanpa API sama sekali.
 * Resi + status diinput manual (artisan `shipping:status` atau admin panel).
 * Semua method tetap aman dipanggil, jadi UI tidak perlu tahu provider aktif.
 */
class ManualProvider implements TrackingProvider
{
    /** Nama provider, selalu 'manual'. */
    public function name(): string
    {
        return 'manual';
    }

    /** Selalu true: provider manual tidak butuh konfigurasi. */
    public function isConfigured(): bool
    {
        return true;
    }

    /** Tidak ada API tracking; status hanya bisa diperbarui admin. */
    public function track(OrderShipment $shipment): TrackingResult
    {
        return TrackingResult::unavailable('Tracking manual: status diperbarui oleh admin.');
    }

    /** Tidak membuat shipment; kembalikan resi yang sudah diisi admin. */
    public function createShipment(OrderShipment $shipment, array $payload = []): ?string
    {
        return $shipment->tracking_number;
    }

    /** URL pelacakan publik kurir dari config (deep link). */
    public function trackingUrl(OrderShipment $shipment): ?string
    {
        return ShippingConfig::deepLink($shipment->courier, $shipment->tracking_number);
    }
}
