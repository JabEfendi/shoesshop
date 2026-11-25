<?php

namespace App\Models;

use App\Enums\ProductionStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'number', 'user_id', 'status', 'production_stage', 'production_stage_updated_at',
        'payment_status', 'payment_method', 'payment_provider', 'payment_expires_at',
        'dp_paid_at', 'paid_at', 'cancelled_at', 'cancel_reason', 'shipping_method', 'shipping_courier',
        'shipping_service', 'shipping_etd',
        'shipping_price', 'subtotal', 'total', 'dp_amount', 'recipient_name', 'phone',
        'address', 'city', 'postal_code', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'shipping_price' => 'integer',
            'subtotal' => 'integer',
            'total' => 'integer',
            'dp_amount' => 'integer',
            'production_stage' => ProductionStage::class,
            'production_stage_updated_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'dp_paid_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(OrderShipment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function latestDpPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('type', Payment::TYPE_DP)->latestOfMany();
    }

    public function latestSettlementPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('type', Payment::TYPE_SETTLEMENT)->latestOfMany();
    }
}
