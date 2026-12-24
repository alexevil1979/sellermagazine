<?php

namespace App\Console\Commands;

use App\Enums\DeliveryMode;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Delivery\DigitalDeliveryService;
use Illuminate\Console\Command;

class RetryFKWalletFulfillmentCommand extends Command
{
    protected $signature = 'orders:retry-fkwallet-fulfillment';

    protected $description = 'Retry pending FKWallet API deliveries once wallet balance is funded by auto-payout';

    public function handle(DigitalDeliveryService $deliveryService): int
    {
        $orders = Order::query()
            ->where('status', OrderStatus::Processing->value)
            ->whereHas('items', function ($q): void {
                $q->where('delivery_mode', DeliveryMode::FkWalletApi->value)
                    ->whereColumn('delivered_quantity', '<', 'quantity');
            })
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No pending FKWallet API orders waiting for balance.');

            return self::SUCCESS;
        }

        $delivered = 0;
        $waiting = 0;
        $escalated = 0;

        foreach ($orders as $idx => $order) {
            if ($idx > 0) {
                usleep(350000);
            }

            $updated = $deliveryService->fulfillOrder($order);

            match ($updated->status) {
                OrderStatus::Delivered => $delivered++,
                OrderStatus::ManualReview => $escalated++,
                default => $waiting++,
            };
        }

        $this->info("Retried {$orders->count()} orders: delivered={$delivered}, waiting={$waiting}, escalated_manual={$escalated}.");

        return self::SUCCESS;
    }
}
