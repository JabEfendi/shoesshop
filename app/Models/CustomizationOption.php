<?php

/**
 * app/Models/CustomizationOption.php
 * Satu pilihan kustomisasi (mis. warna jahitan, jenis kulit) milik sebuah
 * product, lengkap dengan tambahan harga dan penanda pilihan default.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model opsi kustomisasi sepatu yang digabungkan ke harga akhir item.
 */
class CustomizationOption extends Model
{
    use HasFactory;

    /**
     * Semua kolom boleh diisi massal kecuali primary key.
     *
     * @var list<string>
     */
    protected $guarded = ['id'];

    /**
     * Cast angka dan flag ke tipe asli.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price_addition' => 'integer',
        'sort_order'     => 'integer',
        'is_default'     => 'boolean',
    ];

    /**
     * Kategori elemen sepatu yang bisa dikustomisasi → label yang tampil ke user.
     */
    public const CATEGORIES = [
        'material_upper' => 'Kulit Upper',
        'sole'           => 'Sol Luar',
        'insole'         => 'Sol Dalam',
        'laces'          => 'Tali Sepatu',
        'hardware'       => 'Aksesoris Logam',
        'stitching'      => 'Warna Jahitan',
    ];

    /**
     * Relasi: opsi ini dimiliki oleh satu product.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Accessor `category_label`: label kategori yang ramah dibaca, dengan
     * fallback ke nilai mentah bila kategori belum terdaftar di CATEGORIES.
     */
    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }
}
