<?php

/**
 * app/Models/OrderItem.php
 * Satu baris item dalam order: sepatu preset atau custom, beserta ukuran,
 * konfigurasi kustom, harga dasar, add-on, dan total per unit.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model item order (line item) yang merinci produk yang dibeli.
 */
class OrderItem extends Model
{
    use HasFactory;

    /**
     * Kolom snapshot item order: identitas produk, desain kustom, ukuran,
     * jumlah, dan rincian harga. Harga disimpan saat checkout agar tidak
     * berubah walau harga produk berubah di kemudian hari.
     *
     * @var list<string>
     */
    protected $fillable = ['order_id', 'type', 'model_slug', 'design_id', 'design_signature', 'name', 'variant_summary', 'configuration', 'fit', 'foot_photo_path', 'fit_notes', 'size', 'quantity', 'base_price', 'add_ons', 'unit_total'];

    /**
     * Cast: konfigurasi & fit (JSON) jadi array; komponen harga jadi integer.
     */
    protected function casts(): array
    {
        return ['configuration' => 'array', 'fit' => 'array', 'base_price' => 'integer', 'add_ons' => 'integer', 'unit_total' => 'integer'];
    }

    /**
     * Relasi: item ini bagian dari satu order.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Relasi: item custom merujuk ke satu desain kustomisasi (null untuk preset).
     */
    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }
}
