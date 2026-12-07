<?php

/**
 * app/Shipping/TrackingResult.php
 * Value object hasil pelacakan: event, status, dan URL.
 */

namespace App\Shipping;

use App\Enums\ShipmentStatus;

/**
 * Hasil normalisasi dari provider tracking. Caller (ShipmentTracker) yang
 * memutuskan cara menyimpannya ke DB.
 */
final class TrackingResult
{
    /**
     * @param  array<int, array{status: string, description: string, location: ?string, occurred_at: string, dedupe_key: string, raw: mixed}>  $events
     */
    private function __construct(
        public readonly bool $ok,
        public readonly array $events = [],
        public readonly ?ShipmentStatus $status = null,
        public readonly ?string $trackingNumber = null,
        public readonly ?string $trackingUrl = null,
        public readonly ?string $error = null,
        public readonly array $raw = [],
    ) {
    }

    /** Buat hasil sukses lengkap dengan event dan status terbaru. */
    public static function success(array $events, ?ShipmentStatus $status = null, ?string $trackingUrl = null, array $raw = []): self
    {
        return new self(true, $events, $status, null, $trackingUrl, null, $raw);
    }

    /** Buat hasil gagal karena error (network/HTTP/exception). */
    public static function failed(string $error, array $raw = []): self
    {
        return new self(false, [], null, null, null, $error, $raw);
    }

    /** Provider tidak aktif / belum dikonfigurasi — bukan error. */
    public static function unavailable(string $reason = 'Provider belum dikonfigurasi.'): self
    {
        return new self(false, [], null, null, null, $reason, []);
    }

    /** True bila ada event yang bisa ditampilkan. */
    public function hasEvents(): bool
    {
        return $this->events !== [];
    }
}
