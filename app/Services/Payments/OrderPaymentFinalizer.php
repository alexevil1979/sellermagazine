<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Audit\AuditLogService;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderPaymentFinalizer
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DigitalDeliveryService $deliveryService,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Atomically verify and transition a paid order & payment record.
     *
     * @param  array<string, mixed>  $rawPayload
     * @return array{order: Order, payment: Payment, transitioned: bool}
     */
    public function finalize(
        Order $order,
        ?Payment $payment,
        ?string $externalTxId,
        ?string $feeUsd,
        array $rawPayload,
        string $provider = 'fk_merchant',
        string $actorType = 'webhook',
    ): array {
        return DB::transaction(function () use ($order, $payment, $externalTxId, $feeUsd, $rawPayload, $provider, $actorType): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            $lockedPayment = $payment
                ? Payment::query()->lockForUpdate()->findOrFail($payment->id)
                : Payment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->where('provider', $provider)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

            if (! $lockedPayment && $payment === null) {
                $lockedPayment = Payment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();
            }

            if (! $lockedPayment) {
                $lockedPayment = Payment::create([
                    'order_id' => $lockedOrder->id,
                    'provider' => $provider,
                    'idempotency_key' => 'wh_' . $lockedOrder->order_number . '_' . Str::lower(Str::random(8)),
                    'amount_usd' => $lockedOrder->total_usd,
                    'currency' => $lockedOrder->currency ?: 'USD',
                    'status' => PaymentStatus::Pending,
                    'is_demo' => (bool) $lockedOrder->is_demo,
                ]);
            }

            if ($lockedPayment->status === PaymentStatus::Paid || $lockedOrder->status->isPaidState()) {
                return [
                    'order' => $lockedOrder,
                    'payment' => $lockedPayment,
                    'transitioned' => false,
                ];
            }

            if ($externalTxId !== null && $externalTxId !== '') {
                $duplicateTx = Payment::query()
                    ->where('provider_transaction_id', $externalTxId)
                    ->where('id', '!=', $lockedPayment->id)
                    ->exists();

                if ($duplicateTx) {
                    return [
                        'order' => $lockedOrder,
                        'payment' => $lockedPayment,
                        'transitioned' => false,
                    ];
                }
            }

            $lockedPayment->update([
                'provider' => $lockedPayment->provider ?: $provider,
                'provider_transaction_id' => ($externalTxId !== null && $externalTxId !== '')
                    ? $externalTxId
                    : $lockedPayment->provider_transaction_id,
                'fee_usd' => $feeUsd ?? $lockedPayment->fee_usd,
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'raw_response' => $rawPayload,
            ]);

            if ($externalTxId !== null && $externalTxId !== '') {
                $lockedOrder->update(['fkwallet_payment_id' => $externalTxId]);
            }

            if ($lockedOrder->status === OrderStatus::New) {
                $lockedOrder = $this->orderService->transitionStatus(
                    order: $lockedOrder,
                    toStatus: OrderStatus::PendingPayment,
                    comment: 'Auto-advancing order on server payment confirmation',
                    actorType: $actorType,
                );
            } elseif ($lockedOrder->status === OrderStatus::PaymentFailed) {
                $lockedOrder = $this->orderService->transitionStatus(
                    order: $lockedOrder,
                    toStatus: OrderStatus::PendingPayment,
                    comment: 'Payment recovered via verified webhook',
                    actorType: $actorType,
                );
            }

            $paidOrder = $this->orderService->transitionStatus(
                order: $lockedOrder,
                toStatus: OrderStatus::Paid,
                comment: "Verified payment ({$provider}, tx: " . ($externalTxId ?: 'n/a') . ')',
                actorType: $actorType,
            );

            $this->auditLogService->log(
                action: 'payment.verified',
                auditable: $lockedPayment,
                newValues: [
                    'order_number' => $paidOrder->order_number,
                    'provider' => $provider,
                    'provider_transaction_id' => $externalTxId,
                    'amount_usd' => $lockedPayment->amount_usd,
                ],
                actorType: $actorType,
            );

            return [
                'order' => $paidOrder,
                'payment' => $lockedPayment->fresh(),
                'transitioned' => true,
            ];
        });
    }

    /**
     * Finalize and run post-commit notifications + digital delivery once.
     *
     * @param  array<string, mixed>  $rawPayload
     * @return array{order: Order, payment: Payment, transitioned: bool}
     */
    public function finalizeAndFulfill(
        Order $order,
        ?Payment $payment,
        ?string $externalTxId,
        ?string $feeUsd,
        array $rawPayload,
        string $provider = 'fk_merchant',
        string $actorType = 'webhook',
    ): array {
        $result = $this->finalize(
            order: $order,
            payment: $payment,
            externalTxId: $externalTxId,
            feeUsd: $feeUsd,
            rawPayload: $rawPayload,
            provider: $provider,
            actorType: $actorType,
        );

        if ($result['transitioned']) {
            $this->notifications->notifyOrderPaid($result['order']);
            $this->deliveryService->fulfillOrder($result['order']);
        }

        return $result;
    }
}
