<?php

namespace App\Enums;

enum InventoryStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Delivered = 'delivered';
    case Revoked = 'revoked';

    public function label(): string
    {
        return __('admin.enums.inventory_status.' . $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Delivered => 'info',
            self::Revoked => 'danger',
        };
    }
}
