<?php

/**
 * app/Models/Payment.php
 * Catatan pembayaran order: DP atau pelunasan, status, nominal, token
 * gateway, dan siapa admin yang memverifikasi pembayaran manual.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model transaksi pembayaran yang terhubung ke satu order.
 */
class Payment extends Model
{
    use HasFactory;

    /** Jenis pembayaran: uang muka (DP). */
    public const TYPE_DP = 'dp';

    /** Jenis pembayaran: pelunasan sisa tagihan. */
    public const TYPE_SETTLEMENT = 'settlement';

    /** Status pembayaran: menunggu pembayaran. */
    public const STATUS_PENDING = 'pending';

    /** Status pembayaran: sudah dibayar/lunas. */
    public const STATUS_PAID = 'paid';

    /** Status pembayaran: kedaluwarsa sebelum dibayar. */
    public const STATUS_EXPIRED = 'expired';

    /** Status pembayaran: gagal diproses. */
    public const STATUS_FAILED = 'failed';

    /** Status pembayaran: dana dikembalikan. */
    public const STATUS_REFUNDED = 'refunded';

    /**
     * Kolom pembayaran, termasuk token/redirect gateway dan payload mentah.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'type',
        'provider',
        'external_id',
        'status',
        'amount',
        'snap_token',
        'redirect_url',
        'expires_at',
        'paid_at',
        'verified_by',
        'verified_at',
        'note',
        'raw_payload',
    ];

    /**
     * Cast kolom: nominal integer, waktu jadi datetime, payload jadi array.
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    /**
     * Relasi: pembayaran ini milik satu order.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi: admin (user) yang memverifikasi pembayaran manual.
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Apakah pembayaran masih menunggu penyelesaian.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
