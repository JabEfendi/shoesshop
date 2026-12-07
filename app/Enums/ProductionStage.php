<?php

/**
 * app/Enums/ProductionStage.php
 * Enum tahap produksi internal sepatu — sepenuhnya milik toko, terpisah
 * dari status kurir, dipakai untuk timeline produksi pesanan.
 */

namespace App\Enums;

/**
 * Tahap produksi internal. Ini 100% data milik toko — tidak bergantung kurir.
 * Alur: queued → cutting → stitching → soling → qc → ready_to_ship → shipped → delivered
 * (returned bisa terjadi setelah shipped)
 */
enum ProductionStage: string
{
    /** Pesanan tercatat, menunggu DP. */
    case Queued = 'queued';

    /** Tahap memola & memotong kulit. */
    case Cutting = 'cutting';

    /** Tahap menjahit upper. */
    case Stitching = 'stitching';

    /** Tahap memasang sol. */
    case Soling = 'soling';

    /** Tahap pemeriksaan mutu. */
    case QualityControl = 'qc';

    /** Lolos QC, siap diserahkan ke kurir. */
    case ReadyToShip = 'ready_to_ship';

    /** Paket sudah diserahkan ke kurir. */
    case Shipped = 'shipped';

    /** Paket diterima penerima. */
    case Delivered = 'delivered';

    /** Paket dikembalikan ke toko. */
    case Returned = 'returned';

    /**
     * Label singkat tahap ini untuk ditampilkan di UI.
     */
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

    /**
     * Deskripsi panjang tahap ini, menjelaskan apa yang terjadi di tahap tsb.
     */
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

    /**
     * Posisi tahap ini dalam urutan timeline (0-based). Tahap di luar
     * timeline (mis. Returned) dianggap berada di posisi awal.
     */
    public function index(): int
    {
        $index = array_search($this->value, array_map(fn (self $stage) => $stage->value, self::timeline()), true);

        return $index === false ? 0 : $index;
    }

    /**
     * Apakah tahap ini sudah sama atau lebih maju dari tahap lain.
     */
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

    /**
     * Daftar semua tahap dalam bentuk pasangan value/label untuk dropdown.
     *
     * @return list<array{value:string,label:string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $stage) => [
            'value' => $stage->value,
            'label' => $stage->label(),
        ], self::cases());
    }
}
