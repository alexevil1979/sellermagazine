<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncPendingPaymentsCommand extends Command
{
    protected $signature = 'payments:sync-pending';
    protected $description = 'Verify pending FKWallet/FreeKassa payments via server API and cancel expired unpaid orders';

    public function handle(PaymentGatewayManager $gatewayManager, OrderService $orderService): int
    {
        $pendingPayments = Payment::query()
            ->with('order')
            ->where('status', PaymentStatus::Pending->value)
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        $synced = 0;
        foreach ($pendingPayments as $payment) {
            try {
                $gatewayManager->syncPaymentStatus($payment);
                $synced++;
            } catch (Throwable $e) {
                Log::warning('Pending payment sync skipped/failed', [
                    'payment_id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $expiredOrders = Order::query()
            ->where('status', OrderStatus::PendingPayment->value)
            ->where('payment_status', PaymentStatus::Pending->value)
            ->where('created_at', '<=', now()->subHours(2))
            ->whereDoesntHave('payments', fn ($q) => $q->where(function ($sub) {
                $sub->whereNull('expires_at')->orWhere('expires_at', '>', now());
            }))
            ->get();

        $cancelled = 0;
        foreach ($expiredOrders as $order) {
            try {
                $orderService->transitionStatus(
                    order: $order,
                    toStatus: OrderStatus::Cancelled,
                    comment: 'Auto-cancelled after payment window expired',
                    actorType: 'system',
                );
                app(\App\Services\Notifications\NotificationService::class)
                    ->notifyPaymentFailed($order->fresh(), 'Payment window expired (2 hours).');
                $cancelled++;
            } catch (Throwable $e) {
                Log::warning('Failed cancelling expired unpaid order', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("Synced {$synced} pending payments; cancelled {$cancelled} expired orders.");

        return self::SUCCESS;
    }
}
