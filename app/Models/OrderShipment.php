<?php

/**
 * app/Models/OrderShipment.php
 * Data pengiriman satu order: kurir, resi, status kirim ternormalisasi,
 * biaya kirim, dan metadata sinkronisasi dari provider tracking.
 */

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model pengiriman yang menyimpan status kurir dan histori sinkronisasinya.
 */
class OrderShipment extends Model
{
    use HasFactory;

    /**
     * Kolom data pengiriman, termasuk payload mentah provider dan
     * penghitung kegagalan sinkronisasi untuk backoff.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id', 'provider', 'courier', 'service', 'tracking_number', 'status',
        'shipping_cost', 'destination_city', 'destination_postal_code',
        'shipped_at', 'delivered_at', 'last_synced_at', 'sync_failures', 'last_sync_error',
        'provider_payload',
    ];

    /**
     * Cast kolom: status jadi enum ShipmentStatus, payload jadi array,
     * biaya jadi integer, dan waktu jadi datetime.
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'shipping_cost' => 'integer',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'sync_failures' => 'integer',
            'provider_payload' => 'array',
        ];
    }

    /**
     * Relasi: pengiriman ini milik satu order.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi: pengiriman punya banyak event tracking, terbaru di awal
     * berdasarkan waktu kejadian.
     */
    public function events(): HasMany
    {
        return $this->hasMany(OrderTrackingEvent::class)->orderByDesc('occurred_at');
    }

    /**
     * Apakah shipment sudah punya nomor resi/AWB yang terisi.
     */
    public function hasTrackingNumber(): bool
    {
        return filled($this->tracking_number);
    }

    /**
     * Apakah status pengiriman sudah sampai ke penerima.
     */
    public function isDelivered(): bool
    {
        return $this->status === ShipmentStatus::Delivered;
    }
}
