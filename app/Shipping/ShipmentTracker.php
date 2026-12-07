<?php

/**
 * app/Shipping/ShipmentTracker.php
 * Service pusat perubahan status pengiriman dan tahap produksi order.
 */

namespace App\Shipping;

use App\Enums\ProductionStage;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\OrderTrackingEvent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu pintu untuk semua perubahan status pengiriman & produksi.
 * Controller, artisan command, dan job sinkronisasi wajib lewat service ini
 * supaya timeline, status order, dan event selalu konsisten.
 */
class ShipmentTracker
{
    public function __construct(private readonly ShippingTrackingManager $manager)
    {
    }

    /** Nama provider aktif (manual/biteship/kiriminaja) untuk info di UI. */
    public function managerName(): string
    {
        return $this->manager->activeName();
    }

    /** True kalau provider aktif bisa sync otomatis. */
    public function canAutoSync(): bool
    {
        return $this->manager->canAutoSync();
    }

    /**
     * Buat / perbarui data pengiriman untuk sebuah order.
     */
    public function assign(Order $order, array $attributes): OrderShipment
    {
        $shipment = $order->shipment()->firstOrNew([]);

        $shipment->fill([
            'provider' => $attributes['provider'] ?? $shipment->provider ?? $this->manager->activeName(),
            'courier' => $attributes['courier'] ?? $shipment->courier,
            'service' => $attributes['service'] ?? $shipment->service,
            'tracking_number' => $attributes['tracking_number'] ?? $shipment->tracking_number,
            'shipping_cost' => $attributes['shipping_cost'] ?? $shipment->shipping_cost,
            'destination_city' => $attributes['destination_city'] ?? $shipment->destination_city ?? $order->city,
            'destination_postal_code' => $attributes['destination_postal_code'] ?? $shipment->destination_postal_code ?? $order->postal_code,
        ]);

        if ($shipment->status === null) {
            $shipment->status = ShipmentStatus::Pending;
        }

        $shipment->save();

        if (filled($shipment->tracking_number) && $order->production_stage === ProductionStage::ReadyToShip) {
            $this->advanceProduction($order, ProductionStage::Shipped);
        }

        return $shipment;
    }

    /**
     * Ubah status pengiriman secara manual dan catat event-nya.
     */
    public function updateStatus(OrderShipment $shipment, ShipmentStatus $status, ?string $description = null, ?Carbon $occurredAt = null, string $source = 'manual'): OrderTrackingEvent
    {
        return DB::transaction(function () use ($shipment, $status, $description, $occurredAt, $source) {
            $occurredAt ??= now();

            $previous = $shipment->status;

            $shipment->status = $status;
            if ($status === ShipmentStatus::PickedUp && ! $shipment->shipped_at) {
                $shipment->shipped_at = $occurredAt;
            }
            if ($status === ShipmentStatus::Delivered) {
                $shipment->delivered_at ??= $occurredAt;
            }
            $shipment->save();

            $event = $this->recordEvent($shipment, [
                'status' => $status->value,
                'description' => $description ?: $status->label(),
                'occurred_at' => $occurredAt,
                'source' => $source,
            ]);

            $this->syncOrderStage($shipment->order, $status);

            if ($previous !== $status) {
                $this->touchOrderStatus($shipment->order, $status);
            }

            return $event;
        });
    }

    /**
     * Ubah tahap produksi internal.
     *
     * Order yang sudah dibatalkan tidak boleh "hidup lagi": status order tetap
     * `cancelled` supaya pembayaran tidak terbuka kembali hanya karena admin
     * mengubah tahap produksi atau provider mengirim update pengiriman.
     */
    public function advanceProduction(Order $order, ProductionStage $stage): Order
    {
        if ($order->status === 'cancelled') {
            return $order;
        }

        $order->production_stage = $stage;
        $order->production_stage_updated_at = now();
        $order->status = $this->orderStatusForStage($stage);
        $order->save();

        return $order;
    }

    /**
     * Tarik data dari provider (kalau dikonfigurasi) dan simpan event baru.
     * Selalu aman dipanggil: provider manual → langsung return tanpa error.
     */
    public function sync(OrderShipment $shipment): TrackingResult
    {
        $provider = $this->manager->provider($shipment->provider ?: null);

        if (! $provider->isConfigured() || $provider->name() === 'manual') {
            return TrackingResult::unavailable('Provider tracking manual / belum dikonfigurasi.');
        }

        if (! $shipment->hasTrackingNumber()) {
            return TrackingResult::unavailable('Resi belum diisi.');
        }

        $result = $provider->track($shipment);

        if (! $result->ok) {
            $shipment->increment('sync_failures');
            $shipment->forceFill([
                'last_synced_at' => now(),
                'last_sync_error' => $result->error,
            ])->save();

            return $result;
        }

        DB::transaction(function () use ($shipment, $result) {
            $inserted = 0;
            foreach ($result->events as $event) {
                $created = $this->recordEvent($shipment, [
                    ...$event,
                    'source' => 'provider',
                ]);
                if ($created) {
                    $inserted++;
                }
            }

            $shipment->forceFill([
                'last_synced_at' => now(),
                'sync_failures' => 0,
                'last_sync_error' => null,
                'provider_payload' => $result->raw ?: $shipment->provider_payload,
            ]);

            if ($result->status) {
                $shipment->status = $result->status;
                if ($result->status === ShipmentStatus::Delivered) {
                    $shipment->delivered_at ??= now();
                }
            }

            $shipment->save();

            if ($result->status) {
                $this->syncOrderStage($shipment->order, $result->status);
                $this->touchOrderStatus($shipment->order, $result->status);
            }

            $shipment->forceFill(['sync_failures' => 0])->save();
        });

        return $result;
    }

