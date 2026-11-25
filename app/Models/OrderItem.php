<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'type', 'model_slug', 'design_id', 'design_signature', 'name', 'variant_summary', 'configuration', 'fit', 'foot_photo_path', 'fit_notes', 'size', 'quantity', 'base_price', 'add_ons', 'unit_total'];

    protected function casts(): array
    {
        return ['configuration' => 'array', 'fit' => 'array', 'base_price' => 'integer', 'add_ons' => 'integer', 'unit_total' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }
}
