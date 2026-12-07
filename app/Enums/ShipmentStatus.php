<?php

/**
 * app/Enums/ShipmentStatus.php
 * Enum status pengiriman ternormalisasi lintas kurir, dipakai untuk
 * menyimpan status resi tanpa bergantung pada string mentah provider.
 */

namespace App\Enums;

/**
 * Status pengiriman yang sudah dinormalisasi. Jangan pernah menyimpan string
 * mentah dari kurir/provider ke kolom ini — petakan dulu lewat ShippingConfig.
 */
enum ShipmentStatus: string
{
    /** Menunggu penjemputan kurir. */
    case Pending = 'pending';

    /** Paket sudah dijemput kurir. */
    case PickedUp = 'picked_up';

    /** Paket dalam perjalanan. */
    case InTransit = 'in_transit';

    /** Paket sedang diantar ke penerima. */
    case OutForDelivery = 'out_for_delivery';

    /** Paket diterima penerima. */
    case Delivered = 'delivered';

    /** Pengiriman gagal. */
    case Failed = 'failed';

    /** Paket dikembalikan ke pengirim. */
    case Returned = 'returned';

    /**
     * Label status yang ramah dibaca untuk UI.
     */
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

    /**
     * Apakah status ini final (tidak akan berubah lagi lewat sinkronisasi).
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned], true);
    }

    /**
     * Petakan string bebas jadi enum; nilai tak dikenal jatuh ke Pending.
     */
    public static function fromString(?string $value): self
    {
        return self::tryFrom(strtolower(trim((string) $value))) ?? self::Pending;
    }

    /**
     * Daftar semua status dalam bentuk pasangan value/label untuk dropdown.
     *
     * @return list<array{value:string,label:string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status) => [
            'value' => $status->value,
            'label' => $status->label(),
        ], self::cases());
    }
}
