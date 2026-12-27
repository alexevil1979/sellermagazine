<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Delivered = 'delivered';
    case ManualRequired = 'manual_required';
    case Failed = 'failed';

    public function label(): string
    {
        return __('admin.enums.delivery_status.' . $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Processing => 'info',
            self::Delivered => 'success',
            self::ManualRequired => 'warning',
            self::Failed => 'danger',
        };
    }
}
