<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'customer_id',
        'order_id',
        'email',
        'telegram',
        'telegram_user_id',
        'subject',
        'message',
        'attachment_path',
        'status',
        'priority',
        'assigned_to',
        'locale',
        'source',
        'external_message_id',
        'imap_uid',
        'ai_analysis',
        'ai_analyzed_at',
        'admin_tg_message_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'ai_analysis' => 'array',
            'ai_analyzed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class)->orderBy('id');
    }
}
