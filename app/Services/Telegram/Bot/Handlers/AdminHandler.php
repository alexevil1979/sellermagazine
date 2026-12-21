<?php

namespace App\Services\Telegram\Bot\Handlers;

use App\Enums\OrderStatus;
use App\Enums\TicketStatus;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\TelegramUser;
use App\Services\Analytics\DashboardMetricsService;
use App\Services\Audit\AuditLogService;
use App\Services\Notifications\NotificationService;
use App\Services\Telegram\Bot\BotResponder;
use App\Services\Telegram\TelegramAdminGuard;
use App\Services\Telegram\TelegramAnalyticsService;

class AdminHandler
{
    public function __construct(
        private readonly BotResponder $responder,
        private readonly TelegramAdminGuard $guard,
        private readonly DashboardMetricsService $metrics,
        private readonly TelegramAnalyticsService $analytics,
        private readonly AuditLogService $auditLog,
        private readonly NotificationService $notifications,
    ) {
    }

    public function showDashboard(TelegramUser $user, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $admin = $this->guard->resolveAdminUser($user->telegram_id);

        if (! $admin) {
            $this->responder->answerCallback($callbackId, trans('telegram.admin.denied', [], $locale), alert: true);
            $this->responder->render(
                $user,
                '⛔ ' . e(trans('telegram.admin.denied', [], $locale)),
                ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]
            );

            return;
        }

        $user->clearState();
        $summary = $this->metrics->summary();
        $funnel = $this->analytics->funnelSummary(30);
        $manualCount = Order::query()->where('status', OrderStatus::ManualReview->value)->count();

        $this->auditLog->log(
            action: 'telegram_admin.dashboard_viewed',
            newValues: ['telegram_id' => $user->telegram_id],
            actor: $admin,
        );

        $text = '<b>🛡 ' . e(trans('telegram.admin.title', [], $locale)) . "</b>\n\n"
            . trans('telegram.admin.dashboard_stats', [
                'revenue' => number_format((float) $summary['revenue_usd'], 2, '.', ''),
                'paid' => $summary['orders_paid'],
                'total' => $summary['orders_total'],
                'unpaid' => $summary['orders_unpaid'],
                'manual' => $manualCount,
                'refunds' => $summary['refunds_count'],
                'refund_total' => number_format((float) $summary['refunds_total_usd'], 2, '.', ''),
                'starts' => $funnel['bot_start'],
                'views' => $funnel['product_view'],
                'tg_orders' => $funnel['order_created'],
                'tg_paid' => $funnel['payment_confirmed'],
            ], $locale);

        $rows = [
            [
                ['text' => trans('telegram.admin.btn_new_orders', [], $locale), 'callback_data' => 'adm:q:new'],
                ['text' => trans('telegram.admin.btn_pending_payment', [], $locale), 'callback_data' => 'adm:q:pending'],
            ],
            [
                ['text' => trans('telegram.admin.btn_manual_queue', [], $locale), 'callback_data' => 'adm:q:manual'],
                ['text' => trans('telegram.admin.btn_tickets', [], $locale), 'callback_data' => 'adm:tickets'],
            ],
            [['text' => '🔎 ' . trans('telegram.admin.btn_search_order', [], $locale), 'callback_data' => 'adm:search']],
            $this->responder->navRow($locale, 'menu:home'),
        ];

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function showOrderQueue(TelegramUser $user, string $queue, ?string $callbackId = null): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $admin = $this->guard->resolveAdminUser($user->telegram_id);
        if (! $admin) {
            $this->responder->answerCallback($callbackId, trans('telegram.admin.denied', [], $locale), alert: true);

            return;
        }

        $statuses = match ($queue) {
            'new' => [OrderStatus::New->value],
            'pending' => [OrderStatus::PendingPayment->value],
            'manual' => [OrderStatus::ManualReview->value, OrderStatus::Paid->value],
            default => [OrderStatus::New->value],
        };

        $orders = Order::query()
            ->whereIn('status', $statuses)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $this->auditLog->log(
            action: 'telegram_admin.queue_viewed',
            newValues: ['queue' => $queue, 'count' => $orders->count()],
            actor: $admin,
        );

        $lines = ['<b>Queue: ' . strtoupper($queue) . '</b>', ''];
        if ($orders->isEmpty()) {
            $lines[] = e(trans('telegram.admin.no_items', [], $locale));
        } else {
            foreach ($orders as $o) {
                $lines[] = "<code>{$o->order_number}</code> • \${$o->total_usd} • {$o->status->label()}";
            }
        }

