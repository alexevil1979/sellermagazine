<?php

namespace App\Enums;

enum DeliveryMode: string
{
    case Auto = 'auto';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Automatic',
            self::Manual => 'Manual',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Auto => 'success',
            self::Manual => 'warning',
        };
    }
}
