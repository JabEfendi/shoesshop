<?php

namespace App\Enums;

/**
 * Status pengiriman yang sudah dinormalisasi. Jangan pernah menyimpan string
 * mentah dari kurir/provider ke kolom ini — petakan dulu lewat ShippingConfig.
 */
enum ShipmentStatus: string
{
    case Pending = 'pending';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pickup',
            self::PickedUp => 'Dijemput kurir',
            self::InTransit => 'Dalam perjalanan',
            self::OutForDelivery => 'Sedang diantar',
            self::Delivered => 'Diterima',
            self::Failed => 'Gagal kirim',
            self::Returned => 'Dikembalikan',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned], true);
    }

    public static function fromString(?string $value): self
    {
        return self::tryFrom(strtolower(trim((string) $value))) ?? self::Pending;
    }

    public static function options(): array
    {
        return array_map(fn (self $status) => [
            'value' => $status->value,
            'label' => $status->label(),
        ], self::cases());
    }
}
