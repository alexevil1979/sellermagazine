<?php

namespace App\Services\Telegram;

use App\Enums\TicketStatus;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\TelegramUser;
use App\Services\Audit\AuditLogService;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class TelegramSupportService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notifications,
        private readonly TelegramAnalyticsService $analytics,
        private readonly TelegramHelpService $help,
    ) {
    }

    /**
     * @param  array{
     *     topic?: string|null,
     *     subject?: string|null,
     *     order_number?: string|null,
     *     email?: string|null,
     *     message: string,
     *     attachment_path?: string|null
     * }  $data
     */
    public function createTicket(TelegramUser $tgUser, array $data, string $channel = 'bot'): SupportTicket
    {
        $order = null;
        if (! empty($data['order_number'])) {
            $order = Order::query()
                ->where('order_number', strtoupper(trim((string) $data['order_number'])))
                ->first();
        }

        $topic = (string) ($data['topic'] ?? 'other');
        $subject = trim((string) ($data['subject'] ?? trans("telegram.support.topics.{$topic}", [], $tgUser->preferred_locale ?: 'en')));
        if ($subject === '') {
            $subject = 'Support Request';
        }

        $email = strtolower(trim((string) ($data['email'] ?? $tgUser->contact_email ?? '')));
        if ($email === '') {
            $email = 'tg-' . $tgUser->telegram_id . '@telegram.local';
        }

        $ticketNumber = $this->generateTicketNumber();
        $messageBody = trim((string) $data['message']);

        $ticket = SupportTicket::create([
            'ticket_number' => $ticketNumber,
            'customer_id' => $tgUser->customer_id,
            'order_id' => $order?->id,
            'email' => $email,
            'telegram' => $tgUser->displayContact(),
            'telegram_user_id' => $tgUser->telegram_id,
            'subject' => mb_substr($subject, 0, 180),
            'message' => mb_substr($messageBody, 0, 4000),
            'attachment_path' => $data['attachment_path'] ?? null,
            'status' => TicketStatus::Open,
            'priority' => $topic === 'payment' || $topic === 'delivery' ? 'high' : 'normal',
            'locale' => $tgUser->preferred_locale ?: 'en',
            'source' => 'telegram',
        ]);

        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'customer',
            'sender_id' => $tgUser->customer_id,
            'body' => mb_substr($messageBody, 0, 4000),
            'created_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'support_ticket.created',
            auditable: $ticket,
            newValues: [
                'ticket_number' => $ticketNumber,
                'telegram_user_id' => $tgUser->telegram_id,
                'source' => $channel,
            ],
            actorType: 'customer',
        );

        $this->analytics->track(
            eventName: 'support_ticket_created',
            telegramId: $tgUser->telegram_id,
            channel: $channel,
            locale: $tgUser->preferred_locale ?: 'en',
            ids: ['customer_id' => $tgUser->customer_id, 'order_id' => $order?->id],
            metadata: ['ticket_number' => $ticketNumber, 'topic' => $topic],
        );

        $this->notifications->notifySupportTicketCreated($ticket);

        return $ticket;
    }

    /**
     * @return Collection<int, SupportTicket>
     */
    public function listUserTickets(TelegramUser $tgUser, int $limit = 10): Collection
    {
        return SupportTicket::query()
            ->where(function ($q) use ($tgUser) {
                $q->where('telegram_user_id', $tgUser->telegram_id);
                if ($tgUser->customer_id !== null) {
                    $q->orWhere('customer_id', $tgUser->customer_id);
                }
            })
            ->with(['order', 'messages'])
            ->orderByDesc('id')
            ->limit(max(1, min(30, $limit)))
            ->get();
    }

    /**
     * @return array{title: string, body: string, escalate_contact: string}
     */
    public function quickFaqAnswer(string $topic, string $locale = 'en'): array
    {
        $map = [
            'payment' => 'how_to_pay',
            'delivery' => 'code_issue',
            'region' => 'psn_region',
            'refund' => 'refunds',
        ];

        $article = $this->help->article($map[$topic] ?? 'faq', $locale);

        return [
            'title' => $article['title'],
            'body' => mb_substr(strip_tags($article['body']), 0, 900),
            'escalate_contact' => (string) config('store.support_telegram', '@vaultkey_support'),
        ];
    }

    private function generateTicketNumber(): string
    {
        do {
            $candidate = 'TKT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (SupportTicket::query()->where('ticket_number', $candidate)->exists());

        return $candidate;
    }
}
