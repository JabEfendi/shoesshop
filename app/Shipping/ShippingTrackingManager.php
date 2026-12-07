<?php

/**
 * app/Shipping/ShippingTrackingManager.php
 * Pemilih implementasi TrackingProvider berdasarkan konfigurasi.
 */

namespace App\Shipping;

/**
 * Memilih implementasi TrackingProvider berdasarkan config.
 * Satu-satunya tempat yang perlu diubah saat menambah provider baru.
 */
class ShippingTrackingManager
{
    /** Ambil provider aktif (atau provider bernama tertentu). */
    public function provider(?string $name = null): TrackingProvider
    {
        return $this->resolve($name ?: (string) config('shipping.provider', 'manual'));
    }

    /** Petakan nama provider ke instance implementasinya. */
    public function resolve(string $name): TrackingProvider
    {
        return match ($name) {
            'biteship' => new BiteshipProvider(),
            'kiriminaja' => new KiriminAjaProvider(),
            default => new ManualProvider(),
        };
    }

    /** Nama provider aktif untuk info di UI. */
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
