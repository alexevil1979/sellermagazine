<?php

namespace App\Http\Controllers\Web;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Audit\AuditLogService;
use App\Services\Notifications\NotificationService;
use App\Services\Support\SupportAntiSpamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notifications,
        private readonly SupportAntiSpamService $antiSpam,
    ) {
    }

    public function index(string $locale): View
    {
        return view('store.pages.contacts', [
            'customer' => auth('customer')->user(),
            'formToken' => $this->antiSpam->issueFormToken(),
        ]);
    }

    public function store(Request $request, string $locale): RedirectResponse
    {
        $spamCheck = $this->antiSpam->inspect(
            $request,
            (string) $request->input('subject', ''),
            (string) $request->input('message', ''),
            (string) $request->input('email', ''),
        );

        if ($spamCheck['blocked']) {
            Log::info('support.antispam.blocked', [
                'reason' => $spamCheck['reason'],
                'ip' => $request->ip(),
                'email' => strtolower(trim((string) $request->input('email', ''))),
                'subject' => mb_substr((string) $request->input('subject', ''), 0, 120),
            ]);

            return back()->with('status', __('store.support.ticket_created', ['number' => 'TKT-RECEIVED']));
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:100'],
            'order_number' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'min:3', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
        ]);

        $customer = auth('customer')->user();
        $order = null;

        if (! empty($validated['order_number'])) {
            $order = Order::query()
                ->where('order_number', strtoupper(trim($validated['order_number'])))
                ->first();
        }

        $ticketNumber = $this->generateTicketNumber();

        $ticket = SupportTicket::create([
            'ticket_number' => $ticketNumber,
            'customer_id' => $customer?->id,
            'order_id' => $order?->id,
            'email' => strtolower(trim($validated['email'])),
            'telegram' => ($validated['telegram'] ?? null) ?: $customer?->telegram,
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => TicketStatus::Open,
            'priority' => 'normal',
            'locale' => $locale,
            'source' => 'web',
        ]);

        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'customer',
            'sender_id' => $customer?->id,
            'body' => trim($validated['message']),
            'created_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'support_ticket.created',
            auditable: $ticket,
            newValues: ['ticket_number' => $ticketNumber, 'email' => $ticket->email],
            actorType: 'customer',
        );

        $this->notifications->notifySupportTicketCreated($ticket);

        return back()->with('status', __('store.support.ticket_created', ['number' => $ticketNumber]));
    }

    private function generateTicketNumber(): string
    {
        do {
            $candidate = 'TKT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (SupportTicket::query()->where('ticket_number', $candidate)->exists());

        return $candidate;
    }
}
