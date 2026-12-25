<?php

namespace App\Jobs;

use App\Models\SupportTicket;
use App\Services\Support\SupportAiTriageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyzeSupportTicketJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [15, 60];

    public function __construct(
        public int $ticketId,
        public bool $forceNewCard = false,
    ) {
    }

    public function handle(SupportAiTriageService $triage): void
    {
        $ticket = SupportTicket::query()->with(['order.items', 'customer', 'messages'])->find($this->ticketId);
        if (! $ticket) {
            return;
        }

        try {
            $triage->analyzeTicket($ticket);
        } catch (Throwable $e) {
            Log::warning('support_ai.analyze_failed', [
                'ticket_id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'error' => mb_substr($e->getMessage(), 0, 400),
            ]);
        }

        $triage->sendOrUpdateAdminCard($ticket->fresh(['order', 'messages']) ?? $ticket, forceNew: $this->forceNewCard);
    }
}