    /**
     * Simpan event, idempoten berdasarkan dedupe_key.
     */
    public function recordEvent(OrderShipment $shipment, array $data): ?OrderTrackingEvent
    {
        $occurredAt = $data['occurred_at'] ?? now();
        $status = $data['status'] instanceof ShipmentStatus ? $data['status'] : ShipmentStatus::fromString($data['status'] ?? null);
        $description = (string) ($data['description'] ?? $status->label());
        $dedupeKey = $data['dedupe_key'] ?? sha1($shipment->id.'|'.$status->value.'|'.$description.'|'.$occurredAt);

        if (OrderTrackingEvent::query()->where('order_shipment_id', $shipment->id)->where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        return $shipment->events()->create([
            'status' => $status,
            'description' => $description,
            'location' => $data['location'] ?? null,
            'occurred_at' => $occurredAt,
            'source' => $data['source'] ?? 'system',
            'dedupe_key' => $dedupeKey,
            'raw' => $data['raw'] ?? null,
        ]);
    }

    /**
     * Status pengiriman tertentu menaikkan tahap produksi (tidak pernah menurunkan).
     */
    private function syncOrderStage(Order $order, ShipmentStatus $status): void
    {
        $target = match ($status) {
            ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery => ProductionStage::Shipped,
            ShipmentStatus::Delivered => ProductionStage::Delivered,
            ShipmentStatus::Returned => ProductionStage::Returned,
            default => null,
        };

        if (! $target) {
            return;
        }

        $current = $order->production_stage ?? ProductionStage::Queued;

        if ($target === ProductionStage::Returned || ! $current->isAtLeast($target)) {
            $this->advanceProduction($order, $target);
        }
    }

    private function touchOrderStatus(Order $order, ShipmentStatus $status): void
    {
        if ($order->status === 'cancelled') {
            return;
        }

        $order->status = $this->orderStatusForStage($order->production_stage ?? ProductionStage::Queued);
        $order->save();
    }

    /**
     * Map tahap produksi → kolom orders.status (dipakai filter & badge lama).
     */
    public function orderStatusForStage(ProductionStage $stage): string
    {
        return match ($stage) {
            ProductionStage::Queued => 'awaiting_payment',
            ProductionStage::Cutting, ProductionStage::Stitching, ProductionStage::Soling, ProductionStage::QualityControl => 'production',
            ProductionStage::ReadyToShip => 'ready_to_ship',
            ProductionStage::Shipped => 'shipped',
            ProductionStage::Delivered => 'completed',
            ProductionStage::Returned => 'returned',
        };
    }

    /**
     * Payload timeline untuk UI: 8 langkah produksi + status pengiriman.
     */
    public function timelinePayload(Order $order): array
    {
        $shipment = $order->shipment;
        $stage = $order->production_stage ?? ProductionStage::fromLegacyOrderStatus($order->status);
        $currentIndex = $stage->index();

        $steps = collect(ProductionStage::timeline())->map(function (ProductionStage $step) use ($currentIndex, $stage) {
            $isCurrent = $step === $stage;
            $status = $step->index() < $currentIndex ? 'done' : ($isCurrent ? 'active' : 'pending');

            return [
                'key' => $step->value,
                'label' => $step->label(),
                'description' => $step->description(),
                'status' => $status,
            ];
        })->all();

        return [
            'stage' => $stage->value,
            'stage_label' => $stage->label(),
            'stage_updated_at' => $order->production_stage_updated_at?->toIso8601String(),
            'steps' => $steps,
            'shipment' => $shipment ? $this->shipmentPayload($shipment) : null,
        ];
    }

    /** Susun payload pengiriman + timeline event untuk UI. */
    public function shipmentPayload(OrderShipment $shipment): array
    {
        $provider = $this->manager->provider($shipment->provider ?: null);

        return [
            'provider' => $shipment->provider,
            'provider_label' => $this->providerLabel($shipment->provider),
            'courier' => $shipment->courier,
            'courier_label' => ShippingConfig::courierName((string) $shipment->courier),
            'service' => $shipment->service,
            'tracking_number' => $shipment->tracking_number,
            'status' => $shipment->status?->value,
            'status_label' => $shipment->status?->label(),
            'tracking_url' => $shipment->provider === 'demo'
                ? null
                : ($provider->trackingUrl($shipment) ?? ShippingConfig::deepLink((string) $shipment->courier, $shipment->tracking_number)),
            'shipped_at' => $shipment->shipped_at?->toIso8601String(),
            'delivered_at' => $shipment->delivered_at?->toIso8601String(),
            'last_synced_at' => $shipment->last_synced_at?->toIso8601String(),
            'events' => $shipment->events->map(fn (OrderTrackingEvent $event) => [
                'status' => $event->status?->value,
                'status_label' => $event->status?->label(),
                'description' => $event->description,
                'location' => $event->location,
                'occurred_at' => $event->occurred_at?->toIso8601String(),
                'source' => $event->source,
            ])->all(),
        ];
    }

    /** Label tampilan untuk kode provider pengiriman. */
    public function providerLabel(?string $provider): string
    {
        return match ($provider) {
            'biteship' => 'Biteship',
            'kiriminaja' => 'KiriminAja',
            'demo' => 'Demo',
            default => 'Manual',
        };
    }
}
