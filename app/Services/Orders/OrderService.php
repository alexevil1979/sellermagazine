<?php

namespace App\Services\Orders;

use App\Enums\DeliveryMode;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OutOfStockException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    public function __construct(
        private readonly OrderStateMachine $stateMachine,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Create a new order from requested product IDs and quantities.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     * @return array{order: Order, public_token: string}
     */
    public function createOrder(
        Customer $customer,
        array $items,
        string $locale = 'en',
        ?string $clientIp = null,
        ?string $userAgent = null,
        ?string $customerNotes = null,
    ): array {
        if ($items === []) {
            throw new InvalidArgumentException('Order must contain at least one item.');
        }

        return DB::transaction(function () use ($customer, $items, $locale, $clientIp, $userAgent, $customerNotes) {
            $subtotal = '0.00';
            $resolvedItems = [];
            $isDemoOrder = false;

            foreach ($items as $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $quantity = (int) ($line['quantity'] ?? 0);

                if ($productId <= 0 || $quantity <= 0) {
                    throw new InvalidArgumentException('Each order item must have a valid product_id and positive quantity.');
                }

                /** @var Product $product */
                $product = Product::query()->lockForUpdate()->findOrFail($productId);

                if (! $product->is_active) {
                    throw new OutOfStockException("Product [{$product->sku}] is not active.");
                }

                if ($product->delivery_mode === DeliveryMode::Auto) {
                    $available = $product->availableInventory()->count();
                    if ($available < $quantity) {
                        throw new OutOfStockException("Insufficient stock for [{$product->sku}]: requested {$quantity}, available {$available}.");
                    }
                } elseif ($product->delivery_mode === DeliveryMode::Manual && ! $product->manual_in_stock) {
                    throw new OutOfStockException("Manual product [{$product->sku}] is currently out of stock.");
                }

                $unitPrice = number_format((float) $product->price_usd, 2, '.', '');
                $lineTotal = bcmul($unitPrice, (string) $quantity, 2);
                $subtotal = bcadd($subtotal, $lineTotal, 2);

                if ($product->is_demo) {
                    $isDemoOrder = true;
                }

                $resolvedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'customer_fields' => ! empty($line['customer_fields']) && is_array($line['customer_fields'])
                        ? $line['customer_fields']
                        : null,
                ];
            }

            $plainToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $plainToken);

            $order = Order::create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'customer_id' => $customer->id,
                'customer_email' => $customer->email,
                'customer_telegram' => $customer->telegram,
                'status' => OrderStatus::New,
                'payment_status' => PaymentStatus::Pending,
                'delivery_status' => DeliveryStatus::Pending,
                'subtotal_usd' => $subtotal,
                'total_usd' => $subtotal,
                'currency' => config('store.currency', 'USD'),
                'public_access_token_hash' => $tokenHash,
                'locale' => $locale,
                'client_ip' => $clientIp,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 512) : null,
                'customer_notes' => $customerNotes,
                'is_demo' => $isDemoOrder,
            ]);

            foreach ($resolvedItems as $row) {
                /** @var Product $product */
                $product = $row['product'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'sku_snapshot' => $product->sku,
                    'region_snapshot' => $product->region,
                    'denomination_snapshot' => $product->denomination,
                    'quantity' => $row['quantity'],
                    'unit_price_usd' => $row['unit_price'],
                    'total_price_usd' => $row['line_total'],
                    'delivery_mode' => $product->delivery_mode->value,
                    'delivered_quantity' => 0,
                    'customer_fields' => $row['customer_fields'],
                ]);
            }

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => OrderStatus::New->value,
                'actor_type' => 'customer',
                'changed_by_user_id' => null,
                'comment' => 'Order created',
                'created_at' => now(),
            ]);

            $this->auditLogService->log(
                action: 'order.created',
                auditable: $order,
                newValues: [
                    'order_number' => $order->order_number,
                    'total_usd' => $order->total_usd,
                    'status' => OrderStatus::New->value,
                    'is_demo' => $order->is_demo,
                ],
                actorType: 'customer',
            );

            return [
                'order' => $order->load('items'),
                'public_token' => $plainToken,
            ];
        });
    }

    public function transitionStatus(
        Order $order,
        OrderStatus $toStatus,
        ?string $comment = null,
        ?User $actor = null,
        string $actorType = 'system',
    ): Order {
        return DB::transaction(function () use ($order, $toStatus, $comment, $actor, $actorType) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $fromStatus = $lockedOrder->status;

            $this->stateMachine->assertCanTransition($fromStatus, $toStatus);

            $updates = ['status' => $toStatus];

            if ($toStatus === OrderStatus::Paid) {
                $updates['payment_status'] = PaymentStatus::Paid;
                $updates['paid_at'] = $lockedOrder->paid_at ?? now();
            } elseif ($toStatus === OrderStatus::PaymentFailed) {
                $updates['payment_status'] = PaymentStatus::Failed;
            } elseif ($toStatus === OrderStatus::Processing) {
                $updates['delivery_status'] = DeliveryStatus::Processing;
            } elseif ($toStatus === OrderStatus::Delivered) {
                $updates['delivery_status'] = DeliveryStatus::Delivered;
                $updates['delivered_at'] = $lockedOrder->delivered_at ?? now();
            } elseif ($toStatus === OrderStatus::ManualReview) {
                $updates['delivery_status'] = DeliveryStatus::ManualRequired;
            } elseif ($toStatus === OrderStatus::Cancelled) {
                $updates['cancelled_at'] = $lockedOrder->cancelled_at ?? now();
                if ($lockedOrder->payment_status === PaymentStatus::Pending) {
                    $updates['payment_status'] = PaymentStatus::Cancelled;
                }
            } elseif ($toStatus === OrderStatus::Refunded) {
                $updates['payment_status'] = PaymentStatus::Refunded;
            }

            $lockedOrder->update($updates);

            OrderStatusHistory::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus->value,
                'to_status' => $toStatus->value,
                'actor_type' => $actor ? 'user' : $actorType,
                'changed_by_user_id' => $actor?->id,
                'comment' => $comment,
                'created_at' => now(),
            ]);

            $this->auditLogService->log(
                action: 'order.status_changed',
                auditable: $lockedOrder,
                oldValues: ['status' => $fromStatus->value],
                newValues: ['status' => $toStatus->value, 'comment' => $comment],
                actor: $actor,
                actorType: $actorType,
            );

            $this->recalculateCustomerStats($lockedOrder->customer);

            return $lockedOrder->fresh(['items', 'statusHistories', 'customer']);
        });
    }

    public function findByNumberAndToken(string $orderNumber, string $plainToken): ?Order
    {
        $order = Order::query()
            ->where('order_number', trim($orderNumber))
            ->first();

        if (! $order) {
            return null;
        }

        $providedHash = hash('sha256', $plainToken);

        if (! hash_equals((string) $order->public_access_token_hash, $providedHash)) {
            return null;
        }

        return $order;
    }

    public function recalculateCustomerStats(Customer $customer): void
    {
        $paidStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Delivered->value,
            OrderStatus::ManualReview->value,
            OrderStatus::RefundPending->value,
        ];

        $stats = Order::query()
            ->where('customer_id', $customer->id)
            ->where('is_demo', (bool) $customer->is_demo)
            ->whereIn('status', $paidStatuses)
            ->selectRaw('COUNT(*) as aggregate_count, COALESCE(SUM(total_usd), 0) as aggregate_sum')
            ->first();

        $customer->update([
            'orders_count' => (int) ($stats->aggregate_count ?? 0),
            'total_spent_usd' => number_format((float) ($stats->aggregate_sum ?? 0), 2, '.', ''),
        ]);
    }

    private function generateUniqueOrderNumber(): string
    {
        do {
            $candidate = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
