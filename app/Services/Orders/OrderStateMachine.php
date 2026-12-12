<?php

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransitionException;

class OrderStateMachine
{
    /**
     * Allowed state transitions for order lifecycle.
     *
     * @var array<string, list<string>>
     */
    private const TRANSITIONS = [
        'new' => ['pending_payment', 'cancelled'],
        'pending_payment' => ['paid', 'payment_failed', 'cancelled', 'manual_review'],
        'payment_failed' => ['pending_payment', 'cancelled'],
        'paid' => ['processing', 'delivered', 'manual_review', 'refund_pending'],
        'processing' => ['delivered', 'manual_review', 'refund_pending'],
        'manual_review' => ['paid', 'processing', 'delivered', 'cancelled', 'refund_pending'],
        'delivered' => ['refund_pending'],
        'refund_pending' => ['refunded', 'manual_review'],
        'refunded' => [],
        'cancelled' => [],
    ];

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    public function assertCanTransition(OrderStatus $from, OrderStatus $to): void
    {
        if (! $this->canTransition($from, $to)) {
            throw new InvalidOrderTransitionException($from, $to);
        }
    }

    /**
     * @return list<OrderStatus>
     */
    public function allowedTargets(OrderStatus $from): array
    {
        $allowed = self::TRANSITIONS[$from->value] ?? [];

        return array_map(
            fn (string $status): OrderStatus => OrderStatus::from($status),
            $allowed
        );
    }
}
