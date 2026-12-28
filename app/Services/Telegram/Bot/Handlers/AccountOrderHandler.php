<?php

namespace App\Services\Telegram\Bot\Handlers;

use App\Exceptions\PaymentGatewayException;
use App\Models\TelegramUser;
use App\Services\Telegram\Bot\BotResponder;
use App\Services\Telegram\TelegramCheckoutService;
use App\Services\Telegram\TelegramOrderService;

class AccountOrderHandler
{
    public function __construct(
        private readonly BotResponder $responder,
        private readonly TelegramOrderService $orders,
        private readonly TelegramCheckoutService $checkout,
    ) {
    }

    public function showProfile(TelegramUser $user): void
    {
        $user->clearState();
        $user->pushNav('acc:profile');
        $locale = $user->preferred_locale ?: 'en';
        $meta = config("store.locales.{$locale}", []);

        $text = '<b>' . e(trans('telegram.account.title', [], $locale)) . "</b>\n\n"
            . trans('telegram.account.profile', [
                'tg_id' => $user->telegram_id,
                'name' => e($user->displayName()),
                'email' => e($user->contact_email ?: trans('telegram.account.not_set', [], $locale)),
                'locale' => e((string) ($meta['native'] ?? strtoupper($locale))),
            ], $locale);

        $rows = [
            [
                ['text' => '📦 ' . trans('telegram.account.orders_title', [], $locale), 'callback_data' => 'acc:orders:all:1'],
                ['text' => '🌐 ' . trans('telegram.menu.language', [], $locale), 'callback_data' => 'lang:menu'],
            ],
            [
                ['text' => '🔍 ' . trans('telegram.menu.check_order', [], $locale), 'callback_data' => 'ord:lookup'],
                ['text' => '💬 ' . trans('telegram.menu.support', [], $locale), 'callback_data' => 'sup:menu'],
            ],
            $this->responder->navRow($locale, 'menu:home'),
        ];

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function showOrders(TelegramUser $user, string $group = 'all', int $page = 1): void
    {
        $user->clearState();
        $user->pushNav("acc:orders:{$group}:{$page}");
        $locale = $user->preferred_locale ?: 'en';
        $group = in_array($group, ['all', 'active', 'completed', 'unpaid'], true) ? $group : 'all';

        $paginator = $this->orders->listForUser($user, $group, $page, 6);
        $lastPage = max(1, $paginator->lastPage());

        $tabRow = [];
        foreach (['all', 'active', 'completed', 'unpaid'] as $tab) {
            $mark = $tab === $group ? '● ' : '';
            $tabRow[] = [
                'text' => $mark . trans("telegram.account.tabs.{$tab}", [], $locale),
                'callback_data' => "acc:orders:{$tab}:1",
            ];
        }

        $rows = [$tabRow];
        foreach ($paginator->items() as $order) {
            $dto = $this->orders->formatOrderSummary($order, $locale);
            $rows[] = [[
                'text' => "{$dto['order_number']} • \${$dto['total_usd']} • {$dto['status_label']}",
                'callback_data' => "ord:view:{$dto['order_number']}",
            ]];
        }

        if ($lastPage > 1) {
            $pager = [];
            if ($paginator->currentPage() > 1) {
                $pager[] = ['text' => '← ' . trans('telegram.menu.prev', [], $locale), 'callback_data' => "acc:orders:{$group}:" . ($paginator->currentPage() - 1)];
            }
            $pager[] = ['text' => "{$paginator->currentPage()}/{$lastPage}", 'callback_data' => 'noop'];
            if ($paginator->currentPage() < $lastPage) {
                $pager[] = ['text' => trans('telegram.menu.next', [], $locale) . ' →', 'callback_data' => "acc:orders:{$group}:" . ($paginator->currentPage() + 1)];
            }
            $rows[] = $pager;
        }

        $rows[] = $this->responder->navRow($locale, 'menu:home');

        $body = $paginator->total() === 0
            ? trans('telegram.account.no_orders', [], $locale)
            : trans('telegram.catalog.results_meta', ['total' => $paginator->total(), 'page' => $paginator->currentPage(), 'last' => $lastPage], $locale);

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.account.orders_title', [], $locale)) . "</b>\n\n{$body}",
            ['inline_keyboard' => $rows]
        );
    }

