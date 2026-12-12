<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Services\Orders\OrderStateMachine;
use PHPUnit\Framework\TestCase;

class OrderStateMachineTest extends TestCase
{
    public function test_allows_valid_order_lifecycle_transitions(): void
    {
        $machine = new OrderStateMachine();

        $this->assertTrue($machine->canTransition(OrderStatus::New, OrderStatus::PendingPayment));
        $this->assertTrue($machine->canTransition(OrderStatus::PendingPayment, OrderStatus::Paid));
        $this->assertTrue($machine->canTransition(OrderStatus::Paid, OrderStatus::Processing));
        $this->assertTrue($machine->canTransition(OrderStatus::Processing, OrderStatus::Delivered));
        $this->assertTrue($machine->canTransition(OrderStatus::Delivered, OrderStatus::RefundPending));
        $this->assertTrue($machine->canTransition(OrderStatus::RefundPending, OrderStatus::Refunded));
        $this->assertTrue($machine->canTransition(OrderStatus::PendingPayment, OrderStatus::PaymentFailed));
        $this->assertTrue($machine->canTransition(OrderStatus::PaymentFailed, OrderStatus::PendingPayment));
        $this->assertTrue($machine->canTransition(OrderStatus::ManualReview, OrderStatus::Delivered));
    }

    public function test_rejects_invalid_transitions_with_exception(): void
    {
        $machine = new OrderStateMachine();

        $invalidPairs = [
            [OrderStatus::New, OrderStatus::Delivered],
            [OrderStatus::New, OrderStatus::Paid],
            [OrderStatus::Cancelled, OrderStatus::Paid],
            [OrderStatus::Refunded, OrderStatus::Delivered],
            [OrderStatus::Delivered, OrderStatus::New],
        ];

        foreach ($invalidPairs as [$from, $to]) {
            $this->assertFalse($machine->canTransition($from, $to));
            try {
                $machine->assertCanTransition($from, $to);
                $this->fail("Expected InvalidOrderTransitionException for {$from->value} -> {$to->value}");
            } catch (InvalidOrderTransitionException $e) {
                $this->assertStringContainsString($from->value, $e->getMessage());
                $this->assertStringContainsString($to->value, $e->getMessage());
            }
        }
    }
}