        $this->responder->render(
            $user,
            implode("\n", $lines),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:home')]]
        );
    }

    public function promptOrderSearch(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        if (! $this->guard->isAdmin($user->telegram_id)) {
            $this->responder->render($user, '⛔ ' . e(trans('telegram.admin.denied', [], $locale)), ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]);

            return;
        }

        $user->setState('admin_search_order', []);
        $this->responder->render(
            $user,
            e(trans('telegram.admin.search_prompt', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:home')]]
        );
    }

    public function handleOrderSearch(TelegramUser $user, string $query): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $admin = $this->guard->resolveAdminUser($user->telegram_id);
        $user->clearState();

        if (! $admin) {
            $this->responder->render($user, '⛔ ' . e(trans('telegram.admin.denied', [], $locale)), ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]);

            return;
        }

        $order = Order::query()
            ->with('items')
            ->where('order_number', strtoupper(trim($query)))
            ->first();

        $this->auditLog->log(
            action: 'telegram_admin.order_searched',
            auditable: $order,
            newValues: ['query' => strtoupper(trim($query)), 'found' => $order !== null],
            actor: $admin,
        );

        if (! $order) {
            $this->responder->render(
                $user,
                e(trans('telegram.account.lookup_not_found', [], $locale)),
                ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:home')]]
            );

            return;
        }

        // Security: Never expose plaintext digital codes to Telegram admins
        $text = "<b>Order</b> <code>{$order->order_number}</code>\n"
            . "Status: {$order->status->label()}\n"
            . "Payment: {$order->payment_status->label()}\n"
            . "Delivery: {$order->delivery_status->label()}\n"
            . "Total: \${$order->total_usd} {$order->currency}\n"
            . 'Customer: ' . e($order->customer_email) . "\n"
            . 'Source: ' . e((string) $order->source);

        $this->responder->render(
            $user,
            $text,
            ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:home')]]
        );
    }

    public function showOpenTickets(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $admin = $this->guard->resolveAdminUser($user->telegram_id);
        if (! $admin) {
            $this->responder->render($user, '⛔ ' . e(trans('telegram.admin.denied', [], $locale)), ['inline_keyboard' => [$this->responder->navRow($locale, 'menu:home')]]);

            return;
        }

        $tickets = SupportTicket::query()
            ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $rows = [];
        foreach ($tickets as $t) {
            $rows[] = [['text' => "{$t->ticket_number} — " . mb_substr($t->subject, 0, 22), 'callback_data' => "adm:tr:{$t->id}"]];
        }
        $rows[] = $this->responder->navRow($locale, 'adm:home');

        $body = $tickets->isEmpty() ? trans('telegram.admin.no_items', [], $locale) : 'Select a ticket to reply:';
        $this->responder->render($user, "<b>Open Support Tickets</b>\n\n{$body}", ['inline_keyboard' => $rows]);
    }

    public function promptTicketReply(TelegramUser $user, int $ticketId): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $admin = $this->guard->resolveAdminUser($user->telegram_id);
        if (! $admin) {
            return;
        }

        $ticket = SupportTicket::query()->find($ticketId);
        if (! $ticket) {
            $this->showOpenTickets($user);

            return;
        }

        $user->setState('admin_ticket_reply', ['ticket_id' => $ticket->id]);
        $this->responder->render(
            $user,
            e(trans('telegram.admin.ticket_reply_prompt', ['ticket' => $ticket->ticket_number], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:tickets')]]
        );
    }

    public function handleTicketReply(TelegramUser $user, string $body): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $admin = $this->guard->resolveAdminUser($user->telegram_id);
        $ticketId = (int) ($user->state_payload['ticket_id'] ?? 0);
        $user->clearState();

        if (! $admin || $ticketId <= 0) {
            return;
        }

        $ticket = SupportTicket::query()->find($ticketId);
        if (! $ticket) {
            $this->showOpenTickets($user);

            return;
        }

        $trimmed = trim($body);
        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'staff',
            'sender_id' => $admin->id,
            'body' => $trimmed,
            'created_at' => now(),
        ]);

        $ticket->update([
            'status' => TicketStatus::WaitingCustomer,
            'assigned_to' => $ticket->assigned_to ?: $admin->id,
        ]);

        $this->auditLog->log(
            action: 'support_ticket.replied',
            auditable: $ticket,
            newValues: ['via' => 'telegram_admin'],
            actor: $admin,
        );

        $this->notifications->notifySupportTicketReplied($ticket->fresh(), $trimmed);

        $this->responder->render(
            $user,
            '✓ ' . e(trans('telegram.admin.ticket_replied', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:tickets')]]
        );
    }
}
