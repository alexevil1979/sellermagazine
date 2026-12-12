<?php

namespace App\Models;

use App\Enums\RefundStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'payment_id',
        'customer_id',
        'amount_usd',
        'currency',
        'reason',
        'status',
        'decision_notes',
        'provider_refund_id',
        'requested_by_type',
        'processed_by',
        'processed_at',
        'history',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'amount_usd' => 'decimal:2',
            'status' => RefundStatus::class,
            'processed_at' => 'datetime',
            'history' => 'array',
            'is_demo' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_demo', false);
    }
}
