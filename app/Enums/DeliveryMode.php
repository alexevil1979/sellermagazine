<?php

namespace App\Enums;

enum DeliveryMode: string
{
    case Auto = 'auto';
    case Manual = 'manual';
    case FkWalletApi = 'fkwallet_api';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Automatic',
            self::Manual => 'Manual',
            self::FkWalletApi => 'FKWallet Instant API',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Auto => 'success',
            self::Manual => 'warning',
            self::FkWalletApi => 'info',
        };
    }
}
