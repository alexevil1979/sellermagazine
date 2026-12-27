<?php

namespace App\Enums;

enum CustomerStatus: string
{
    case Active = 'active';
    case Vip = 'vip';
    case Flagged = 'flagged';
    case Blocked = 'blocked';

    public function label(): string
    {
        return __('admin.enums.customer_status.' . $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Vip => 'primary',
            self::Flagged => 'warning',
            self::Blocked => 'danger',
        };
    }
}
