<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_id',
        'customer_email',
        'customer_telegram',
        'telegram_user_id',
        'status',
        'payment_status',
        'delivery_status',
        'subtotal_usd',
        'total_usd',
        'currency',
        'fkwallet_payment_id',
        'public_access_token_hash',
        'idempotency_key',
        'locale',
        'source',
        'client_ip',
        'user_agent',
        'customer_notes',
        'admin_notes',
        'is_demo',
        'paid_at',
        'delivered_at',
        'cancelled_at',
    ];

    protected $hidden = [
        'public_access_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'delivery_status' => DeliveryStatus::class,
            'subtotal_usd' => 'decimal:2',
            'total_usd' => 'decimal:2',
            'is_demo' => 'boolean',
            'paid_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentEvents(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_demo', false);
    }
}
