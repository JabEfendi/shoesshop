<?php

/**
 * app/Models/Address.php
 * Menyimpan alamat pengiriman milik satu user; satu user bisa punya banyak
 * alamat dan menandai salah satu sebagai alamat default saat checkout.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model alamat pengiriman yang terhubung ke satu user.
 */
class Address extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi massal saat menyimpan alamat baru.
     *
     * @var list<string>
     */
    protected $fillable = [
        'label',
        'recipient_name',
        'phone',
        'address',
        'city',
        'postal_code',
        'is_default',
    ];

    /**
     * Cast kolom ke tipe asli: is_default jadi boolean.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_default' => 'boolean',
    ];

    /**
     * Relasi: alamat ini dimiliki oleh satu user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
