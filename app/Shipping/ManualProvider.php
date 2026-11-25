<?php

namespace App\Shipping;

use App\Models\OrderShipment;

/**
 * Provider default: tanpa API sama sekali.
 * Resi + status diinput manual (artisan `shipping:status` atau admin panel).
 * Semua method tetap aman dipanggil, jadi UI tidak perlu tahu provider aktif.
 */
class ManualProvider implements TrackingProvider
{
    public function name(): string
    {
        return 'manual';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function track(OrderShipment $shipment): TrackingResult
    {
        return TrackingResult::unavailable('Tracking manual: status diperbarui oleh admin.');
    }

    public function createShipment(OrderShipment $shipment, array $payload = []): ?string
    {
        return $shipment->tracking_number;
    }

    public function trackingUrl(OrderShipment $shipment): ?string
    {
        return ShippingConfig::deepLink($shipment->courier, $shipment->tracking_number);
    }
}
