<?php

namespace App\Models;

use App\Enums\InventoryStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalInventory extends Model
{
    use HasFactory;

    protected $table = 'digital_inventory';

    protected $fillable = [
        'product_id',
        'supplier_purchase_id',
        'code_encrypted',
        'code_hash',
        'code_mask',
        'status',
        'order_item_id',
        'reserved_at',
        'delivered_at',
        'delivered_by',
        'notes',
        'is_demo',
    ];

    protected $hidden = [
        'code_encrypted',
        'code_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => InventoryStatus::class,
            'reserved_at' => 'datetime',
            'delivered_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplierPurchase(): BelongsTo
    {
        return $this->belongsTo(SupplierPurchase::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function deliveredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', InventoryStatus::Available->value);
    }

    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_demo', false);
    }
}
