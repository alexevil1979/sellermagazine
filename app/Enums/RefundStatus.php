<?php

namespace App\Enums;

enum RefundStatus: string
{
    case Requested = 'requested';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';

    public function label(): string
    {
        return __('admin.enums.refund_status.' . $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Requested => 'warning',
            self::UnderReview => 'info',
            self::Approved => 'primary',
            self::Rejected => 'danger',
            self::Completed => 'success',
        };
    }
}
