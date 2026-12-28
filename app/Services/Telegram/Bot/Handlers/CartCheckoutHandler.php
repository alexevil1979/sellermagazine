<?php

namespace App\Services\Telegram\Bot\Handlers;

use App\Exceptions\OutOfStockException;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Product;
use App\Models\TelegramUser;
use App\Services\Orders\ProductFieldsValidator;
use App\Services\Telegram\Bot\BotResponder;
use App\Services\Telegram\TelegramAnalyticsService;
use App\Services\Telegram\TelegramCartService;
use App\Services\Telegram\TelegramCheckoutService;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CartCheckoutHandler
{
    public function __construct(
        private readonly BotResponder $responder,
        private readonly TelegramCartService $cart,
        private readonly TelegramCheckoutService $checkout,
        private readonly TelegramAnalyticsService $analytics,
        private readonly ProductFieldsValidator $fieldsValidator,
    ) {
    }

    public function addToCart(TelegramUser $user, int $productId, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        try {
            $this->cart->addItem($user, $productId, 1);
            $this->analytics->track('cart_add', $user->telegram_id, 'bot', $locale, ['product_id' => $productId]);
            $this->responder->answerCallback($callbackId, trans('telegram.product.added_to_cart', [], $locale));
            $this->showCart($user);
        } catch (OutOfStockException $e) {
            $this->responder->answerCallback($callbackId, $e->getMessage(), alert: true);
        }
    }

    public function showCart(TelegramUser $user): void
    {
        $user->clearState();
        $user->pushNav('cart:view');
        $locale = $user->preferred_locale ?: 'en';
        $cartData = $this->cart->getCart($user, $locale);

        if ($cartData['items'] === []) {
            $this->responder->render(
                $user,
                '<b>' . e(trans('telegram.cart.title', [], $locale)) . "</b>\n\n" . e(trans('telegram.cart.empty', [], $locale)),
                ['inline_keyboard' => [
                    [['text' => '🛍 ' . trans('telegram.menu.catalog', [], $locale), 'callback_data' => 'cat:sections']],
                    [['text' => '⚡ ' . trans('telegram.menu.open_miniapp', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl(['tab' => 'cart'])]]],
                    $this->responder->navRow($locale, 'menu:home'),
                ]]
            );

            return;
        }

        $lines = ['<b>' . e(trans('telegram.cart.title', [], $locale)) . '</b>', ''];
        $rows = [];

        foreach ($cartData['items'] as $item) {
            $p = $item['product'];
            $badge = $p['is_instant'] ? '🟢' : '🟡';
            $lines[] = "{$badge} <b>" . e($p['name']) . "</b> ({$p['region']})\n   {$item['quantity']} × \${$p['price_usd']} = <b>\${$item['line_total_usd']} USD</b>";

            $pid = $item['product_id'];
            $rows[] = [
                ['text' => '−', 'callback_data' => "cart:dec:{$pid}"],
                ['text' => "{$item['quantity']} × " . mb_substr($p['name'], 0, 14), 'callback_data' => "prd:v:{$pid}"],
                ['text' => '+', 'callback_data' => "cart:inc:{$pid}"],
                ['text' => '✕', 'callback_data' => "cart:rm:{$pid}"],
            ];
        }

        $lines[] = '';
        $lines[] = '<b>' . e(trans('telegram.cart.subtotal', ['total' => $cartData['subtotal_usd']], $locale)) . '</b>';
        if ($cartData['has_manual_items']) {
            $lines[] = '🟡 ' . e(trans('telegram.cart.manual_notice', [], $locale));
        }

        $rows[] = [['text' => trans('telegram.cart.checkout_btn', [], $locale), 'callback_data' => 'chk:start']];
        $rows[] = [
            ['text' => trans('telegram.cart.clear_btn', [], $locale), 'callback_data' => 'cart:clear'],
            ['text' => '⚡ Mini App', 'web_app' => ['url' => $this->responder->miniAppUrl(['tab' => 'cart'])]],
        ];
        $rows[] = $this->responder->navRow($locale, 'cat:sections');

        $this->responder->render($user, implode("\n", $lines), ['inline_keyboard' => $rows]);
    }

    public function adjustQty(TelegramUser $user, int $productId, int $delta, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $current = $user->cartItems()->where('product_id', $productId)->first();
        if (! $current) {
            $this->showCart($user);

            return;
        }

        try {
            $this->cart->updateQuantity($user, $productId, $current->quantity + $delta);
            $this->responder->answerCallback($callbackId);
        } catch (OutOfStockException) {
            $this->responder->answerCallback($callbackId, trans('telegram.cart.stock_limit', [], $locale), alert: true);
        }

        $this->showCart($user);
    }

    public function removeItem(TelegramUser $user, int $productId, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $this->cart->removeItem($user, $productId);
        $this->responder->answerCallback($callbackId, trans('telegram.cart.removed', [], $locale));
        $this->showCart($user);
    }

    public function clearCart(TelegramUser $user, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $this->cart->clear($user);
        $this->responder->answerCallback($callbackId, trans('telegram.cart.cleared', [], $locale));
        $this->showCart($user);
    }

    public function startCheckout(TelegramUser $user, ?int $directProductId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $itemsSummary = [];

        if ($directProductId !== null) {
            $product = Product::query()->active()->withCount('availableInventory')->find($directProductId);
            if (! $product || ! $product->isInStock()) {
                $this->responder->render(
                    $user,
                    trans('telegram.product.out_of_stock', [], $locale),
                    ['inline_keyboard' => [$this->responder->navRow($locale, 'cat:sections')]]
                );

                return;
            }
            $itemsSummary[] = '• ' . e((string) $product->t('name', $locale)) . ' — <b>' . e($product->region) . '</b> ($' . number_format((float) $product->price_usd, 2, '.', '') . ')';
        } else {
            $cartData = $this->cart->getCart($user, $locale);
            if ($cartData['items'] === []) {
                $this->showCart($user);

                return;
            }
            foreach ($cartData['items'] as $item) {
                $p = $item['product'];
                $itemsSummary[] = '• ' . e($p['name']) . " ×{$item['quantity']} — <b>" . e($p['region']) . '</b>';
            }
        }

        $this->analytics->track('checkout_start', $user->telegram_id, 'bot', $locale, ['product_id' => $directProductId]);

        $user->setState('checkout_region', [
            'direct_product_id' => $directProductId,
            'idempotency_key' => Str::random(24),
            'region_confirmed' => false,
            'item_fields' => [],
            'name' => $user->displayName(),
            'email' => $user->contact_email,
            'telegram' => $user->displayContact(),
            'notes' => null,
        ]);

        $text = '<b>' . e(trans('telegram.checkout.confirm_region_title', [], $locale)) . "</b>\n\n"
            . trans('telegram.checkout.confirm_region_body', ['items' => implode("\n", $itemsSummary)], $locale);

        $this->responder->render($user, $text, [
            'inline_keyboard' => [
                [['text' => '✓ ' . trans('telegram.checkout.confirm_region_btn', [], $locale), 'callback_data' => 'chk:regok']],
                $this->responder->navRow($locale, $directProductId ? "prd:v:{$directProductId}" : 'cart:view'),
            ],
        ]);
    }

    public function confirmRegionAndContinue(TelegramUser $user): void
    {
        $draft = is_array($user->state_payload) ? $user->state_payload : [];
        $draft['region_confirmed'] = true;

        if (empty($draft['direct_product_id'])) {
            $this->cart->confirmRegions($user, true);
        }

        $user->state_payload = $draft;
        $user->save();

        $this->askNextStep($user, $draft);
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    public function handleTextInput(TelegramUser $user, string $text): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $draft = is_array($user->state_payload) ? $user->state_payload : [];
        $trimmed = trim($text);

        if ($user->state === 'checkout_field') {
            $pid = (int) ($draft['awaiting_product_id'] ?? 0);
            $fkey = (string) ($draft['awaiting_field_key'] ?? '');
            if ($pid > 0 && $fkey !== '') {
                $product = Product::query()->find($pid);
                $fieldDef = null;
                if ($product && is_array($product->required_fields)) {
                    foreach ($product->required_fields as $def) {
                        if ((string) ($def['key'] ?? '') === $fkey) {
                            $fieldDef = $def;
                            break;
                        }
                    }
                }

                if ($fieldDef !== null) {
                    $errorMsg = null;
                    if (! empty($fieldDef['values']) && is_array($fieldDef['values'])) {
                        $allowed = [];
                        foreach ($fieldDef['values'] as $opt) {
                            $allowed[] = is_array($opt)
                                ? (string) ($opt['value'] ?? $opt['id'] ?? $opt['key'] ?? '')
                                : (string) $opt;
                        }
                        $allowed = array_values(array_filter($allowed, fn (string $v): bool => $v !== ''));
                        if ($allowed !== [] && ! in_array($trimmed, $allowed, true)) {
                            $errorMsg = 'Allowed values: ' . implode(', ', array_slice($allowed, 0, 10));
                        }
                    }

                    if ($errorMsg === null && ! empty($fieldDef['regex']) && is_string($fieldDef['regex'])) {
                        $safeRegex = $this->fieldsValidator->normalizeSafeRegex($fieldDef['regex']);
                        if ($safeRegex !== null && @preg_match($safeRegex, $trimmed) !== 1) {
                            $hint = trim((string) ($fieldDef['info'] ?? $fieldDef['placeholder'] ?? ''));
                            $errorMsg = 'Invalid format' . ($hint !== '' ? " ({$hint})" : '') . '.';
                        }
                    }

                    if ($errorMsg !== null) {
                        $label = (string) ($fieldDef['label'] ?? $fkey);
                        $this->responder->render(
                            $user,
                            "⚠ <b>" . e($label) . ":</b> " . e($errorMsg) . "\n\n" . e(trans('telegram.checkout.enter_field', ['label' => $label, 'hint' => (string) ($fieldDef['placeholder'] ?? $fieldDef['info'] ?? '')], $locale)),
                            ['inline_keyboard' => [$this->responder->navRow($locale, 'cart:view')]]
                        );

                        return;
                    }
                }

                $draft['item_fields'][$pid][$fkey] = $trimmed;
            }
            unset($draft['awaiting_product_id'], $draft['awaiting_field_key']);
            $user->state_payload = $draft;
            $user->save();
            $this->askNextStep($user, $draft);

            return;
        }

        if ($user->state === 'checkout_name') {
            $draft['name'] = mb_substr($trimmed, 0, 120);
            $user->state_payload = $draft;
            $user->save();
            $this->askEmail($user, $draft);

            return;
        }

        if ($user->state === 'checkout_email') {
            if (! filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
                $this->responder->render(
                    $user,
                    '⚠ ' . e(trans('telegram.checkout.invalid_email', [], $locale)),
                    ['inline_keyboard' => [$this->responder->navRow($locale, 'cart:view')]]
                );

                return;
            }
            $draft['email'] = strtolower($trimmed);
            $user->state_payload = $draft;
            $user->save();
            $this->askTelegram($user, $draft);

            return;
        }

        if ($user->state === 'checkout_telegram') {
            $draft['telegram'] = mb_substr($trimmed, 0, 100);
            $user->state_payload = $draft;
            $user->save();
            $this->askNotes($user, $draft);

            return;
        }

        if ($user->state === 'checkout_notes') {
            $draft['notes'] = mb_substr($trimmed, 0, 1000);
            $user->state_payload = $draft;
            $user->save();
            $this->showReview($user, $draft);
        }
    }

    public function handleSkipOrUseCurrent(TelegramUser $user, string $action): void
    {
        $draft = is_array($user->state_payload) ? $user->state_payload : [];

        if ($action === 'use_tg') {
            $draft['telegram'] = $user->displayContact();
            $user->state_payload = $draft;
            $user->save();
            $this->askNotes($user, $draft);

            return;
        }

        if ($action === 'skip_notes') {
            $draft['notes'] = null;
            $user->state_payload = $draft;
            $user->save();
            $this->showReview($user, $draft);
        }
    }

    public function finalizeOrder(TelegramUser $user, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $draft = is_array($user->state_payload) ? $user->state_payload : [];

        if (empty($draft['region_confirmed']) || empty($draft['email'])) {
            $this->showCart($user);

            return;
        }

        $directId = ! empty($draft['direct_product_id']) ? (int) $draft['direct_product_id'] : null;

        try {
            $result = $this->checkout->createOrder(
                tgUser: $user,
                payload: [
                    'name' => (string) ($draft['name'] ?? $user->displayName()),
                    'email' => (string) $draft['email'],
                    'telegram' => (string) ($draft['telegram'] ?? $user->displayContact()),
                    'notes' => $draft['notes'] ?? null,
                    'region_confirmed' => true,
                    'accept_terms' => true,
                    'idempotency_key' => (string) ($draft['idempotency_key'] ?? ''),
                    'product_id' => $directId,
                    'quantity' => 1,
                    'customer_fields' => $directId ? ($draft['item_fields'][$directId] ?? []) : null,
                    'item_fields' => $draft['item_fields'] ?? [],
                ],
                source: 'telegram_bot',
            );
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?: 'Validation failed.';
            $this->responder->answerCallback($callbackId, (string) $msg, alert: true);

            return;
        } catch (Throwable $e) {
            $this->responder->answerCallback($callbackId, $e->getMessage(), alert: true);

            return;
        }

        $user->clearState();
        /** @var Order $order */
        $order = $result['order'];
        $offers = $this->checkout->availablePaymentOffers((float) $order->total_usd, $locale);
        $paymentUrl = null;

        $body = '<b>' . e(trans('telegram.checkout.order_created_title', [], $locale)) . "</b>\n\n"
            . trans('telegram.checkout.order_created_body', [
                'order' => $order->order_number,
                'total' => number_format((float) $order->total_usd, 2, '.', ''),
            ], $locale);

        if ($result['duplicate_prevented']) {
            $body .= "\n\n<i>" . e(trans('telegram.checkout.duplicate_prevented', [], $locale)) . '</i>';
        }

        $buttons = [];
        if (count($offers) > 1) {
            foreach ($offers as $offer) {
                $label = $offer->label;
                if ($offer->extraCommissionPercent > 0) {
                    $label .= ' (+' . number_format($offer->extraCommissionPercent, 1) . '%)';
                }
                $buttons[] = [['text' => '💳 ' . $label, 'callback_data' => "pay:{$order->order_number}:{$offer->code}"]];
            }
        } else {
            try {
                $init = $this->checkout->initiatePayment($user, $order, null, 'bot', $offers[0]->code ?? null);
                $paymentUrl = $init->paymentUrl;
            } catch (PaymentGatewayException) {
                $paymentUrl = null;
            }

            if ($paymentUrl && filter_var($paymentUrl, FILTER_VALIDATE_URL)) {
                $buttons[] = [['text' => '💳 ' . trans('telegram.checkout.pay_now', [], $locale), 'url' => $paymentUrl]];
            } else {
                $body .= "\n\n⚠ " . e(trans('telegram.checkout.payment_unavailable', [], $locale));
            }
        }

        $buttons[] = [
            ['text' => '🔄 ' . trans('telegram.checkout.refresh_status', [], $locale), 'callback_data' => "ord:view:{$order->order_number}"],
            ['text' => '⚡ ' . trans('telegram.checkout.open_order', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl(['order' => $order->order_number])]],
        ];
        $buttons[] = $this->responder->navRow($locale, 'acc:orders:all:1');

        $this->responder->render($user, $body, ['inline_keyboard' => $buttons]);
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function askNextStep(TelegramUser $user, array $draft): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $directId = ! empty($draft['direct_product_id']) ? (int) $draft['direct_product_id'] : null;

        $products = $directId
            ? Product::query()->whereKey($directId)->get()
            : Product::query()->whereIn('id', $user->cartItems()->pluck('product_id'))->get();

        foreach ($products as $product) {
            $fields = is_array($product->required_fields) ? $product->required_fields : [];
            foreach ($fields as $field) {
                $key = (string) ($field['key'] ?? '');
                if ($key === '' || empty($field['required'])) {
                    continue;
                }
                if (! empty($draft['item_fields'][$product->id][$key])) {
                    continue;
                }

                $draft['awaiting_product_id'] = $product->id;
                $draft['awaiting_field_key'] = $key;
                $user->setState('checkout_field', $draft);

                $label = (string) ($field['label'] ?? $key);
                $hint = trim((string) ($field['placeholder'] ?? ''));
                $info = trim((string) ($field['info'] ?? ''));
                $combinedHint = $info !== '' ? $info : ($hint !== '' ? $hint : (string) $product->t('name', $locale));

                $this->responder->render(
                    $user,
                    e(trans('telegram.checkout.enter_field', ['label' => $label, 'hint' => $combinedHint], $locale)),
                    ['inline_keyboard' => [$this->responder->navRow($locale, 'cart:view')]]
                );

                return;
            }
        }

        if (empty($draft['name'])) {
            $user->setState('checkout_name', $draft);
            $this->responder->render(
                $user,
                e(trans('telegram.checkout.enter_name', [], $locale)),
                ['inline_keyboard' => [$this->responder->navRow($locale, 'cart:view')]]
            );

            return;
        }

        if (empty($draft['email'])) {
            $this->askEmail($user, $draft);

            return;
        }

        $this->showReview($user, $draft);
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function askEmail(TelegramUser $user, array $draft): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $user->setState('checkout_email', $draft);
        $this->responder->render(
            $user,
            e(trans('telegram.checkout.enter_email', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'cart:view')]]
        );
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function askTelegram(TelegramUser $user, array $draft): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $contact = $user->displayContact();
        $user->setState('checkout_telegram', $draft);

        $this->responder->render(
            $user,
            e(trans('telegram.checkout.enter_telegram', ['contact' => $contact], $locale)),
            ['inline_keyboard' => [
                [['text' => trans('telegram.checkout.use_current_tg', ['contact' => $contact], $locale), 'callback_data' => 'chk:use_tg']],
                $this->responder->navRow($locale, 'cart:view'),
            ]]
        );
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function askNotes(TelegramUser $user, array $draft): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $user->setState('checkout_notes', $draft);

        $this->responder->render(
            $user,
            e(trans('telegram.checkout.enter_notes', [], $locale)),
            ['inline_keyboard' => [
                [['text' => trans('telegram.checkout.skip', [], $locale), 'callback_data' => 'chk:skip_notes']],
                $this->responder->navRow($locale, 'cart:view'),
            ]]
        );
    }

    /**
     * @param  array<string, mixed>  $draft
     */
    private function showReview(TelegramUser $user, array $draft): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $directId = ! empty($draft['direct_product_id']) ? (int) $draft['direct_product_id'] : null;

        $lines = [];
        $total = '0.00';

        if ($directId) {
            $product = Product::query()->find($directId);
            if ($product) {
                $price = number_format((float) $product->price_usd, 2, '.', '');
                $lines[] = '• ' . e((string) $product->t('name', $locale)) . " ({$product->region}) — \${$price}";
                $total = $price;
            }
        } else {
            $cartData = $this->cart->getCart($user, $locale);
            foreach ($cartData['items'] as $item) {
                $p = $item['product'];
                $lines[] = '• ' . e($p['name']) . " ×{$item['quantity']} ({$p['region']}) — \${$item['line_total_usd']}";
            }
            $total = $cartData['subtotal_usd'];
        }

        $user->setState('checkout_confirm', $draft);

        $text = '<b>' . e(trans('telegram.checkout.review_title', [], $locale)) . "</b>\n\n"
            . trans('telegram.checkout.review_body', [
                'items' => implode("\n", $lines),
                'total' => $total,
                'name' => e((string) ($draft['name'] ?? '')),
                'email' => e((string) ($draft['email'] ?? '')),
                'telegram' => e((string) ($draft['telegram'] ?? '')),
            ], $locale);

        $this->responder->render($user, $text, [
            'inline_keyboard' => [
                [['text' => '✓ ' . trans('telegram.checkout.accept_and_create', [], $locale), 'callback_data' => 'chk:submit']],
                $this->responder->navRow($locale, 'cart:view'),
            ],
        ]);
    }
}
