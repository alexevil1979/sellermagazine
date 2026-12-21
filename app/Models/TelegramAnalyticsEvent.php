<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramAnalyticsEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'telegram_id',
        'customer_id',
        'channel',
        'event_name',
        'locale',
        'category_id',
        'product_id',
        'order_id',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'telegram_id' => 'integer',
            'customer_id' => 'integer',
            'category_id' => 'integer',
            'product_id' => 'integer',
            'order_id' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
