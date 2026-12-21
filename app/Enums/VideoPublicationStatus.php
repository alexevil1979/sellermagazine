<?php

namespace App\Enums;

enum VideoPublicationStatus: string
{
    case Planned = 'planned';
    case AwaitingApproval = 'awaiting_approval';
    case Approved = 'approved';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::AwaitingApproval => 'Awaiting Approval',
            self::Approved => 'Approved',
            self::Published => 'Published',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::AwaitingApproval => 'warning',
            self::Approved => 'info',
            self::Published => 'success',
            self::Cancelled => 'danger',
        };
    }
}
