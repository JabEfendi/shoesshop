<?php

namespace App\Enums;

/**
 * Tahap produksi internal. Ini 100% data milik toko — tidak bergantung kurir.
 * Alur: queued → cutting → stitching → soling → qc → ready_to_ship → shipped → delivered
 * (returned bisa terjadi setelah shipped)
 */
enum ProductionStage: string
{
    case Queued = 'queued';
    case Cutting = 'cutting';
    case Stitching = 'stitching';
    case Soling = 'soling';
    case QualityControl = 'qc';
    case ReadyToShip = 'ready_to_ship';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Queued => 'Pesanan dibuat',
            self::Cutting => 'Pola & potong kulit',
            self::Stitching => 'Jahit upper',
            self::Soling => 'Pemasangan sol',
            self::QualityControl => 'Quality control',
            self::ReadyToShip => 'Siap kirim',
            self::Shipped => 'Dikirim',
            self::Delivered => 'Diterima',
            self::Returned => 'Dikembalikan',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Queued => 'Pesanan tercatat dan menunggu pembayaran DP.',
            self::Cutting => 'Kulit dipilih, dipola, dan dipotong sesuai ukuran.',
            self::Stitching => 'Panel upper dijahit dan dibentuk.',
            self::Soling => 'Upper disatukan dengan sol dan welt.',
            self::QualityControl => 'Pemeriksaan jahitan, sol, dan finishing.',
            self::ReadyToShip => 'Pesanan lolos QC dan disiapkan untuk pengiriman.',
            self::Shipped => 'Paket diserahkan ke kurir.',
            self::Delivered => 'Paket diterima penerima.',
            self::Returned => 'Paket dikembalikan ke toko.',
        };
    }

    /** Urutan langkah untuk timeline. */
    public static function timeline(): array
    {
        return [
            self::Queued,
            self::Cutting,
            self::Stitching,
            self::Soling,
            self::QualityControl,
            self::ReadyToShip,
            self::Shipped,
            self::Delivered,
        ];
    }

    public function index(): int
    {
        $index = array_search($this->value, array_map(fn (self $stage) => $stage->value, self::timeline()), true);

        return $index === false ? 0 : $index;
    }

    public function isAtLeast(self $other): bool
    {
        return $this->index() >= $other->index();
    }

    /** Status order lama → tahap produksi (untuk data yang sudah ada). */
    public static function fromLegacyOrderStatus(?string $status): self
    {
        return match ($status) {
            'production' => self::Cutting,
            'ready_to_ship' => self::ReadyToShip,
            'shipped' => self::Shipped,
            'completed' => self::Delivered,
            'returned' => self::Returned,
            default => self::Queued,
        };
    }

    public static function options(): array
    {
        return array_map(fn (self $stage) => [
            'value' => $stage->value,
            'label' => $stage->label(),
        ], self::cases());
    }
}
