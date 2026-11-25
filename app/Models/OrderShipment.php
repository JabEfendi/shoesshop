<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderShipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'provider', 'courier', 'service', 'tracking_number', 'status',
        'shipping_cost', 'destination_city', 'destination_postal_code',
        'shipped_at', 'delivered_at', 'last_synced_at', 'sync_failures', 'last_sync_error',
        'provider_payload',
    ];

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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderTrackingEvent::class)->orderByDesc('occurred_at');
    }

    public function hasTrackingNumber(): bool
    {
        return filled($this->tracking_number);
    }

    public function isDelivered(): bool
    {
        return $this->status === ShipmentStatus::Delivered;
    }
}
