<?php

namespace App\Models;

use App\Enums\DeliveryMode;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_name_snapshot',
        'sku_snapshot',
        'region_snapshot',
        'denomination_snapshot',
        'quantity',
        'unit_price_usd',
        'total_price_usd',
        'delivery_mode',
        'delivered_quantity',
        'customer_fields',
        'external_order_id',
        'external_status',
    ];

    protected function casts(): array
    {
        return [
            'product_name_snapshot' => 'array',
            'quantity' => 'integer',
            'unit_price_usd' => 'decimal:2',
            'total_price_usd' => 'decimal:2',
            'delivery_mode' => DeliveryMode::class,
            'delivered_quantity' => 'integer',
            'customer_fields' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function digitalInventory(): HasMany
    {
        return $this->hasMany(DigitalInventory::class);
    }
}
