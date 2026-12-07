<?php

/**
 * app/Shipping/KiriminAjaProvider.php
 * Provider tracking pengiriman via API KiriminAja (stub siap dikonfigurasi).
 */

namespace App\Shipping;

use App\Models\OrderShipment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * STUB — siap diisi kredensial, tidak akan dipanggil sampai
 * SHIPPING_TRACKING_PROVIDER=kiriminaja dan KIRIMINAJA_API_KEY diisi.
 *
 * Langkah penyambungan:
 *  1. Isi .env:
 *       SHIPPING_TRACKING_PROVIDER=kiriminaja
 *       KIRIMINAJA_API_KEY=...
 *  2. Sesuaikan endpoint & mapping di method track() dengan dokumentasi
 *     KiriminAja (bagian API Tracking).
 *  3. Jalankan `php artisan shipping:sync` untuk uji manual.
 */
class KiriminAjaProvider implements TrackingProvider
{
    /** Nama provider, selalu 'kiriminaja'. */
    public function name(): string
    {
        return 'kiriminaja';
    }

    /** True bila KIRIMINAJA_API_KEY tersedia di config. */
    public function isConfigured(): bool
    {
        return filled(config('shipping.providers.kiriminaja.api_key'));
    }

    /**
     * Ambil riwayat pelacakan dari API KiriminAja. Tidak melempar exception
     * untuk kegagalan jaringan; mengembalikan TrackingResult::failed/unavailable.
     */
    public function track(OrderShipment $shipment): TrackingResult
    {
        if (! $this->isConfigured() || ! $shipment->hasTrackingNumber()) {
            return TrackingResult::unavailable('KiriminAja belum dikonfigurasi atau resi kosong.');
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => (string) config('shipping.providers.kiriminaja.api_key'),
                'Accept' => 'application/json',
            ])->timeout(15)->post(
                rtrim((string) config('shipping.providers.kiriminaja.base_url'), '/').'/api/mitra/v3/tracking',
                ['waybill' => $shipment->tracking_number, 'courier' => $shipment->courier],
            );

            if ($response->failed()) {
                return TrackingResult::failed('KiriminAja HTTP '.$response->status(), ['body' => $response->json()]);
            }

            return $this->mapResponse($shipment, (array) $response->json());
        } catch (\Throwable $e) {
            Log::warning('[shipping] kiriminaja track failed', ['shipment' => $shipment->id, 'error' => $e->getMessage()]);

            return TrackingResult::failed($e->getMessage());
        }
    }

    /**
     * TODO saat menyambungkan: sesuaikan dengan bentuk response KiriminAja.
     */
    protected function mapResponse(OrderShipment $shipment, array $payload): TrackingResult
    {
        $history = $payload['data']['history'] ?? $payload['history'] ?? [];
        $events = [];
        $latest = null;

        foreach ($history as $index => $row) {
            $rawStatus = (string) ($row['status'] ?? $row['description'] ?? '');
            $status = ShippingConfig::normalizeStatus($shipment->courier, $rawStatus);
            $occurredAt = $row['created_at'] ?? $row['time'] ?? now()->toIso8601String();

            $events[] = [
                'status' => $status->value,
                'description' => (string) ($row['description'] ?? $row['status'] ?? $status->label()),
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

    /** Buat order di KiriminAja (belum diimplementasi, selalu return null). */
    public function createShipment(OrderShipment $shipment, array $payload = []): ?string
    {
        // TODO: panggil endpoint pembuatan order KiriminAja lalu ambil nomor resi.
        return null;
    }

    /** URL pelacakan publik kurir dari config (deep link). */
    public function trackingUrl(OrderShipment $shipment): ?string
    {
        return ShippingConfig::deepLink($shipment->courier, $shipment->tracking_number);
    }
}
