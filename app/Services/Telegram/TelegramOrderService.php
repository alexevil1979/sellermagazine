<?php

namespace App\Services\Telegram;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TelegramUser;
use App\Services\Audit\AuditLogService;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class TelegramOrderService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DigitalInventoryService $inventoryService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function listForUser(
        TelegramUser $user,
        string $statusGroup = 'all',
        int $page = 1,
        int $perPage = 10,
    ): LengthAwarePaginator {
        $query = Order::query()
            ->with(['items'])
            ->where(function (Builder $sub) use ($user) {
                $sub->where('telegram_user_id', $user->telegram_id);
                if ($user->customer_id !== null) {
                    $sub->orWhere('customer_id', $user->customer_id);
                }
            });

        match ($statusGroup) {
            'active' => $query->whereIn('status', [
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::ManualReview->value,
                OrderStatus::RefundPending->value,
            ]),
            'completed' => $query->where('status', OrderStatus::Delivered->value),
            'unpaid' => $query->whereIn('status', [
                OrderStatus::New->value,
                OrderStatus::PendingPayment->value,
                OrderStatus::PaymentFailed->value,
            ]),
            default => null,
        };

        return $query->orderByDesc('id')->paginate(max(1, min(50, $perPage)), ['*'], 'page', max(1, $page));
    }

    public function findOwnedOrder(TelegramUser $user, string $orderNumber): ?Order
    {
        $normalized = strtoupper(trim($orderNumber));
        if ($normalized === '') {
            return null;
        }

        $order = Order::query()
            ->with(['items.product', 'items.digitalInventory', 'statusHistories', 'payments'])
            ->where('order_number', $normalized)
            ->first();

        if (! $order) {
            return null;
        }

        if ($this->isOwnedBy($user, $order)) {
            return $order;
        }

        return null;
    }

    public function isOwnedBy(TelegramUser $user, Order $order): bool
    {
        if ($order->telegram_user_id !== null && (int) $order->telegram_user_id === (int) $user->telegram_id) {
            return true;
        }

        if ($user->customer_id !== null && (int) $order->customer_id === (int) $user->customer_id) {
            // Prevent cross-user leakage if explicitly tied to another telegram_user_id
            return $order->telegram_user_id === null || (int) $order->telegram_user_id === (int) $user->telegram_id;
        }

        return false;
    }

    /**
     * Status-only email lookup. NEVER reveals digital codes or links ownership.
     */
    public function lookupByEmail(string $orderNumber, string $email): ?Order
    {
        $normalizedOrder = strtoupper(trim($orderNumber));
        $normalizedEmail = strtolower(trim($email));

        if ($normalizedOrder === '' || $normalizedEmail === '') {
            return null;
        }

        return Order::query()
            ->where('order_number', $normalizedOrder)
            ->whereRaw('LOWER(customer_email) = ?', [$normalizedEmail])
            ->with(['items'])
            ->first();
    }

    /**
     * Verify private order access token and securely link the order to this Telegram user.
     */
    public function lookupAndLinkByToken(TelegramUser $user, string $orderNumber, string $plainToken): ?Order
    {
        $order = $this->orderService->findByNumberAndToken(strtoupper(trim($orderNumber)), trim($plainToken));
        if (! $order) {
            return null;
        }

        if ($order->telegram_user_id !== null && (int) $order->telegram_user_id !== (int) $user->telegram_id) {
            return null;
        }

        if ((int) ($order->telegram_user_id ?? 0) !== (int) $user->telegram_id) {
            $order->update(['telegram_user_id' => $user->telegram_id]);

            $this->auditLogService->log(
                action: 'order.telegram_linked',
                auditable: $order,
                newValues: ['telegram_user_id' => $user->telegram_id],
                actorType: 'customer',
            );
        }

        return $order->fresh(['items.product', 'items.digitalInventory', 'statusHistories', 'payments']);
    }

    /**
     * Reveal decrypted digital codes strictly for the verified owner of a Delivered order.
     *
     * @return list<array{product_name: string, sku: string, region: string, code: string, instructions: string}>
     */
    public function revealDeliveredCodes(TelegramUser $user, Order $order, ?string $locale = null): array
    {
        if (! $this->isOwnedBy($user, $order) || $order->status !== OrderStatus::Delivered) {
            return [];
        }

        $loc = $locale ?: $user->preferred_locale ?: 'en';
        $order->loadMissing(['items.product', 'items.digitalInventory']);
        $codes = [];

        foreach ($order->items as $item) {
            foreach ($item->digitalInventory as $inventoryItem) {
                $codes[] = [
                    'product_name' => (string) $item->t('product_name_snapshot', $loc),
                    'sku' => $item->sku_snapshot,
                    'region' => $item->region_snapshot,
                    'code' => $this->inventoryService->revealCode(
                        $inventoryItem,
                        null,
                        'telegram_owner_view'
                    ),
                    'instructions' => (string) ($item->product?->t('activation_instructions', $loc) ?? ''),
                ];
            }
        }

        return $codes;
    }

    /**
     * @return array<string, mixed>
     */
    public function formatOrderSummary(Order $order, string $locale = 'en', bool $includeDetails = false): array
    {
        $canPay = in_array($order->status, [
            OrderStatus::New,
            OrderStatus::PendingPayment,
            OrderStatus::PaymentFailed,
        ], true);

        $data = [
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $order->payment_status->label(),
            'delivery_status' => $order->delivery_status->value,
            'delivery_status_label' => $order->delivery_status->label(),
            'total_usd' => number_format((float) $order->total_usd, 2, '.', ''),
            'currency' => $order->currency,
            'can_pay' => $canPay,
            'is_delivered' => $order->status === OrderStatus::Delivered,
            'created_at' => $order->created_at?->toIso8601String(),
            'paid_at' => $order->paid_at?->toIso8601String(),
            'delivered_at' => $order->delivered_at?->toIso8601String(),
            'items_count' => $order->items->sum('quantity'),
            'items' => $order->items->map(fn ($item) => [
                'product_id' => (int) $item->product_id,
                'name' => (string) $item->t('product_name_snapshot', $locale),
                'sku' => $item->sku_snapshot,
                'region' => $item->region_snapshot,
                'quantity' => (int) $item->quantity,
                'delivered_quantity' => (int) $item->delivered_quantity,
                'unit_price_usd' => number_format((float) $item->unit_price_usd, 2, '.', ''),
                'total_price_usd' => number_format((float) $item->total_price_usd, 2, '.', ''),
                'delivery_mode' => $item->delivery_mode->value,
                'has_digital_codes' => $item->relationLoaded('digitalInventory') ? $item->digitalInventory->isNotEmpty() : false,
            ])->values()->all(),
        ];

        if ($includeDetails) {
            $data['history'] = $order->statusHistories->map(fn ($h) => [
                'to_status' => $h->to_status,
                'comment' => $h->comment,
                'created_at' => $h->created_at?->toIso8601String(),
            ])->values()->all();
            $data['source'] = $order->source;
            $data['has_codes_ready'] = $order->status === OrderStatus::Delivered
                && $order->items->contains(fn ($i) => $i->digitalInventory->isNotEmpty());
        }

        return $data;
    }
}
