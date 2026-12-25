<?php

namespace App\Services\Notifications;

use App\Enums\DeliveryMode;
use App\Jobs\AnalyzeSupportTicketJob;
use App\Mail\StoreEventMail;
use App\Models\Customer;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Refund;
use App\Models\SupportTicket;
use App\Models\TelegramUser;
use App\Services\Settings\SettingsService;
use App\Services\Support\SupportAiTriageService;
use App\Services\Telegram\TelegramAnalyticsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationService
{
    public function __construct(
        private readonly TelegramBotService $telegram,
        private readonly SettingsService $settings,
        private readonly ?TelegramAnalyticsService $analytics = null,
    ) {
    }

    public function notifyCustomerRegistered(Customer $customer): void
    {
        $locale = $customer->preferred_locale ?: 'en';
        $brand = $this->settings->brandName();
        $loginUrl = route('store.login', ['locale' => $locale]);

        $this->sendEmail(
            eventType: 'customer.registered',
            recipient: $customer->email,
            subject: "{$brand}: Account Registered",
            headline: "Welcome to {$brand}, {$customer->name}!",
            lines: [
                'Your customer account has been created successfully.',
                'You can sign in anytime to view your order history, payment status, and delivered digital codes.',
            ],
            actionUrl: $loginUrl,
            actionLabel: 'Sign In to Account',
            notifiable: $customer,
        );

        $this->sendAdminTelegram(
            eventType: 'customer.registered',
            text: "<b>New Customer Registered</b>\nName: " . e($customer->name) . "\nEmail: " . e($customer->email),
            notifiable: $customer,
        );
    }

    public function notifyOrderCreated(Order $order, ?string $publicToken = null): void
    {
        $locale = $order->locale ?: 'en';
        $brand = $this->settings->brandName();
        $orderUrl = $publicToken
            ? route('store.order.show', ['locale' => $locale, 'orderNumber' => $order->order_number, 'token' => $publicToken])
            : route('store.order-lookup', ['locale' => $locale]);

        $this->sendEmail(
            eventType: 'order.created',
            recipient: $order->customer_email,
            subject: "{$brand}: Order {$order->order_number} Created",
            headline: "Order {$order->order_number} Received",
            lines: [
                "Total: \${$order->total_usd} {$order->currency}",
                'Status: ' . $order->status->label(),
                'Keep your private order link secure — it grants access to your delivered digital codes once payment is verified.',
            ],
            actionUrl: $orderUrl,
            actionLabel: 'Open Order',
            notifiable: $order,
            orderId: $order->id,
        );

        $this->sendAdminTelegram(
            eventType: 'order.created',
            text: "<b>New Order</b> <code>{$order->order_number}</code>\nAmount: \${$order->total_usd} {$order->currency}\nCustomer: " . e($order->customer_email),
            notifiable: $order,
            orderId: $order->id,
        );

        $this->sendCustomerTelegram(
            telegramUserId: $this->resolveOrderTelegramId($order),
            eventType: 'order.created.customer',
            text: trans('telegram.notifications.order_created', [
                'order' => $order->order_number,
                'total' => number_format((float) $order->total_usd, 2, '.', ''),
            ], $this->resolveOrderLocale($order)),
            replyMarkup: [
                'inline_keyboard' => [[
                    ['text' => trans('telegram.notifications.btn_open_order', [], $this->resolveOrderLocale($order)), 'callback_data' => "ord:view:{$order->order_number}"],
                ]],
            ],
            notifiable: $order,
            orderId: $order->id,
        );
    }

    public function notifyPaymentPending(Order $order, ?string $paymentUrl = null): void
    {
        $locale = $this->resolveOrderLocale($order);
        $buttons = [];
        if ($paymentUrl && filter_var($paymentUrl, FILTER_VALIDATE_URL)) {
            $buttons[] = [['text' => trans('telegram.notifications.btn_pay', [], $locale), 'url' => $paymentUrl]];
        }
        $buttons[] = [['text' => trans('telegram.notifications.btn_open_order', [], $locale), 'callback_data' => "ord:view:{$order->order_number}"]];

        $this->sendCustomerTelegram(
            telegramUserId: $this->resolveOrderTelegramId($order),
            eventType: 'order.payment_pending',
            text: trans('telegram.notifications.payment_pending', [
                'order' => $order->order_number,
                'total' => number_format((float) $order->total_usd, 2, '.', ''),
            ], $locale),
            replyMarkup: ['inline_keyboard' => $buttons],
            notifiable: $order,
            orderId: $order->id,
        );
    }

    public function notifyOrderPaid(Order $order): void
    {
        $locale = $order->locale ?: 'en';
        $brand = $this->settings->brandName();

        $this->sendEmail(
            eventType: 'order.paid',
            recipient: $order->customer_email,
            subject: "{$brand}: Payment Confirmed for {$order->order_number}",
            headline: "Payment Verified for {$order->order_number}",
            lines: [
                "Paid Amount: \${$order->total_usd} {$order->currency}",
                'Your order is now queued for digital delivery.',
            ],
            actionUrl: route('store.order-lookup', ['locale' => $locale]),
            actionLabel: 'Track Order',
            notifiable: $order,
            orderId: $order->id,
        );

        $this->sendAdminTelegram(
            eventType: 'order.paid',
            text: "<b>Order Paid</b> <code>{$order->order_number}</code>\nAmount: \${$order->total_usd} {$order->currency}\nPayment ID: " . e((string) $order->fkwallet_payment_id),
            notifiable: $order,
            orderId: $order->id,
        );

        $tgId = $this->resolveOrderTelegramId($order);
        if ($tgId !== null) {
            $order->loadMissing('items');
            $hasManual = $order->items->contains(fn ($i) => $i->delivery_mode === DeliveryMode::Manual);
            $tgLocale = $this->resolveOrderLocale($order);
            $key = $hasManual ? 'telegram.notifications.order_paid_manual' : 'telegram.notifications.order_paid_auto';

            $this->sendCustomerTelegram(
                telegramUserId: $tgId,
                eventType: 'order.paid.customer',
                text: trans($key, [
                    'order' => $order->order_number,
                    'total' => number_format((float) $order->total_usd, 2, '.', ''),
                ], $tgLocale),
                replyMarkup: [
                    'inline_keyboard' => [[
                        ['text' => trans('telegram.notifications.btn_open_order', [], $tgLocale), 'callback_data' => "ord:view:{$order->order_number}"],
                    ]],
                ],
                notifiable: $order,
                orderId: $order->id,
            );

            $this->analytics?->track(
                eventName: 'payment_confirmed',
                telegramId: $tgId,
                channel: 'system',
                locale: $tgLocale,
                ids: ['order_id' => $order->id, 'customer_id' => $order->customer_id],
                metadata: ['order_number' => $order->order_number, 'total_usd' => (string) $order->total_usd],
            );
        }
    }

    public function notifyOrderDelivered(Order $order): void
    {
        $locale = $order->locale ?: 'en';
        $brand = $this->settings->brandName();

        $this->sendEmail(
            eventType: 'order.delivered',
            recipient: $order->customer_email,
            subject: "{$brand}: Digital Product Delivered ({$order->order_number})",
            headline: "Order {$order->order_number} Delivered",
            lines: [
                'Your digital items have been delivered and are ready to view inside your customer account or via your private order link.',
                'For security, digital codes are never included directly in email messages.',
            ],
            actionUrl: route('store.account', ['locale' => $locale]),
            actionLabel: 'View Delivered Codes',
            notifiable: $order,
            orderId: $order->id,
        );

        $this->sendAdminTelegram(
            eventType: 'order.delivered',
            text: "<b>Order Delivered</b> <code>{$order->order_number}</code>\nCustomer: " . e($order->customer_email),
            notifiable: $order,
            orderId: $order->id,
        );

        $tgId = $this->resolveOrderTelegramId($order);
        if ($tgId !== null) {
            $tgLocale = $this->resolveOrderLocale($order);
            $miniAppOrderUrl = $this->telegram->miniAppUrl(['order' => $order->order_number]);

            // Security: NEVER send plaintext digital codes in chat notifications
            $this->sendCustomerTelegram(
                telegramUserId: $tgId,
                eventType: 'order.delivered.customer',
                text: trans('telegram.notifications.order_delivered', [
                    'order' => $order->order_number,
                ], $tgLocale),
                replyMarkup: [
                    'inline_keyboard' => [
                        [['text' => trans('telegram.notifications.btn_view_code', [], $tgLocale), 'web_app' => ['url' => $miniAppOrderUrl]]],
                        [
                            ['text' => trans('telegram.notifications.btn_guide', [], $tgLocale), 'callback_data' => 'help:menu'],
                            ['text' => trans('telegram.notifications.btn_open_order', [], $tgLocale), 'callback_data' => "ord:view:{$order->order_number}"],
                        ],
                    ],
                ],
                notifiable: $order,
                orderId: $order->id,
            );

            $this->analytics?->track(
                eventName: 'item_delivered',
                telegramId: $tgId,
                channel: 'system',
                locale: $tgLocale,
                ids: ['order_id' => $order->id, 'customer_id' => $order->customer_id],
                metadata: ['order_number' => $order->order_number],
            );
        }
    }

    public function notifyManualDeliveryRequired(Order $order): void
    {
        $this->sendAdminTelegram(
            eventType: 'order.manual_delivery_required',
            text: "<b>Manual Delivery Action Required</b>\nOrder: <code>{$order->order_number}</code>\nAmount: \${$order->total_usd} {$order->currency}\nStatus: {$order->status->label()}",
            notifiable: $order,
            orderId: $order->id,
        );

        $tgId = $this->resolveOrderTelegramId($order);
        if ($tgId !== null) {
            $tgLocale = $this->resolveOrderLocale($order);
            $this->sendCustomerTelegram(
                telegramUserId: $tgId,
                eventType: 'order.manual_review.customer',
                text: trans('telegram.notifications.manual_review', [
                    'order' => $order->order_number,
                    'total' => number_format((float) $order->total_usd, 2, '.', ''),
                ], $tgLocale),
                replyMarkup: [
                    'inline_keyboard' => [[
                        ['text' => trans('telegram.notifications.btn_support', [], $tgLocale), 'callback_data' => 'sup:menu'],
                    ]],
                ],
                notifiable: $order,
                orderId: $order->id,
            );
        }

        $supportEmail = (string) $this->settings->get('store.support_email', config('store.support_email'));
        if ($supportEmail !== '') {
            $this->sendEmail(
                eventType: 'order.manual_delivery_required',
                recipient: $supportEmail,
                subject: "[ADMIN] Manual Delivery Needed: {$order->order_number}",
                headline: "Manual Delivery Required for {$order->order_number}",
                lines: [
                    "Order {$order->order_number} (\${$order->total_usd} {$order->currency}) is paid and awaiting manual code assignment in Filament Admin.",
                ],
                actionUrl: url('/' . config('admin.path', 'admin')),
                actionLabel: 'Open Admin Panel',
                notifiable: $order,
                orderId: $order->id,
            );
        }
    }

    public function notifyPaymentFailed(Order $order, ?string $reason = null): void
    {
        $tgId = $this->resolveOrderTelegramId($order);
        if ($tgId === null) {
            return;
        }

        $tgLocale = $this->resolveOrderLocale($order);
        $this->sendCustomerTelegram(
            telegramUserId: $tgId,
            eventType: 'order.payment_failed.customer',
            text: trans('telegram.notifications.payment_failed', [
                'order' => $order->order_number,
                'reason' => e($reason ?: 'Payment was not completed within the expected window.'),
            ], $tgLocale),
            replyMarkup: [
                'inline_keyboard' => [[
                    ['text' => trans('telegram.notifications.btn_open_order', [], $tgLocale), 'callback_data' => "ord:view:{$order->order_number}"],
                    ['text' => trans('telegram.notifications.btn_support', [], $tgLocale), 'callback_data' => 'sup:menu'],
                ]],
            ],
            notifiable: $order,
            orderId: $order->id,
        );
    }

    public function notifyRefundUpdated(Refund $refund): void
    {
        $refund->loadMissing(['order', 'customer']);
        $order = $refund->order;
        $customer = $refund->customer;
        $brand = $this->settings->brandName();
        $locale = $order?->locale ?: ($customer?->preferred_locale ?: 'en');

        if ($customer?->email) {
            $this->sendEmail(
                eventType: 'refund.updated',
                recipient: $customer->email,
                subject: "{$brand}: Refund Update ({$order?->order_number})",
                headline: "Refund Request #{$refund->id} — {$refund->status->label()}",
                lines: [
                    "Order: {$order?->order_number}",
                    "Amount: \${$refund->amount_usd} {$refund->currency}",
                    "Current Status: {$refund->status->label()}",
                ],
                actionUrl: route('store.account', ['locale' => $locale]),
                actionLabel: 'View in Account',
                notifiable: $refund,
                orderId: $order?->id,
            );
        }

        $this->sendAdminTelegram(
            eventType: 'refund.updated',
            text: "<b>Refund #{$refund->id} ({$refund->status->label()})</b>\nOrder: <code>{$order?->order_number}</code>\nAmount: \${$refund->amount_usd} {$refund->currency}",
            notifiable: $refund,
            orderId: $order?->id,
        );
    }

    public function notifySupportTicketCreated(SupportTicket $ticket): void
    {
        $brand = $this->settings->brandName();
        $locale = $ticket->locale ?: 'en';

        if (! str_ends_with($ticket->email, '@telegram.local') && ($ticket->source ?? 'web') !== 'email') {
            $this->sendEmail(
                eventType: 'support_ticket.created',
                recipient: $ticket->email,
                subject: "{$brand}: Ticket {$ticket->ticket_number} Received",
                headline: "Support Ticket {$ticket->ticket_number}",
                lines: [
                    "Subject: {$ticket->subject}",
                    'Our support team has received your inquiry and will respond shortly.',
                ],
                actionUrl: route('store.contacts', ['locale' => $locale]),
                actionLabel: 'Support Center',
                notifiable: $ticket,
                orderId: $ticket->order_id,
            );
        }

        if (app(SupportAiTriageService::class)->isEnabled()) {
            AnalyzeSupportTicketJob::dispatch($ticket->id);
        } else {
            $this->sendAdminTelegram(
                eventType: 'support_ticket.created',
                text: "<b>New Support Ticket</b> <code>{$ticket->ticket_number}</code>\nFrom: " . e($ticket->email) . "\nSubject: " . e($ticket->subject),
                notifiable: $ticket,
                orderId: $ticket->order_id,
            );
        }

        if ($ticket->telegram_user_id) {
            $tgLocale = $this->resolveUserLocale((int) $ticket->telegram_user_id, $locale);
            $this->sendCustomerTelegram(
                telegramUserId: (int) $ticket->telegram_user_id,
                eventType: 'support_ticket.created.customer',
                text: trans('telegram.notifications.ticket_created', [
                    'ticket' => $ticket->ticket_number,
                    'subject' => e($ticket->subject),
                ], $tgLocale),
                notifiable: $ticket,
                orderId: $ticket->order_id,
            );
        }
    }

    public function notifySupportTicketReplied(SupportTicket $ticket, string $replyBody): void
    {
        $brand = $this->settings->brandName();
        $locale = $ticket->locale ?: 'en';

        if (! str_ends_with($ticket->email, '@telegram.local')) {
            $this->sendEmail(
                eventType: 'support_ticket.replied',
                recipient: $ticket->email,
                subject: "{$brand}: Reply on Ticket {$ticket->ticket_number}",
                headline: "Support Reply ({$ticket->ticket_number})",
                lines: [
                    $replyBody,
                ],
                actionUrl: route('store.contacts', ['locale' => $locale]),
                actionLabel: 'Support Center',
                notifiable: $ticket,
                orderId: $ticket->order_id,
            );
        }

        if ($ticket->telegram_user_id) {
            $tgLocale = $this->resolveUserLocale((int) $ticket->telegram_user_id, $locale);
            $this->sendCustomerTelegram(
                telegramUserId: (int) $ticket->telegram_user_id,
                eventType: 'support_ticket.replied.customer',
                text: trans('telegram.notifications.ticket_replied', [
                    'ticket' => $ticket->ticket_number,
                    'reply' => e(mb_substr($replyBody, 0, 1500)),
                ], $tgLocale),
                replyMarkup: [
                    'inline_keyboard' => [[
                        ['text' => trans('telegram.support.my_tickets', [], $tgLocale), 'callback_data' => 'sup:tickets'],
                    ]],
                ],
                notifiable: $ticket,
                orderId: $ticket->order_id,
            );
        }
    }

    public function resend(NotificationLog $log): NotificationLog
    {
        $payload = $log->payload ?? [];

        if ($log->channel === 'email') {
            return $this->sendEmail(
                eventType: $log->event_type,
                recipient: $log->recipient,
                subject: $log->subject ?: 'Store Notification',
                headline: (string) ($payload['headline'] ?? $log->subject ?? 'Notification'),
                lines: (array) ($payload['lines'] ?? []),
                actionUrl: $payload['action_url'] ?? null,
                actionLabel: $payload['action_label'] ?? null,
                orderId: $log->order_id,
                existingLog: $log,
            );
        }

        if ($log->channel === 'telegram') {
            return $this->dispatchTelegram(
                eventType: $log->event_type,
                chatId: $log->recipient,
                text: (string) ($payload['text'] ?? ''),
                replyMarkup: is_array($payload['reply_markup'] ?? null) ? $payload['reply_markup'] : null,
                orderId: $log->order_id,
                existingLog: $log,
            );
        }

        return $log;
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function sendEmail(
        string $eventType,
        string $recipient,
        string $subject,
        string $headline,
        array $lines,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        ?Model $notifiable = null,
        ?int $orderId = null,
        ?NotificationLog $existingLog = null,
    ): NotificationLog {
        $brand = $this->settings->brandName();

        $log = $existingLog ?? NotificationLog::create([
            'channel' => 'email',
            'event_type' => $eventType,
            'recipient' => $recipient,
            'notifiable_type' => $notifiable?->getMorphClass(),
            'notifiable_id' => $notifiable?->getKey(),
            'order_id' => $orderId,
            'subject' => $subject,
            'payload' => [
                'headline' => $headline,
                'lines' => $lines,
                'action_url' => $actionUrl,
                'action_label' => $actionLabel,
            ],
            'status' => 'queued',
            'attempts' => 0,
        ]);

        $emailEnabled = (bool) $this->settings->get('notifications.email_enabled', true);

        if (! $emailEnabled) {
            $log->update([
                'status' => 'failed',
                'attempts' => $log->attempts + 1,
                'error_message' => 'Email notifications are disabled in settings.',
            ]);

            return $log;
        }

        try {
            $replyTo = (string) $this->settings->get(
                'store.support_email',
                config('mail.reply_to.address', config('store.support_email', 'support@vaultkeydigital.com'))
            );

            Mail::to($recipient)->send(new StoreEventMail(
                mailSubject: $subject,
                headline: $headline,
                lines: $lines,
                actionUrl: $actionUrl,
                actionLabel: $actionLabel,
                brandName: $brand,
                replyToAddress: $replyTo,
            ));

            $log->update([
                'status' => 'sent',
                'attempts' => $log->attempts + 1,
                'sent_at' => now(),
                'error_message' => null,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'attempts' => $log->attempts + 1,
                'error_message' => $e->getMessage(),
            ]);
        }

        return $log;
    }

    private function sendAdminTelegram(
        string $eventType,
        string $text,
        ?Model $notifiable = null,
        ?int $orderId = null,
    ): ?NotificationLog {
        if (! $this->telegram->isEnabled()) {
            return null;
        }

        $chatId = $this->telegram->adminChatId();
        if ($chatId === '') {
            return null;
        }

        return $this->dispatchTelegram(
            eventType: $eventType,
            chatId: $chatId,
            text: $text,
            notifiable: $notifiable,
            orderId: $orderId,
        );
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     */
    private function sendCustomerTelegram(
        ?int $telegramUserId,
        string $eventType,
        string $text,
        ?array $replyMarkup = null,
        ?Model $notifiable = null,
        ?int $orderId = null,
    ): ?NotificationLog {
        if ($telegramUserId === null || $telegramUserId <= 0 || ! $this->telegram->isEnabled()) {
            return null;
        }

        return $this->dispatchTelegram(
            eventType: $eventType,
            chatId: (string) $telegramUserId,
            text: $text,
            replyMarkup: $replyMarkup,
            notifiable: $notifiable,
            orderId: $orderId,
        );
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     */
    private function dispatchTelegram(
        string $eventType,
        string $chatId,
        string $text,
        ?array $replyMarkup = null,
        ?Model $notifiable = null,
        ?int $orderId = null,
        ?NotificationLog $existingLog = null,
    ): NotificationLog {
        $payload = ['text' => $text];
        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        $log = $existingLog ?? NotificationLog::create([
            'channel' => 'telegram',
            'event_type' => $eventType,
            'recipient' => $chatId,
            'notifiable_type' => $notifiable?->getMorphClass(),
            'notifiable_id' => $notifiable?->getKey(),
            'order_id' => $orderId,
            'subject' => $eventType,
            'payload' => $payload,
            'status' => 'queued',
            'attempts' => 0,
        ]);

        $result = $this->telegram->sendMessage($chatId, $text, $replyMarkup);

        $log->update([
            'status' => $result['ok'] ? 'sent' : 'failed',
            'attempts' => $log->attempts + 1,
            'sent_at' => $result['ok'] ? now() : $log->sent_at,
            'error_message' => $result['error'],
        ]);

        return $log;
    }

    private function resolveOrderTelegramId(Order $order): ?int
    {
        if (! empty($order->telegram_user_id)) {
            return (int) $order->telegram_user_id;
        }

        $order->loadMissing('customer');
        if (! empty($order->customer?->telegram_user_id)) {
            return (int) $order->customer->telegram_user_id;
        }

        return null;
    }

    private function resolveOrderLocale(Order $order): string
    {
        $tgId = $this->resolveOrderTelegramId($order);
        if ($tgId !== null) {
            return $this->resolveUserLocale($tgId, $order->locale ?: 'en');
        }

        return $order->locale ?: 'en';
    }

    private function resolveUserLocale(int $telegramUserId, string $fallback = 'en'): string
    {
        $userLocale = TelegramUser::query()
            ->where('telegram_id', $telegramUserId)
            ->value('preferred_locale');

        return is_string($userLocale) && $userLocale !== '' ? $userLocale : $fallback;
    }
}
