<?php

/**
 * app/Models/OrderTrackingEvent.php
 * Model satu kejadian pelacakan pengiriman (snapshot status + lokasi + waktu) milik sebuah OrderShipment.
 */

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * OrderTrackingEvent
 * Menyimpan riwayat pelacakan kurir per shipment. Tiap baris = satu event (mis. "diterima gudang").
 */
class OrderTrackingEvent extends Model
{
    use HasFactory;

    /** Kolom yang boleh diisi massal: status, deskripsi, lokasi, waktu, sumber, kunci dedupe, dan payload mentah. */
    protected $fillable = [
        'order_shipment_id', 'status', 'description', 'location',
        'occurred_at', 'source', 'dedupe_key', 'raw',
    ];

    /**
     * Casting atribut: status → Enum ShipmentStatus, occurred_at → datetime, raw → array.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'occurred_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    /**
     * Relasi ke shipment induk tempat event pelacakan ini menempel.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(OrderShipment::class, 'order_shipment_id');
    }
}
