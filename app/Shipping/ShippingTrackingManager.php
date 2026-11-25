<?php

namespace App\Shipping;

/**
 * Memilih implementasi TrackingProvider berdasarkan config.
 * Satu-satunya tempat yang perlu diubah saat menambah provider baru.
 */
class ShippingTrackingManager
{
    public function provider(?string $name = null): TrackingProvider
    {
        return $this->resolve($name ?: (string) config('shipping.provider', 'manual'));
    }

    public function resolve(string $name): TrackingProvider
    {
        return match ($name) {
            'biteship' => new BiteshipProvider(),
            'kiriminaja' => new KiriminAjaProvider(),
            default => new ManualProvider(),
        };
    }

    public function activeName(): string
    {
        return $this->provider()->name();
    }

    /** True kalau provider aktif punya API key valid → sync otomatis bisa jalan. */
    public function canAutoSync(): bool
    {
        return $this->provider()->isConfigured() && $this->activeName() !== 'manual';
    }
}
