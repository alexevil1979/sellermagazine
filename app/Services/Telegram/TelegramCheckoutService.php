<?php

namespace App\Services\Telegram;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Product;
use App\Models\TelegramUser;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use App\Services\Orders\ProductFieldsValidator;
use App\Services\Payments\DTOs\PaymentInitResult;
use App\Services\Payments\DTOs\PaymentOffer;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class TelegramCheckoutService
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly TelegramUserService $userService,
        private readonly TelegramCartService $cartService,
        private readonly ProductFieldsValidator $fieldsValidator,
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly NotificationService $notifications,
        private readonly TelegramAnalyticsService $analytics,
    ) {
    }

    /**
     * Create a real order from the user's cart or a direct single-product purchase.
     *
     * @param  array{
     *     name: string,
     *     email: string,
     *     telegram?: string|null,
     *     notes?: string|null,
     *     region_confirmed: bool,
     *     accept_terms: bool,
     *     idempotency_key?: string|null,
     *     product_id?: int|null,
     *     quantity?: int|null,
     *     customer_fields?: array<string, mixed>|null,
     *     item_fields?: array<int|string, array<string, mixed>>|null
     * }  $payload
     * @return array{order: Order, public_token: ?string, duplicate_prevented: bool}
     */
    public function createOrder(
        TelegramUser $tgUser,
        array $payload,
        string $source = 'telegram_bot',
        ?string $clientIp = null,
        ?string $userAgent = null,
    ): array {
        $validator = Validator::make($payload, [
            'name' => ['required', 'string', 'min:1', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'region_confirmed' => ['accepted'],
            'accept_terms' => ['accepted'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $idempotencyKey = ! empty($payload['idempotency_key'])
            ? hash('sha256', $tgUser->telegram_id . ':' . trim((string) $payload['idempotency_key']))
            : null;

        if ($idempotencyKey !== null) {
            $existing = Order::query()
                ->where('telegram_user_id', $tgUser->telegram_id)
                ->where('idempotency_key', $idempotencyKey)
                ->with('items')
                ->first();

            if ($existing) {
                return [
                    'order' => $existing,
                    'public_token' => null,
                    'duplicate_prevented' => true,
                ];
            }
        }

        $orderLines = [];
        $clearCartAfter = false;

        if (! empty($payload['product_id'])) {
            $product = Product::query()->active()->findOrFail((int) $payload['product_id']);
            $qty = max(1, (int) ($payload['quantity'] ?? 1));
            $validatedFields = $this->fieldsValidator->validate(
                $product,
                is_array($payload['customer_fields'] ?? null) ? $payload['customer_fields'] : []
            );

            $orderLines[] = [
                'product_id' => $product->id,
                'quantity' => $qty,
                'customer_fields' => $validatedFields !== [] ? $validatedFields : null,
            ];
        } else {
            $cart = $this->cartService->getCart($tgUser, $tgUser->preferred_locale);
            if ($cart['items'] === []) {
                throw new InvalidArgumentException('Cart is empty.');
            }

            $itemFieldsOverride = is_array($payload['item_fields'] ?? null) ? $payload['item_fields'] : [];

            foreach ($cart['items'] as $item) {
                $product = Product::query()->active()->findOrFail((int) $item['product_id']);
                $rawFields = $itemFieldsOverride[$product->id]
                    ?? $itemFieldsOverride[(string) $product->id]
                    ?? ($item['customer_fields'] ?? []);

                $validatedFields = $this->fieldsValidator->validate(
                    $product,
                    is_array($rawFields) ? $rawFields : []
                );

                $orderLines[] = [
                    'product_id' => $product->id,
                    'quantity' => (int) $item['quantity'],
                    'customer_fields' => $validatedFields !== [] ? $validatedFields : null,
                ];
            }
            $clearCartAfter = true;
        }

        $customer = $this->userService->resolveOrCreateCustomer(
            user: $tgUser,
            name: (string) $payload['name'],
            email: (string) $payload['email'],
            telegramContact: $payload['telegram'] ?? null,
        );

        $created = $this->orderService->createOrder(
            customer: $customer,
            items: $orderLines,
            locale: $tgUser->preferred_locale ?: 'en',
            clientIp: $clientIp,
            userAgent: $userAgent ?: 'VaultKey-Telegram',
            customerNotes: isset($payload['notes']) && trim((string) $payload['notes']) !== ''
                ? trim((string) $payload['notes'])
                : null,
        );

        /** @var Order $order */
        $order = $created['order'];
        $order->update([
            'telegram_user_id' => $tgUser->telegram_id,
            'source' => $source,
            'idempotency_key' => $idempotencyKey,
        ]);

        if ($clearCartAfter) {
            $this->cartService->clear($tgUser);
        }

        $this->analytics->track(
            eventName: 'order_created',
            telegramId: $tgUser->telegram_id,
            channel: str_contains($source, 'miniapp') ? 'miniapp' : 'bot',
            locale: $tgUser->preferred_locale ?: 'en',
            ids: [
                'customer_id' => $customer->id,
                'order_id' => $order->id,
                'product_id' => $order->items->first()?->product_id,
            ],
            metadata: [
                'order_number' => $order->order_number,
                'total_usd' => (string) $order->total_usd,
                'items_count' => $order->items->sum('quantity'),
            ],
        );

        $this->notifications->notifyOrderCreated($order->fresh('items'), $created['public_token']);

        return [
            'order' => $order->fresh('items'),
            'public_token' => $created['public_token'],
            'duplicate_prevented' => false,
        ];
    }

    /**
     * @return list<PaymentOffer>
     */
    public function availablePaymentOffers(float $amountUsd, string $locale = 'en'): array
    {
        return $this->gatewayManager->availableOffers($amountUsd, $locale);
    }

    /**
     * Initiate or reuse payment for an owned order via selected gateway.
     * Payment confirmation happens strictly server-side via verified webhook.
     *
     * @throws PaymentGatewayException
     */
    public function initiatePayment(
        TelegramUser $tgUser,
        Order $order,
        ?string $clientIp = null,
        string $channel = 'bot',
        ?string $gatewayCode = null,
    ): PaymentInitResult {
        if ((int) ($order->telegram_user_id ?? 0) !== (int) $tgUser->telegram_id
            && ($tgUser->customer_id === null || (int) $order->customer_id !== (int) $tgUser->customer_id)
        ) {
            throw new PaymentGatewayException('Access denied for this order.');
        }

        $init = $this->gatewayManager->createPayment($order, $gatewayCode, $clientIp);

        $this->analytics->track(
            eventName: 'payment_start',
            telegramId: $tgUser->telegram_id,
            channel: $channel,
            locale: $tgUser->preferred_locale ?: 'en',
            ids: ['order_id' => $order->id, 'customer_id' => $order->customer_id],
            metadata: [
                'order_number' => $order->order_number,
                'provider' => $init->provider,
            ],
        );

        return $init;
    }
}
