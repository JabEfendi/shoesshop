<?php

/**
 * app/Shipping/BiteshipProvider.php
 * Provider tracking pengiriman via API Biteship (stub siap dikonfigurasi).
 */

namespace App\Shipping;

use App\Models\OrderShipment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * STUB — siap diisi kredensial, tidak akan dipanggil sampai
 * SHIPPING_TRACKING_PROVIDER=biteship dan BITESHIP_API_KEY diisi.
 *
 * Langkah penyambungan:
 *  1. Isi .env:
 *       SHIPPING_TRACKING_PROVIDER=biteship
 *       BITESHIP_API_KEY=...
 *  2. Sesuaikan endpoint & mapping di method track() dengan dokumentasi
 *     https://biteship.com/id/docs (bagian Tracking).
 *  3. Jalankan `php artisan shipping:sync` untuk uji manual.
 */
class BiteshipProvider implements TrackingProvider
{
    /** Nama provider, selalu 'biteship'. */
    public function name(): string
    {
        return 'biteship';
    }

    /** True bila BITESHIP_API_KEY tersedia di config. */
    public function isConfigured(): bool
    {
        return filled(config('shipping.providers.biteship.api_key'));
    }

    /**
     * Ambil riwayat pelacakan dari API Biteship. Tidak melempar exception untuk
     * kegagalan jaringan; mengembalikan TrackingResult::failed/unavailable.
     */
    public function track(OrderShipment $shipment): TrackingResult
    {
        if (! $this->isConfigured() || ! $shipment->hasTrackingNumber()) {
            return TrackingResult::unavailable('Biteship belum dikonfigurasi atau resi kosong.');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => (string) config('shipping.providers.biteship.api_key'),
                'Accept' => 'application/json',
            ])->timeout(15)->get(
                rtrim((string) config('shipping.providers.biteship.base_url'), '/').'/v1/trackings/'.$shipment->tracking_number,
                ['courier' => $shipment->courier],
            );

            if ($response->failed()) {
                return TrackingResult::failed('Biteship HTTP '.$response->status(), ['body' => $response->json()]);
            }

            return $this->mapResponse($shipment, (array) $response->json());
        } catch (\Throwable $e) {
            Log::warning('[shipping] biteship track failed', ['shipment' => $shipment->id, 'error' => $e->getMessage()]);

            return TrackingResult::failed($e->getMessage());
        }
    }

    /**
     * TODO saat menyambungkan: sesuaikan dengan bentuk response Biteship.
     * Struktur contoh: { "success": true, "history": [ { "note", "status", "updated_at", "location" } ] }
     */
    protected function mapResponse(OrderShipment $shipment, array $payload): TrackingResult
    {
        $history = $payload['history'] ?? $payload['data']['history'] ?? [];
        $events = [];
        $latest = null;

        foreach ($history as $index => $row) {
            $rawStatus = (string) ($row['status'] ?? $row['note'] ?? '');
            $status = ShippingConfig::normalizeStatus($shipment->courier, $rawStatus);
            $occurredAt = $row['updated_at'] ?? $row['time'] ?? now()->toIso8601String();

            $events[] = [
                'status' => $status->value,
                'description' => (string) ($row['note'] ?? $row['description'] ?? $status->label()),
                'location' => $row['location'] ?? null,
                'occurred_at' => $occurredAt,
                'dedupe_key' => sha1($shipment->tracking_number.'|'.$occurredAt.'|'.$rawStatus.'|'.$index),
                'raw' => $row,
            ];
            $latest = $status;
        }

        return TrackingResult::success(
            $events,
            $latest,
            $this->trackingUrl($shipment),
            $payload,
        );
    }

    /** Buat order di Biteship (belum diimplementasi, selalu return null). */
    public function createShipment(OrderShipment $shipment, array $payload = []): ?string
    {
        // TODO: POST /v1/orders lalu ambil `courier.waybill_id`.
        return null;
    }

    /** URL pelacakan publik kurir dari config (deep link). */
    public function trackingUrl(OrderShipment $shipment): ?string
    {
        return ShippingConfig::deepLink($shipment->courier, $shipment->tracking_number);
    }
}
