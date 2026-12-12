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
        return match ($this) {
            self::Active => 'Active',
            self::Vip => 'VIP',
            self::Flagged => 'Flagged',
            self::Blocked => 'Blocked',
        };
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
