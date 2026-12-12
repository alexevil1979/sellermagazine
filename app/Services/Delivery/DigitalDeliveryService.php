<?php

namespace App\Services\Delivery;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DigitalDeliveryService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DigitalInventoryService $inventoryService,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function fulfillOrder(Order $order): Order
    {
        $order->refresh();

        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Processing], true)) {
            return $order;
        }

        if ($order->status === OrderStatus::Paid) {
            $order = $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::Processing,
                comment: 'Starting digital delivery workflow',
                actorType: 'system',
            );
        }

        $outcome = DB::transaction(function () use ($order): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->with('items')
                ->lockForUpdate()
                ->findOrFail($order->id);

            foreach ($lockedOrder->items as $item) {
                if ($item->delivery_mode === DeliveryMode::Manual) {
                    return [
                        'needs_manual' => true,
                        'reason' => "Manual delivery required for [{$item->sku_snapshot}]",
                    ];
                }
            }

            $assignments = [];

            foreach ($lockedOrder->items as $item) {
                $remaining = max(0, $item->quantity - $item->delivered_quantity);
                if ($remaining === 0) {
                    continue;
                }

                $codes = DigitalInventory::query()
                    ->where('product_id', $item->product_id)
                    ->where('status', InventoryStatus::Available->value)
                    ->orderBy('id')
                    ->limit($remaining)
                    ->lockForUpdate()
                    ->get();

                if ($codes->count() < $remaining) {
                    return [
                        'needs_manual' => true,
                        'reason' => "Insufficient stock during auto-delivery for [{$item->sku_snapshot}] (needed {$remaining}, found {$codes->count()})",
                    ];
                }

                $assignments[] = [
                    'item' => $item,
                    'codes' => $codes,
                ];
            }

            $now = now();
            foreach ($assignments as $entry) {
                /** @var OrderItem $item */
                $item = $entry['item'];
                $assignedCount = 0;

                foreach ($entry['codes'] as $code) {
                    /** @var DigitalInventory $code */
                    $code->update([
                        'status' => InventoryStatus::Delivered,
                        'order_item_id' => $item->id,
                        'reserved_at' => $now,
                        'delivered_at' => $now,
                    ]);

                    $this->auditLogService->log(
                        action: 'digital_delivery.auto_assigned',
                        auditable: $code,
                        newValues: [
                            'order_number' => $lockedOrder->order_number,
                            'order_item_id' => $item->id,
                            'code_mask' => $code->code_mask,
                        ],
                        actorType: 'system',
                    );

                    $assignedCount++;
                }

                $item->update([
                    'delivered_quantity' => $item->delivered_quantity + $assignedCount,
                ]);
            }

            return [
                'needs_manual' => false,
                'reason' => null,
            ];
        });

        if ($outcome['needs_manual']) {
            $manualOrder = $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::ManualReview,
                comment: $outcome['reason'],
                actorType: 'system',
            );

            $this->notifications->notifyManualDeliveryRequired($manualOrder);

            return $manualOrder;
        }

        $deliveredOrder = $this->orderService->transitionStatus(
            order: $order,
            toStatus: OrderStatus::Delivered,
            comment: 'Automatic digital code delivery completed',
            actorType: 'system',
        );

        $this->notifications->notifyOrderDelivered($deliveredOrder);

        return $deliveredOrder;
    }

    public function manualDeliverItem(
        OrderItem $item,
        ?DigitalInventory $existingInventory,
        ?string $newPlainCode,
        User $admin,
        ?string $comment = null,
    ): DigitalInventory {
        $item->loadMissing(['order', 'product']);

        if ($item->delivered_quantity >= $item->quantity) {
            throw new InvalidArgumentException("Order item [{$item->id}] is already fully delivered.");
        }

        $trimmedNewCode = $newPlainCode !== null ? trim($newPlainCode) : '';
        if ($existingInventory === null && $trimmedNewCode === '') {
            throw new InvalidArgumentException('Either an existing available code or a new digital code must be provided.');
        }

        if ($existingInventory === null) {
            $existingInventory = $this->inventoryService->addCode(
                product: $item->product,
                plainCode: $trimmedNewCode,
                purchase: null,
                isDemo: (bool) $item->order->is_demo,
                actor: $admin,
            );
        }

        $deliveredCode = DB::transaction(function () use ($item, $existingInventory, $admin, $comment): DigitalInventory {
            /** @var OrderItem $lockedItem */
            $lockedItem = OrderItem::query()->lockForUpdate()->findOrFail($item->id);

            /** @var DigitalInventory $lockedInv */
            $lockedInv = DigitalInventory::query()->lockForUpdate()->findOrFail($existingInventory->id);

            if ((int) $lockedInv->product_id !== (int) $lockedItem->product_id) {
                throw new InvalidArgumentException('Selected digital code belongs to a different product.');
            }

            if ($lockedInv->status !== InventoryStatus::Available) {
                throw new InvalidArgumentException('Selected digital code is not available.');
            }

            $now = now();
            $lockedInv->update([
                'status' => InventoryStatus::Delivered,
                'order_item_id' => $lockedItem->id,
                'reserved_at' => $now,
                'delivered_at' => $now,
                'delivered_by' => $admin->id,
            ]);

            $lockedItem->update([
                'delivered_quantity' => $lockedItem->delivered_quantity + 1,
            ]);

            $this->auditLogService->log(
                action: 'digital_delivery.manual_assigned',
                auditable: $lockedInv,
                newValues: [
                    'order_id' => $lockedItem->order_id,
                    'order_item_id' => $lockedItem->id,
                    'code_mask' => $lockedInv->code_mask,
                    'comment' => $comment,
                ],
                actor: $admin,
            );

            return $lockedInv;
        });

        $order = $item->order()->with('items')->firstOrFail();
        $allDelivered = $order->items->every(
            fn (OrderItem $line): bool => $line->delivered_quantity >= $line->quantity
        );

        if ($allDelivered && in_array($order->status, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::ManualReview], true)) {
            $deliveredOrder = $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::Delivered,
                comment: $comment ?: 'Manual digital code delivery confirmed',
                actor: $admin,
            );

            $this->notifications->notifyOrderDelivered($deliveredOrder);
        }

        return $deliveredCode;
    }
}
