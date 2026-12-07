<?php

/**
 * app/Shipping/TrackingProvider.php
 * Kontrak provider tracking pengiriman (riwayat resi & status).
 */

namespace App\Shipping;

use App\Models\OrderShipment;

/**
 * Kontrak minimal yang harus dipenuhi provider tracking apa pun.
 *
 * Implementasi yang tersedia:
 *  - ManualProvider   (default, tanpa API)
 *  - BiteshipProvider (stub siap diisi)
 *  - KiriminAjaProvider (stub siap diisi)
 *
 * Untuk menambah provider baru: buat class yang implements interface ini,
 * daftarkan di config/shipping.php ('provider' => 'nama'), lalu tambahkan
 * di ShippingTrackingManager::resolve(). UI tidak perlu diubah.
 */
interface TrackingProvider
{
    /** Nama provider, dipakai untuk kolom order_shipments.provider. */
    public function name(): string;

    /** True kalau provider bisa melakukan sync otomatis (punya API key valid). */
    public function isConfigured(): bool;

    /**
     * Ambil riwayat pelacakan untuk satu shipment.
     *
     * Wajib:
     *  - tidak melempar exception untuk kegagalan jaringan biasa; kembalikan
     *    TrackingResult::failed() supaya caller bisa menangani seragam.
     *  - menormalkan status kurir ke App\Enums\ShipmentStatus.
     *  - mengisi dedupe_key agar event yang sama tidak masuk dua kali.
     */
    public function track(OrderShipment $shipment): TrackingResult;

    /**
     * Buat shipment di sisi provider (opsional; null kalau tidak didukung).
     * Return tracking number kalau provider men-generate AWB.
     */
    public function createShipment(OrderShipment $shipment, array $payload = []): ?string;

    /** URL halaman pelacakan publik milik provider (opsional). */
    public function trackingUrl(OrderShipment $shipment): ?string;
}
