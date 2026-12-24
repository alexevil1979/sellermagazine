<?php

namespace App\Services\Delivery;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Exceptions\DuplicateDigitalCodeException;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\FKWallet\FKWalletOnlineProductsClient;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class DigitalDeliveryService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DigitalInventoryService $inventoryService,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $auditLogService,
        private readonly FKWalletOnlineProductsClient $fkWalletClient,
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
                        'api_item_ids' => [],
                    ];
                }
            }

            $assignments = [];
            $apiItemIds = [];

            foreach ($lockedOrder->items as $item) {
                $remaining = max(0, $item->quantity - $item->delivered_quantity);
                if ($remaining === 0) {
                    continue;
                }

                if ($item->delivery_mode === DeliveryMode::FkWalletApi) {
                    $apiItemIds[] = $item->id;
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
                        'api_item_ids' => [],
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
                'api_item_ids' => $apiItemIds,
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

        $balancesCache = null;
        $currenciesCache = null;
        $autoRetryEnabled = (bool) config('fkwallet.fkwallet.auto_retry_on_insufficient_balance', true);
        $maxRetryMinutes = max(1, (int) config('fkwallet.fkwallet.auto_retry_max_minutes', 180));

        foreach ($outcome['api_item_ids'] as $itemId) {
            $item = OrderItem::query()->with('product')->find($itemId);
            if (! $item || ! $item->product || ! $item->product->external_id) {
                $manualOrder = $this->orderService->transitionStatus(
                    order: $order,
                    toStatus: OrderStatus::ManualReview,
                    comment: "Missing external product mapping for item #{$itemId}",
                    actorType: 'system',
                );
                $this->notifications->notifyManualDeliveryRequired($manualOrder);

                return $manualOrder;
            }

            for ($unit = $item->delivered_quantity; $unit < $item->quantity; $unit++) {
                $idempotenceKey = "ord-{$order->order_number}-item-{$item->id}-u{$unit}";
                $funding = $this->resolveFundingCurrencyId($item->product, $balancesCache, $currenciesCache);

                if ($funding['checked'] && ! $funding['sufficient']) {
                    if ($autoRetryEnabled && ! $this->hasExceededRetryWindow($order, $maxRetryMinutes)) {
                        $this->auditLogService->log(
                            action: 'digital_delivery.fkwallet_awaiting_balance',
                            auditable: $order,
                            newValues: [
                                'order_number' => $order->order_number,
                                'order_item_id' => $item->id,
                                'required_rub' => $funding['required_rub'],
                                'available' => $funding['available_summary'],
                                'reason' => 'precheck_insufficient_balance',
                            ],
                            actorType: 'system',
                        );

                        return $order->fresh(['items', 'statusHistories']);
                    }

                    $manualOrder = $this->orderService->transitionStatus(
                        order: $order,
                        toStatus: OrderStatus::ManualReview,
                        comment: "FKWallet balance insufficient after retry window ({$maxRetryMinutes} min). Required ~{$funding['required_rub']} RUB; available: {$funding['available_summary']}",
                        actorType: 'system',
                    );
                    $this->notifications->notifyManualDeliveryRequired($manualOrder);

                    return $manualOrder;
                }

                try {
                    $response = $this->fkWalletClient->createOrder(
                        onlineProductId: (int) $item->product->external_id,
                        currencyId: $funding['currency_id'],
                        amount: $item->product->external_price_raw !== null ? (float) $item->product->external_price_raw : null,
                        fields: is_array($item->customer_fields) ? $item->customer_fields : [],
                        idempotenceKey: $idempotenceKey,
                    );
                } catch (Throwable $e) {
                    if ($autoRetryEnabled && $this->isInsufficientBalanceError($e->getMessage())) {
                        if (! $this->hasExceededRetryWindow($order, $maxRetryMinutes)) {
                            $this->auditLogService->log(
                                action: 'digital_delivery.fkwallet_awaiting_balance',
                                auditable: $order,
                                newValues: [
                                    'order_number' => $order->order_number,
                                    'order_item_id' => $item->id,
                                    'currency_id' => $funding['currency_id'],
                                    'error' => $e->getMessage(),
                                    'reason' => 'api_insufficient_balance',
                                ],
                                actorType: 'system',
                            );

                            return $order->fresh(['items', 'statusHistories']);
                        }

                        $manualOrder = $this->orderService->transitionStatus(
                            order: $order,
                            toStatus: OrderStatus::ManualReview,
                            comment: 'FKWallet balance insufficient after retry window: ' . $e->getMessage(),
                            actorType: 'system',
                        );
                        $this->notifications->notifyManualDeliveryRequired($manualOrder);

                        return $manualOrder;
                    }

                    $this->auditLogService->log(
                        action: 'digital_delivery.fkwallet_api_failed',
                        auditable: $order,
                        newValues: [
                            'order_number' => $order->order_number,
                            'order_item_id' => $item->id,
                            'currency_id' => $funding['currency_id'],
                            'error' => $e->getMessage(),
                        ],
                        actorType: 'system',
                    );

                    $manualOrder = $this->orderService->transitionStatus(
                        order: $order,
                        toStatus: OrderStatus::ManualReview,
                        comment: 'FKWallet API fulfillment error: ' . $e->getMessage(),
                        actorType: 'system',
                    );
                    $this->notifications->notifyManualDeliveryRequired($manualOrder);

                    return $manualOrder;
                }

                $data = is_array($response['data'] ?? null) ? $response['data'] : $response;
                $externalOrderId = isset($data['order_id'])
                    ? (string) $data['order_id']
                    : (isset($data['id']) ? (string) $data['id'] : null);
                $externalStatus = (string) ($data['status'] ?? 'completed');
                $voucherCode = $this->extractApiVoucherCode($data);
                $usedCurrencyId = $funding['currency_id'];

                DB::transaction(function () use ($order, $item, $voucherCode, $externalOrderId, $externalStatus, $usedCurrencyId): void {
                    /** @var OrderItem $lockedItem */
                    $lockedItem = OrderItem::query()->lockForUpdate()->findOrFail($item->id);

                    if ($voucherCode !== null && $voucherCode !== '') {
                        try {
                            $inv = $this->inventoryService->addCode(
                                product: $lockedItem->product,
                                plainCode: $voucherCode,
                                purchase: null,
                                isDemo: (bool) $order->is_demo,
                                actor: null,
                            );

                            $now = now();
                            $inv->update([
                                'status' => InventoryStatus::Delivered,
                                'order_item_id' => $lockedItem->id,
                                'reserved_at' => $now,
                                'delivered_at' => $now,
                            ]);
                        } catch (DuplicateDigitalCodeException) {
                            // Never fail paid order fulfillment if API returns an identical static string
                        }
                    }

                    $lockedItem->update([
                        'external_order_id' => $externalOrderId ?: $lockedItem->external_order_id,
                        'external_status' => $externalStatus,
                        'delivered_quantity' => $lockedItem->delivered_quantity + 1,
                    ]);

                    $this->auditLogService->log(
                        action: 'digital_delivery.fkwallet_api_completed',
                        auditable: $lockedItem,
                        newValues: [
                            'order_number' => $order->order_number,
                            'external_order_id' => $externalOrderId,
                            'external_status' => $externalStatus,
                            'currency_id' => $usedCurrencyId,
                            'has_code' => $voucherCode !== null && $voucherCode !== '',
                        ],
                        actorType: 'system',
                    );
                });
            }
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

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * Resolve the best FKWallet currency_id that can fund one unit of the given product.
     *
     * @param  array<string, float>|null  $balancesCache
     * @param  array<int, array{code: string, course: float}>|null  $currenciesCache
     * @return array{currency_id: int, sufficient: bool, checked: bool, required_rub: float, available_summary: string}
     */
    public function resolveFundingCurrencyId(
        \App\Models\Product $product,
        ?array &$balancesCache = null,
        ?array &$currenciesCache = null,
    ): array {
        $defaultCurrencyId = (int) config('fkwallet.fkwallet.currency_id', 2);

        if ($balancesCache === null || $currenciesCache === null) {
            try {
                $rawBalances = $this->fkWalletClient->getBalances();
                $rawCurrencies = $this->fkWalletClient->getCurrencies();

                if ($rawBalances === [] || $rawCurrencies === []) {
                    return [
                        'currency_id' => $defaultCurrencyId,
                        'sufficient' => true,
                        'checked' => false,
                        'required_rub' => 0.0,
                        'available_summary' => 'unavailable',
                    ];
                }

                $balancesCache = [];
                foreach ($rawBalances as $row) {
                    if (! is_array($row) || empty($row['currency_code'])) {
                        continue;
                    }
                    $balancesCache[strtoupper((string) $row['currency_code'])] = (float) ($row['value'] ?? 0);
                }

                $currenciesCache = [];
                foreach ($rawCurrencies as $row) {
                    if (! is_array($row) || empty($row['id']) || empty($row['code'])) {
                        continue;
                    }
                    $course = (float) ($row['course'] ?? 0);
                    if ($course <= 0) {
                        continue;
                    }
                    $currenciesCache[(int) $row['id']] = [
                        'code' => strtoupper((string) $row['code']),
                        'course' => $course,
                    ];
                }
            } catch (Throwable) {
                return [
                    'currency_id' => $defaultCurrencyId,
                    'sufficient' => true,
                    'checked' => false,
                    'required_rub' => 0.0,
                    'available_summary' => 'unavailable',
                ];
            }
        }

        if ($balancesCache === [] || $currenciesCache === []) {
            return [
                'currency_id' => $defaultCurrencyId,
                'sufficient' => true,
                'checked' => false,
                'required_rub' => 0.0,
                'available_summary' => 'unavailable',
            ];
        }

        $courseByCode = [];
        foreach ($currenciesCache as $meta) {
            $courseByCode[$meta['code']] = $meta['course'];
        }

        $rawPrice = $product->external_price_raw !== null ? (float) $product->external_price_raw : 0.0;
        $rawCurrency = strtoupper((string) ($product->external_price_currency ?: 'RUB'));

        if ($rawPrice > 0 && $rawCurrency === 'RUB') {
            $requiredRub = $rawPrice;
        } elseif ($rawPrice > 0 && isset($courseByCode[$rawCurrency])) {
            $requiredRub = $rawPrice * $courseByCode[$rawCurrency];
        } else {
            $usdCourse = $currenciesCache[2]['course'] ?? ($courseByCode['USD'] ?? 82.0);
            $requiredRub = max(0.01, (float) $product->cost_usd) * $usdCourse;
        }

        // 3% buffer for live FX spread / small rounding differences
        $neededRub = round($requiredRub * 1.03, 2);

        $preferred = array_values(array_unique(array_merge(
            [$defaultCurrencyId],
            (array) config('fkwallet.fkwallet.preferred_currency_ids', [2, 11, 1, 3, 20]),
        )));

        $summaryParts = [];
        foreach ($preferred as $cid) {
            $meta = $currenciesCache[(int) $cid] ?? null;
            if (! $meta) {
                continue;
            }
            $avail = $balancesCache[$meta['code']] ?? 0.0;
            if ($avail > 0) {
                $summaryParts[] = number_format($avail, 2, '.', '') . ' ' . $meta['code'];
            }
        }
        $availableSummary = $summaryParts !== [] ? implode(', ', $summaryParts) : '0';

        foreach ($preferred as $cid) {
            $cid = (int) $cid;
            $meta = $currenciesCache[$cid] ?? null;
            if (! $meta) {
                continue;
            }

            $code = $meta['code'];
            $course = $meta['course'];
            $avail = $balancesCache[$code] ?? 0.0;
            $availRub = $avail * $course;

            if ($availRub >= $neededRub && $avail > 0) {
                // Deduct estimated spend in memory for multi-unit orders
                $balancesCache[$code] = max(0.0, $avail - ($neededRub / $course));

                return [
                    'currency_id' => $cid,
                    'sufficient' => true,
                    'checked' => true,
                    'required_rub' => $neededRub,
                    'available_summary' => $availableSummary,
                ];
            }
        }

        return [
            'currency_id' => $defaultCurrencyId,
            'sufficient' => false,
            'checked' => true,
            'required_rub' => $neededRub,
            'available_summary' => $availableSummary,
        ];
    }

    private function isInsufficientBalanceError(string $message): bool
    {
        return (bool) preg_match('/insufficient|недостаточн|not enough funds|low balance|баланс/ui', $message);
    }

    private function hasExceededRetryWindow(Order $order, int $maxMinutes): bool
    {
        $anchor = $order->paid_at ?? $order->created_at ?? now();

        return $anchor->diffInMinutes(now()) >= $maxMinutes;
    }

    private function extractApiVoucherCode(array $data): ?string
    {
        foreach (['code', 'pin', 'voucher', 'key', 'activation_code'] as $field) {
            if (! empty($data[$field]) && is_string($data[$field])) {
                return trim($data[$field]);
            }
        }

        if (! empty($data['codes']) && is_array($data['codes'])) {
            $joined = implode("\n", array_filter(array_map('strval', $data['codes'])));
            if ($joined !== '') {
                return $joined;
            }
        }

        return null;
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
