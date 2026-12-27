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
        return __('admin.enums.order_status.' . $this->value);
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
