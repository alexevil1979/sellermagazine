<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TelegramUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'telegram_id',
        'customer_id',
        'username',
        'first_name',
        'last_name',
        'language_code',
        'preferred_locale',
        'contact_name',
        'contact_email',
        'contact_telegram',
        'state',
        'state_payload',
        'nav_stack',
        'last_bot_message_id',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'telegram_id' => 'integer',
            'customer_id' => 'integer',
            'state_payload' => 'array',
            'nav_stack' => 'array',
            'last_bot_message_id' => 'integer',
            'last_active_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(TelegramCartItem::class);
    }

    public function pushNav(string $route): void
    {
        $stack = is_array($this->nav_stack) ? $this->nav_stack : [];
        if (end($stack) !== $route) {
            $stack[] = $route;
        }
        if (count($stack) > 12) {
            $stack = array_slice($stack, -12);
        }
        $this->nav_stack = array_values($stack);
        $this->save();
    }

    public function popNav(): ?string
    {
        $stack = is_array($this->nav_stack) ? $this->nav_stack : [];
        if ($stack === []) {
            return null;
        }
        // Pop current screen
        array_pop($stack);
        $previous = $stack !== [] ? end($stack) : null;
        $this->nav_stack = array_values($stack);
        $this->save();

        return is_string($previous) ? $previous : null;
    }

    public function clearState(): void
    {
        $this->state = null;
        $this->state_payload = null;
        $this->save();
    }

    public function setState(string $state, array $payload = []): void
    {
        $this->state = $state;
        $this->state_payload = $payload;
        $this->save();
    }

    public function displayContact(): string
    {
        if (! empty($this->contact_telegram)) {
            return $this->contact_telegram;
        }

        if (! empty($this->username)) {
            return '@' . ltrim($this->username, '@');
        }

        return 'tg:' . $this->telegram_id;
    }

    public function displayName(): string
    {
        if (! empty($this->contact_name)) {
            return $this->contact_name;
        }

        $full = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        if ($full !== '') {
            return $full;
        }

        if (! empty($this->username)) {
            return '@' . ltrim($this->username, '@');
        }

        return 'Customer #' . $this->telegram_id;
    }
}
