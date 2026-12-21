<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramCartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'telegram_user_id',
        'product_id',
        'quantity',
        'region_confirmed',
        'customer_fields',
    ];

    protected function casts(): array
    {
        return [
            'telegram_user_id' => 'integer',
            'product_id' => 'integer',
            'quantity' => 'integer',
            'region_confirmed' => 'boolean',
            'customer_fields' => 'array',
        ];
    }

    public function telegramUser(): BelongsTo
    {
        return $this->belongsTo(TelegramUser::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
