<?php

namespace App\Enums;

enum OrderStatus: string
{
    case New = 'new';
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Delivered = 'delivered';
    case PaymentFailed = 'payment_failed';
    case Cancelled = 'cancelled';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';
    case ManualReview = 'manual_review';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::PendingPayment => 'Pending Payment',
            self::Paid => 'Paid',
            self::Processing => 'Processing',
            self::Delivered => 'Delivered',
            self::PaymentFailed => 'Payment Failed',
            self::Cancelled => 'Cancelled',
            self::RefundPending => 'Refund Pending',
            self::Refunded => 'Refunded',
            self::ManualReview => 'Manual Review',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::PendingPayment => 'warning',
            self::Paid => 'info',
            self::Processing => 'primary',
            self::Delivered => 'success',
            self::PaymentFailed => 'danger',
            self::Cancelled => 'gray',
            self::RefundPending => 'warning',
            self::Refunded => 'danger',
            self::ManualReview => 'warning',
        };
    }

    public function isPaidState(): bool
    {
        return in_array($this, [
            self::Paid,
            self::Processing,
            self::Delivered,
            self::ManualReview,
            self::RefundPending,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [
            self::Cancelled,
            self::Refunded,
        ], true);
    }
}
