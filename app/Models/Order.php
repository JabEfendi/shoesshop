<?php

/**
 * app/Models/Order.php
 * Model utama pesanan: menyimpan identitas, alamat, rincian pembayaran
 * (DP/pelunasan), tahap produksi internal, dan data pengiriman sebuah order.
 */

namespace App\Models;

use App\Enums\ProductionStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model pesanan sepatu, jantung alur checkout → produksi → pengiriman.
 */
class Order extends Model
{
    use HasFactory;

    /**
     * Kolom snapshot pesanan: nomor invoice, status pembayaran/produksi,
     * alamat penerima, dan rincian biaya. Nilai rupiah disimpan sebagai
     * integer (tanpa desimal) agar aman dari pembulatan.
     *
     * @var list<string>
     */
    protected $fillable = [
        'number', 'user_id', 'status', 'production_stage', 'production_stage_updated_at',
        'payment_status', 'payment_method', 'payment_provider', 'payment_expires_at',
        'dp_paid_at', 'paid_at', 'cancelled_at', 'cancel_reason', 'shipping_method', 'shipping_courier',
        'shipping_service', 'shipping_etd',
        'shipping_price', 'subtotal', 'total', 'dp_amount', 'recipient_name', 'phone',
        'address', 'city', 'postal_code', 'notes',
    ];

    /**
     * Cast kolom penting: enum tahap produksi, angka rupiah ke integer,
     * dan berbagai kolom waktu ke datetime.
     */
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

    /**
     * Relasi: order ini dimiliki satu user (pemesan).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi: order punya banyak item (sepatu preset / custom).
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Relasi: order punya satu data pengiriman (kurir + resi).
     */
    public function shipment(): HasOne
    {
        return $this->hasOne(OrderShipment::class);
    }

    /**
     * Relasi: order punya banyak pembayaran (DP, pelunasan), terbaru di awal.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /**
     * Relasi: pembayaran DP terakhir milik order ini (latestOfMany).
     */
    public function latestDpPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('type', Payment::TYPE_DP)->latestOfMany();
    }

    /**
     * Relasi: pembayaran pelunasan terakhir milik order ini (latestOfMany).
     */
    public function latestSettlementPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('type', Payment::TYPE_SETTLEMENT)->latestOfMany();
    }
}
