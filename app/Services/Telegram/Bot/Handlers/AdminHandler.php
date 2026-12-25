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
use App\Services\Notifications\TelegramBotService;
use App\Services\Support\SupportAiTriageService;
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
        private readonly SupportAiTriageService $triage,
        private readonly TelegramBotService $telegram,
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
        $cardMessageId = (int) ($user->state_payload['card_message_id'] ?? 0);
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

        if ($cardMessageId > 0) {
            $this->triage->sendOrUpdateAdminCard(
                $ticket->fresh(['order', 'messages']),
                forceNew: false,
                statusFooter: '✅ Отправлен ручной ответ (' . e($admin->email) . ')',
                mode: 'replied',
                overrideMessageId: $cardMessageId,
            );
        }

        $this->responder->render(
            $user,
            '✓ ' . e(trans('telegram.admin.ticket_replied', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'adm:tickets')]]
        );
    }

    public function handleAiTriageCallback(
        TelegramUser $user,
        string $action,
        int $ticketId,
        string $arg,
        ?string $callbackId,
        ?int $messageId = null,
    ): void {
        $admin = $this->guard->resolveAdminUser($user->telegram_id);
        if (! $admin) {
            $this->responder->answerCallback($callbackId, 'Access denied.', alert: true);

            return;
        }

        $ticket = SupportTicket::query()->with(['order', 'messages'])->find($ticketId);
        if (! $ticket) {
            $this->responder->answerCallback($callbackId, 'Тикет не найден или уже удалён', alert: true);

            return;
        }

        $chatId = (string) $user->telegram_id;
        $cardMsgId = $messageId ?: ($ticket->admin_tg_message_id ? (int) $ticket->admin_tg_message_id : null);

        if ($action === 'send') {
            $idx = (int) $arg;
            $reply = $ticket->ai_analysis['suggested_replies'][$idx - 1] ?? null;
            $body = is_array($reply) ? trim((string) ($reply['reply_customer_lang'] ?? '')) : '';

            if ($body === '') {
                $this->responder->answerCallback($callbackId, 'Вариант ответа не найден', alert: true);

                return;
            }

            SupportTicketMessage::create([
                'support_ticket_id' => $ticket->id,
                'sender_type' => 'staff',
                'sender_id' => $admin->id,
                'body' => $body,
                'created_at' => now(),
            ]);

            $ticket->update([
                'status' => TicketStatus::WaitingCustomer,
                'assigned_to' => $ticket->assigned_to ?: $admin->id,
            ]);

            $this->auditLog->log(
                action: 'support_ticket.ai_reply_sent',
                auditable: $ticket,
                newValues: ['option' => $idx, 'via' => 'telegram_ai_triage'],
                actor: $admin,
            );

            $this->notifications->notifySupportTicketReplied($ticket->fresh(), $body);

            $this->triage->sendOrUpdateAdminCard(
                $ticket->fresh(['order', 'messages']),
                forceNew: false,
                statusFooter: "✅ Отправлен вариант #{$idx} (" . e($admin->email) . ')',
                mode: 'replied',
                overrideMessageId: $cardMsgId,
            );

            $this->responder->answerCallback($callbackId, "Вариант #{$idx} отправлен клиенту");

            return;
        }

        if ($action === 'custom') {
            $user->setState('admin_ticket_reply', [
                'ticket_id' => $ticket->id,
                'card_message_id' => $cardMsgId,
            ]);
            $this->responder->answerCallback($callbackId, 'Напишите ответ');
            $this->telegram->sendMessage(
                $chatId,
                '✏️ <b>[VaultKey Digital] Ответ на тикет</b> <code>' . e($ticket->ticket_number) . "</code>\n"
                . 'Кому: <code>' . e($ticket->email) . "</code>\n\n"
                . "Пришлите текст ответа одним сообщением.\nОтмена: /cancel"
            );

            return;
        }

        if ($action === 'orig') {
            $this->responder->answerCallback($callbackId, 'Оригинал отправлен');
            $raw = $this->triage->latestCustomerMessage($ticket);
            $this->telegram->sendMessage(
                $chatId,
                '📄 <b>[VaultKey Digital] Оригинал</b> <code>' . e($ticket->ticket_number) . "</code>\n"
                . '<b>От:</b> ' . e($ticket->email) . "\n"
                . '<b>Тема:</b> ' . e((string) $ticket->subject) . "\n\n"
                . e(mb_substr($raw, 0, 3500))
            );

            return;
        }

        if ($action === 'reanalyze') {
            $this->responder->answerCallback($callbackId, 'Переанализирую...');
            try {
                $this->triage->analyzeTicket($ticket);
                $footer = '🔄 Переанализировано ' . now()->format('H:i');
            } catch (\Throwable $e) {
                $footer = '⚠️ Ошибка ИИ: ' . e(mb_substr($e->getMessage(), 0, 120));
            }

            $this->triage->sendOrUpdateAdminCard(
                $ticket->fresh(['order', 'messages']),
                forceNew: false,
                statusFooter: $footer,
                overrideMessageId: $cardMsgId,
            );

            return;
        }

        if ($action === 'spam') {
            $number = $ticket->ticket_number;
            $email = $ticket->email;
            $subject = (string) $ticket->subject;

            $this->auditLog->log(
                action: 'support_ticket.marked_spam',
                auditable: $ticket,
                newValues: ['ticket_number' => $number, 'email' => $email, 'via' => 'telegram_ai_triage'],
                actor: $admin,
            );

            $ticket->messages()->delete();
            $ticket->delete();

            if ($cardMsgId) {
                $this->telegram->editMessageText(
                    $chatId,
                    $cardMsgId,
                    "🗑 <b>[VaultKey Digital] Спам удалён</b>\nТикет: <code>" . e($number) . "</code>\nОт: " . e($email) . "\nТема: " . e(mb_substr($subject, 0, 180)),
                    ['inline_keyboard' => []]
                );
            }

            $this->responder->answerCallback($callbackId, 'Удалено как спам');

            return;
        }

        if ($action === 'close') {
            $ticket->update([
                'status' => TicketStatus::Closed,
                'assigned_to' => $ticket->assigned_to ?: $admin->id,
            ]);

            $this->auditLog->log(
                action: 'support_ticket.closed',
                auditable: $ticket,
                newValues: ['via' => 'telegram_ai_triage'],
                actor: $admin,
            );

            $this->triage->sendOrUpdateAdminCard(
                $ticket->fresh(['order', 'messages']),
                forceNew: false,
                statusFooter: '✅ Тикет закрыт (' . e($admin->email) . ')',
                mode: 'closed',
                overrideMessageId: $cardMsgId,
            );

            $this->responder->answerCallback($callbackId, 'Тикет закрыт');

            return;
        }

        $this->responder->answerCallback($callbackId, 'Неизвестное действие');
    }
}