    public function showOrderDetail(TelegramUser $user, string $orderNumber, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $order = $this->orders->findOwnedOrder($user, $orderNumber);

        if (! $order) {
            $this->responder->answerCallback($callbackId, trans('telegram.account.lookup_not_found', [], $locale), alert: true);
            $this->showOrders($user);

            return;
        }

        $dto = $this->orders->formatOrderSummary($order, $locale, includeDetails: true);
        $text = trans('telegram.account.order_detail', [
            'order' => $dto['order_number'],
            'total' => $dto['total_usd'],
            'status' => $dto['status_label'],
            'payment' => $dto['payment_status_label'],
            'delivery' => $dto['delivery_status_label'],
            'date' => $order->created_at?->format('Y-m-d H:i') ?? '-',
        ], $locale);

        $itemLines = [];
        foreach ($dto['items'] as $item) {
            $itemLines[] = '• ' . e($item['name']) . " ×{$item['quantity']} ({$item['region']})";
        }
        if ($itemLines !== []) {
            $text .= "\n\n" . implode("\n", $itemLines);
        }

        $rows = [];
        if ($dto['can_pay']) {
            $offers = $this->checkout->availablePaymentOffers((float) $order->total_usd, $locale);
            if (count($offers) > 1) {
                foreach ($offers as $offer) {
                    $label = $offer->label;
                    if ($offer->extraCommissionPercent > 0) {
                        $label .= ' (+' . number_format($offer->extraCommissionPercent, 1) . '%)';
                    }
                    $rows[] = [['text' => '💳 ' . $label, 'callback_data' => "pay:{$order->order_number}:{$offer->code}"]];
                }
            } else {
                try {
                    $init = $this->checkout->initiatePayment($user, $order, null, 'bot', $offers[0]->code ?? null);
                    if (filter_var($init->paymentUrl, FILTER_VALIDATE_URL)) {
                        $rows[] = [['text' => '💳 ' . trans('telegram.checkout.pay_now', [], $locale), 'url' => $init->paymentUrl]];
                    }
                } catch (PaymentGatewayException) {
                    // Keep UI usable even if gateway credentials aren't configured yet
                }
            }
        }

        if ($dto['is_delivered']) {
            $text .= "\n\n🔒 " . e(trans('telegram.account.code_security_note', [], $locale));
            $rows[] = [['text' => '🔓 ' . trans('telegram.account.open_secure_codes', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl(['order' => $dto['order_number']])]]];
        } else {
            $rows[] = [['text' => '⚡ ' . trans('telegram.checkout.open_order', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl(['order' => $dto['order_number']])]]];
        }

        $rows[] = [
            ['text' => '📚 ' . trans('telegram.menu.help', [], $locale), 'callback_data' => 'help:menu'],
            ['text' => '💬 ' . trans('telegram.menu.support', [], $locale), 'callback_data' => 'sup:menu'],
        ];
        $rows[] = $this->responder->navRow($locale, 'acc:orders:all:1');

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function initiateGatewayPayment(TelegramUser $user, string $orderNumber, string $gatewayCode, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $order = $this->orders->findOwnedOrder($user, $orderNumber);
        if (! $order) {
            $this->responder->answerCallback($callbackId, trans('telegram.account.lookup_not_found', [], $locale), alert: true);

            return;
        }

        try {
            $init = $this->checkout->initiatePayment($user, $order, null, 'bot', $gatewayCode);
        } catch (PaymentGatewayException $e) {
            $this->responder->answerCallback($callbackId, $e->getMessage(), alert: true);

            return;
        }

        $this->responder->answerCallback($callbackId);
        $text = '<b>' . e($order->order_number) . "</b>\n"
            . '$' . number_format((float) $order->total_usd, 2, '.', '') . " USD\n\n"
            . e(trans('telegram.checkout.pay_now', [], $locale));

        $rows = [];
        if (filter_var($init->paymentUrl, FILTER_VALIDATE_URL)) {
            $rows[] = [['text' => '💳 ' . trans('telegram.checkout.pay_now', [], $locale), 'url' => $init->paymentUrl]];
        }
        $rows[] = [['text' => '🔄 ' . trans('telegram.checkout.refresh_status', [], $locale), 'callback_data' => "ord:view:{$order->order_number}"]];
        $rows[] = $this->responder->navRow($locale, "ord:view:{$order->order_number}");

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function promptLookup(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $user->setState('order_lookup_number', []);

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.account.lookup_title', [], $locale)) . "</b>\n\n"
            . e(trans('telegram.account.lookup_prompt', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]
        );
    }

    public function handleLookupInput(TelegramUser $user, string $text): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $trimmed = trim($text);

        if ($user->state === 'order_lookup_number') {
            $orderNumber = strtoupper($trimmed);
            $user->setState('order_lookup_verify', ['order_number' => $orderNumber]);

            $this->responder->render(
                $user,
                trans('telegram.account.lookup_verify_prompt', ['order' => e($orderNumber)], $locale),
                ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]
            );

            return;
        }

        if ($user->state === 'order_lookup_verify') {
            $orderNumber = (string) ($user->state_payload['order_number'] ?? '');
            $user->clearState();

            if (filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
                $matched = $this->orders->lookupByEmail($orderNumber, $trimmed);
                if (! $matched) {
                    $this->responder->render(
                        $user,
                        '⚠ ' . e(trans('telegram.account.lookup_not_found', [], $locale)),
                        ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]
                    );

                    return;
                }

                // Email-only lookup NEVER reveals codes or links the order
                $this->responder->render(
                    $user,
                    trans('telegram.account.lookup_email_only', [
                        'order' => $matched->order_number,
                        'status' => $matched->status->label(),
                        'payment' => $matched->payment_status->label(),
                        'delivery' => $matched->delivery_status->label(),
                    ], $locale),
                    ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]
                );

                return;
            }

            $linked = $this->orders->lookupAndLinkByToken($user, $orderNumber, $trimmed);
            if (! $linked) {
                $this->responder->render(
                    $user,
                    '⚠ ' . e(trans('telegram.account.lookup_not_found', [], $locale)),
                    ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]
                );

                return;
            }

            $this->responder->render(
                $user,
                '✓ ' . e(trans('telegram.account.lookup_linked', [], $locale)),
                ['inline_keyboard' => [
                    [['text' => '📦 ' . $linked->order_number, 'callback_data' => "ord:view:{$linked->order_number}"]],
                    $this->responder->navRow($locale, 'menu:home'),
                ]]
            );
        }
    }
}
