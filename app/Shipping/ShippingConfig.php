<?php

/**
 * app/Shipping/ShippingConfig.php
 * Helper pembacaan config kurir: nama, deep link, dan normalisasi status.
 */

namespace App\Shipping;

use App\Enums\ShipmentStatus;

/**
 * Helper untuk membaca config/shipping.php.
 */
class ShippingConfig
{
    /** Ambil konfigurasi satu kurir (null bila tidak terdaftar). */
    public static function courier(string $courier): ?array
    {
        return config("shipping.couriers.{$courier}");
    }

    /** Nama tampilan kurir, fallback ke kode uppercase. */
    public static function courierName(string $courier): string
    {
        return self::courier($courier)['name'] ?? strtoupper($courier);
    }

    /** URL pelacakan resmi kurir, dengan :resi sudah diganti. */
    public static function deepLink(string $courier, ?string $trackingNumber): ?string
    {
        $template = self::courier($courier)['deep_link'] ?? null;

        if (! $template || blank($trackingNumber)) {
            return null;
        }

        return str_replace(':resi', rawurlencode($trackingNumber), $template);
    }

    /**
     * Normalisasi status mentah kurir/provider ke ShipmentStatus.
     * Menerima banyak variasi penulisan (uppercase, underscore, spasi).
     */
    public static function normalizeStatus(string $courier, ?string $raw): ShipmentStatus
    {
        if (blank($raw)) {
            return ShipmentStatus::Pending;
        }

        $map = self::courier($courier)['status_map'] ?? [];
        $needle = strtoupper(trim($raw));

        foreach ($map as $key => $status) {
            $normalizedKey = strtoupper(str_replace(['_', '-'], ' ', (string) $key));
            $normalizedRaw = str_replace(['_', '-'], ' ', $needle);

            if ($normalizedKey === $normalizedRaw || str_contains($normalizedRaw, $normalizedKey)) {
                return ShipmentStatus::fromString($status);
            }
        }

        // Fallback heuristik berbasis kata kunci umum.
        return match (true) {
            str_contains($needle, 'DELIVER') || str_contains($needle, 'DITERIMA') || str_contains($needle, 'TERKIRIM') => ShipmentStatus::Delivered,
            str_contains($needle, 'RETURN') || str_contains($needle, 'KEMBALI') => ShipmentStatus::Returned,
            str_contains($needle, 'FAIL') || str_contains($needle, 'GAGAL') => ShipmentStatus::Failed,
            str_contains($needle, 'ANTAR') || str_contains($needle, 'COURIER') => ShipmentStatus::OutForDelivery,
            str_contains($needle, 'TRANSIT') || str_contains($needle, 'PROSES') => ShipmentStatus::InTransit,
            str_contains($needle, 'PICKUP') || str_contains($needle, 'JEMPUT') => ShipmentStatus::PickedUp,
            default => ShipmentStatus::Pending,
        };
    }

    /** Daftar kurir untuk dropdown admin / select di form. */
    /** Daftar kurir (value+label) untuk dropdown admin / form. */
    public static function courierOptions(): array
    {
        return collect(config('shipping.couriers', []))
            ->map(fn (array $value, string $key) => ['value' => $key, 'label' => $value['name'] ?? $key])
            ->values()
            ->all();
    }

    /**
     * Bersihkan input resi: buang spasi di tepi dan spasi internal,
     * lalu uppercase. Nomor resi kurir tidak pernah mengandung spasi.
     */
    public static function cleanTrackingNumber(?string $resi): ?string
    {
        if (blank($resi)) {
            return null;
        }

        return strtoupper(preg_replace('/\s+/', '', (string) $resi));
    }

    /**
     * Validasi format resi. Mengembalikan pesan error, atau null kalau valid.
     * Format umum kurir Indonesia: 6–40 karakter alfanumerik, boleh tanda hubung.
     */
    public static function trackingNumberError(?string $resi): ?string
    {
        $clean = self::cleanTrackingNumber($resi);

        if ($clean === null) {
            return null;
        }

        if (strlen($clean) < 6 || strlen($clean) > 40) {
            return 'Nomor resi harus 6–40 karakter.';
        }

        if (! preg_match('/^[A-Z0-9-]+$/', $clean)) {
            return 'Nomor resi hanya boleh huruf, angka, dan tanda hubung.';
        }

        return null;
    }
}
