<?php

/**
 * app/Shipping/ShippingRateService.php
 * Layanan tarif pengiriman: tarif dinamis Biteship dengan fallback flat.
 */

namespace App\Shipping;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Menghitung dan memvalidasi tarif kirim dari kode pos tujuan.
 * Bila Biteship tidak aktif/gagal, memakai tarif flat dari config.
 */
class ShippingRateService
{
    /** Daftar tarif fallback flat dari config. */
    public function fallbackRates(): array
    {
        return collect(config('shipping.fallback_rates', []))
            ->map(fn (array $rate, string $id) => ['id' => $id, ...$rate])
            ->values()
            ->all();
    }

    /** Cari satu tarif fallback berdasarkan id. */
    public function fallbackRate(string $id): ?array
    {
        foreach ($this->fallbackRates() as $rate) {
            if ($rate['id'] === $id) {
                return $rate;
            }
        }

        return null;
    }

    /**
     * Ambil tarif untuk kode pos tujuan. Mengembalikan fallback flat bila
     * Biteship belum dikonfigurasi atau sedang tidak bisa dihubungi.
     */
    public function ratesForPostal(string $postalCode, array $cartItems): array
    {
        $items = $this->normalizeItems($cartItems);
        $weight = array_sum(array_map(fn (array $item) => $item['weight'] * $item['quantity'], $items));

        if (! $this->canUseBiteship() || $items === []) {
            return [
                'rates' => $this->fallbackRates(),
                'source' => 'fallback',
                'weight_grams' => $weight,
                'notice' => 'Tarif dinamis belum aktif; memakai tarif flat.',
            ];
        }

        $cacheKey = 'shipping-rates:'.$postalCode.':'.$weight.':'.md5(json_encode($items));

        try {
            $rates = Cache::remember(
                $cacheKey,
                now()->addMinutes((int) config('shipping.rate_cache_minutes', 15)),
                fn () => $this->fetchBiteshipRates($postalCode, $items),
            );
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil tarif Biteship.', ['error' => $e->getMessage()]);

            return [
                'rates' => $this->fallbackRates(),
                'source' => 'fallback',
                'weight_grams' => $weight,
                'notice' => 'Gagal memuat tarif kurir; memakai tarif flat.',
            ];
        }

        if ($rates === []) {
            return [
                'rates' => $this->fallbackRates(),
                'source' => 'fallback',
                'weight_grams' => $weight,
                'notice' => 'Kurir belum tersedia untuk tujuan ini; memakai tarif flat.',
            ];
        }

        return [
            'rates' => $rates,
            'source' => 'biteship',
            'weight_grams' => $weight,
            'notice' => null,
        ];
    }

    /**
     * Validasi ulang pilihan customer di server. Tarif tidak pernah diambil
     * dari input client, hanya dari fallback resmi atau API.
     */
    public function resolve(string $id, string $postalCode, array $cartItems): ?array
    {
        if ($fallback = $this->fallbackRate($id)) {
            return $fallback;
        }

        foreach ($this->ratesForPostal($postalCode, $cartItems)['rates'] as $rate) {
            if ($rate['id'] === $id) {
                return $rate;
            }
        }

        return null;
    }

    /** True bila API key Biteship tersedia. */
    private function canUseBiteship(): bool
    {
        return filled(config('shipping.providers.biteship.api_key'));
    }

    /** Panggil API tarif Biteship lalu normalkan hasilnya. */
    private function fetchBiteshipRates(string $postalCode, array $items): array
    {
        $response = Http::withHeaders([
            'Authorization' => (string) config('shipping.providers.biteship.api_key'),
        ])
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->post(rtrim((string) config('shipping.providers.biteship.base_url', 'https://api.biteship.com'), '/').'/v1/rates/couriers', [
                'origin_postal_code' => (int) config('shipping.origin.postal_code'),
                'destination_postal_code' => (int) $postalCode,
                'couriers' => implode(',', config('shipping.rate_couriers', [])),
                'items' => $items,
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('HTTP '.$response->status());
        }

        $pricing = $response->json('pricing');

        if (! is_array($pricing)) {
            return [];
        }

        return collect($pricing)
            ->map(function (array $rate) {
                $courier = strtolower((string) ($rate['courier_code'] ?? $rate['courier_name'] ?? ''));
                $service = strtoupper((string) ($rate['courier_service_code'] ?? 'REG'));

                if ($courier === '') {
                    return null;
                }

                $courierName = (string) ($rate['courier_name'] ?? Str::upper($courier));
                $serviceName = (string) ($rate['courier_service_name'] ?? $rate['description'] ?? $service);
                $duration = trim(str_replace(['days', 'day'], 'hari', strtolower((string) ($rate['duration'] ?? ''))));

                return [
                    'id' => Str::slug($courier.'-'.$service),
                    'name' => trim($courierName.' '.$serviceName),
                    'courier' => $courier,
                    'service' => $service,
                    'etd' => $duration !== '' ? $duration : 'estimasi',
                    'price' => (int) ($rate['price'] ?? $rate['shipping_fee'] ?? 0),
                ];
            })
            ->filter(fn ($rate) => $rate && $rate['price'] > 0)
            ->unique('id')
            ->sortBy('price')
            ->values()
            ->all();
    }

    /** Ubah item keranjang menjadi payload item Biteship (berat & harga). */
    private function normalizeItems(array $cartItems): array
    {
        $quantities = [];

        foreach ($cartItems as $item) {
            $slug = (string) ($item['model_slug'] ?? '');

            if ($slug === '') {
                continue;
            }

            $quantities[$slug] = ($quantities[$slug] ?? 0) + max(1, (int) ($item['qty'] ?? 1));
        }

        if ($quantities === []) {
            return [];
        }

        $products = Product::query()->whereIn('slug', array_keys($quantities))->get()->keyBy('slug');

        return collect($quantities)
            ->map(function (int $quantity, string $slug) use ($products) {
                $product = $products->get($slug);

                return [
                    'name' => $product?->name ?? $slug,
                    'description' => 'Sepatu custom SHOESHOP.ID',
                    'value' => (int) ($product?->base_price ?? 0),
                    'quantity' => $quantity,
                    'weight' => max(1, (int) ($product?->weight_grams ?: config('shipping.default_weight_grams', 1200))),
                ];
            })
            ->values()
            ->all();
    }
}
