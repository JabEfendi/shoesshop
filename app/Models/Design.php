<?php

/**
 * app/Models/Design.php
 * Menyimpan konfigurasi sepatu hasil kustomisasi (desain 3D) berdasarkan
 * signature unik, sehingga pesanan dengan desain sama tidak terduplikasi.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model desain kustom: fingerprint konfigurasi + isi konfigurasi mentah.
 */
class Design extends Model
{
    use HasFactory;

    /**
     * Kolom yang boleh diisi massal saat menyimpan desain.
     *
     * @var list<string>
     */
    protected $fillable = ['signature', 'model_slug', 'configuration'];

    /**
     * Cast: kolom configuration disimpan sebagai JSON lalu dibaca jadi array.
     */
    protected function casts(): array
    {
        return ['configuration' => 'array'];
    }

    /**
     * Relasi: satu desain bisa dipakai oleh banyak item order.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
