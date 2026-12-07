<?php

/**
 * app/Models/Product.php
 * Produk sepatu yang dijual: nama, slug, harga dasar, berat, status
 * publikasi, beserta opsi kustomisasi yang tersedia untuk produk itu.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model produk katalog sepatu.
 */
class Product extends Model
{
    use HasFactory;

    /**
     * Semua kolom boleh diisi massal kecuali primary key.
     *
     * @var list<string>
     */
    protected $guarded = ['id'];

    /**
     * Cast kolom harga/berat ke integer dan flag publikasi ke boolean.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'base_price' => 'integer',
        'weight_grams' => 'integer',
        'published'  => 'boolean',
    ];

    /**
     * Relasi: produk punya banyak opsi kustomisasi (warna, material, dll).
     */
    public function customizationOptions(): HasMany
    {
        return $this->hasMany(CustomizationOption::class);
    }

    /**
     * Kelompokkan opsi kustomisasi berdasarkan kategorinya agar mudah
     * dirender per bagian di halaman konfigurator.
     *
     * @return array<string, list<array<string,mixed>>> kategori => daftar opsi
     */
    public function customizationByCategory(): array
    {
        return $this->customizationOptions
            ->groupBy('category')
            ->map(fn ($group) => $group->values()->all())
            ->toArray();
    }
}
