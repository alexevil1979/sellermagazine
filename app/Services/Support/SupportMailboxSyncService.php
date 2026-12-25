<?php

namespace App\Services\Support;

use App\Enums\TicketStatus;
use App\Jobs\AnalyzeSupportTicketJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SupportMailboxSyncService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @return array{checked: int, imported: int, appended: int, skipped: int, errors: array<int, string>, preview: array<int, array<string, string>>}
     */
    public function sync(?int $limit = null, bool $dryRun = false): array
    {
        $result = [
            'checked' => 0,
            'imported' => 0,
            'appended' => 0,
            'skipped' => 0,
            'errors' => [],
            'preview' => [],
        ];

        if (! (bool) config('support_ai.imap.enabled', false)) {
            return $result;
        }

        if (! extension_loaded('imap')) {
            $result['errors'][] = 'PHP IMAP extension is not loaded.';

            return $result;
        }

        $host = trim((string) config('support_ai.imap.host', ''));
        $port = (int) config('support_ai.imap.port', 993);
        $encryption = strtolower(trim((string) config('support_ai.imap.encryption', 'ssl')));
        $folder = trim((string) config('support_ai.imap.folder', 'INBOX')) ?: 'INBOX';
        $username = trim((string) config('support_ai.imap.username', ''));
        $password = (string) config('support_ai.imap.password', '');
        $limit = max(1, min(100, $limit ?? (int) config('support_ai.imap.limit', 30)));

        if ($host === '' || $username === '' || $password === '') {
            $result['errors'][] = 'IMAP credentials are incomplete.';

            return $result;
        }

        $flags = match ($encryption) {
            'ssl' => '/imap/ssl',
            'tls' => '/imap/tls',
            default => '/imap/notls',
        };
        $mailboxString = sprintf('{%s:%d%s}%s', $host, $port, $flags, $folder);

        $mbox = @imap_open($mailboxString, $username, $password, OP_READONLY, 1);
        if (! $mbox) {
            $err = implode(' | ', imap_errors() ?: ['IMAP connection failed']);
            $result['errors'][] = $err;
            Log::warning('support_imap.connect_failed', ['error' => mb_substr($err, 0, 300)]);

            return $result;
        }

        try {
            $uids = @imap_search($mbox, 'ALL', SE_UID) ?: [];
            rsort($uids);
            $uids = array_slice($uids, 0, $limit);

            foreach ($uids as $uid) {
                $uid = (int) $uid;
                $result['checked']++;

                try {
                    $status = $this->processMessage($mbox, $uid, $username, $dryRun, $result['preview']);
                    $result[$status]++;
                } catch (Throwable $e) {
                    $result['errors'][] = "UID {$uid}: " . mb_substr($e->getMessage(), 0, 200);
                }
            }
        } finally {
            @imap_errors();
            @imap_alerts();
            @imap_close($mbox);
        }

        return $result;
    }

    /**
     * @param  resource|\IMAP\Connection  $mbox
     * @param  array<int, array<string, string>>  $preview
     * @return 'imported'|'appended'|'skipped'
     */
    private function processMessage(mixed $mbox, int $uid, string $selfAddress, bool $dryRun, array &$preview): string
    {
        $rawHeaders = (string) (@imap_fetchheader($mbox, $uid, FT_UID) ?: '');
        $headerInfo = @imap_headerinfo($mbox, @imap_msgno($mbox, $uid));
        if (! $headerInfo) {
            return 'skipped';
        }

        $fromEmail = strtolower(trim($this->extractFromEmail($headerInfo)));
        $subject = trim($this->decodeMime((string) ($headerInfo->subject ?? '')));
        if ($subject === '') {
            $subject = '(No subject)';
        }

        $messageId = trim((string) ($headerInfo->message_id ?? ''));
        $externalId = $messageId !== '' ? mb_substr(trim($messageId, '<> '), 0, 250) : "imap-uid-{$uid}";

        if ($this->shouldSkipEmail($fromEmail, $selfAddress, $rawHeaders)) {
            return 'skipped';
        }

        $alreadyInTickets = SupportTicket::query()
            ->where('external_message_id', $externalId)
            ->orWhere('imap_uid', $uid)
            ->exists();
        $alreadyInMessages = SupportTicketMessage::query()
            ->where('external_message_id', $externalId)
            ->exists();

        if ($alreadyInTickets || $alreadyInMessages) {
            return 'skipped';
        }

        $body = $this->extractBody($mbox, $uid);
        $body = trim(mb_substr($body, 0, 4000));
        if ($body === '') {
            $body = '(Empty message body)';
        }

        $matchedTicket = null;
        if (preg_match('/\b(TKT-\d{8}-[A-Z0-9]{6})\b/i', $subject . "\n" . $body, $m) === 1) {
            $matchedTicket = SupportTicket::query()->where('ticket_number', strtoupper($m[1]))->first();
        }

        if ($dryRun) {
            $preview[] = [
                'uid' => (string) $uid,
                'from' => $fromEmail,
                'subject' => mb_substr($subject, 0, 100),
                'action' => $matchedTicket ? "append:{$matchedTicket->ticket_number}" : 'new_ticket',
            ];

            return $matchedTicket ? 'appended' : 'imported';
        }

        if ($matchedTicket) {
            SupportTicketMessage::create([
                'support_ticket_id' => $matchedTicket->id,
                'sender_type' => 'customer',
                'sender_id' => $matchedTicket->customer_id,
                'body' => $body,
                'external_message_id' => $externalId,
                'created_at' => now(),
            ]);

            $matchedTicket->update(['status' => TicketStatus::Open]);
            AnalyzeSupportTicketJob::dispatch($matchedTicket->id, forceNewCard: true);

            return 'appended';
        }

        $customer = Customer::query()->whereRaw('LOWER(email) = ?', [$fromEmail])->first();
        $order = null;
        if (preg_match('/\b(ORD-[A-Z0-9-]{6,32})\b/i', $subject . "\n" . $body, $om) === 1) {
            $order = Order::query()->where('order_number', strtoupper($om[1]))->first();
        }

        $ticketNumber = $this->generateTicketNumber();
        $locale = preg_match('/[\p{Cyrillic}]/u', $subject . ' ' . $body) === 1 ? 'ru' : 'en';

        $ticket = SupportTicket::create([
            'ticket_number' => $ticketNumber,
            'customer_id' => $customer?->id,
            'order_id' => $order?->id,
            'email' => $fromEmail,
            'telegram' => $customer?->telegram,
            'subject' => mb_substr($subject, 0, 180),
            'message' => $body,
            'status' => TicketStatus::Open,
            'priority' => 'normal',
            'locale' => $locale,
            'source' => 'email',
            'external_message_id' => $externalId,
            'imap_uid' => $uid,
        ]);

        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'customer',
            'sender_id' => $customer?->id,
            'body' => $body,
            'external_message_id' => $externalId,
            'created_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'support_ticket.email_ingested',
            auditable: $ticket,
            newValues: ['ticket_number' => $ticketNumber, 'email' => $fromEmail, 'imap_uid' => $uid],
            actorType: 'system',
        );

        AnalyzeSupportTicketJob::dispatch($ticket->id);

        return 'imported';
    }

    private function shouldSkipEmail(string $fromEmail, string $selfAddress, string $rawHeaders): bool
    {
        if ($fromEmail === '' || ! filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        if ($fromEmail === strtolower($selfAddress) || str_ends_with($fromEmail, '@vaultkeydigital.com')) {
            return true;
        }

        if (preg_match('/^(mailer-daemon|postmaster|no-?reply|do-?not-?reply|bounce)/i', $fromEmail) === 1) {
            return true;
        }

        if (preg_match('/^Auto-Submitted:\s*auto-/mi', $rawHeaders) === 1) {
            return true;
        }

        if (preg_match('/^X-Spam-Flag:\s*YES/mi', $rawHeaders) === 1) {
            return true;
        }

        return false;
    }

    private function extractFromEmail(object $headerInfo): string
    {
        $from = $headerInfo->from[0] ?? null;
        if (! is_object($from) || empty($from->mailbox) || empty($from->host)) {
            return '';
        }

        return $from->mailbox . '@' . $from->host;
    }

    /**
     * @param  resource|\IMAP\Connection  $mbox
     */
    private function extractBody(mixed $mbox, int $uid): string
    {
        $msgNo = @imap_msgno($mbox, $uid);
        $structure = @imap_fetchstructure($mbox, $msgNo);
        if (! $structure) {
            return trim(strip_tags((string) @imap_body($mbox, $uid, FT_UID | FT_PEEK)));
        }

        $plain = $this->findPart($mbox, $msgNo, $structure, 'PLAIN');
        if ($plain !== null && trim($plain) !== '') {
            return $plain;
        }

        $html = $this->findPart($mbox, $msgNo, $structure, 'HTML');
        if ($html !== null && trim($html) !== '') {
            $text = html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/p>|<\/div>/i', "\n", $html) ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
        }

        return trim(strip_tags((string) @imap_body($mbox, $uid, FT_UID | FT_PEEK)));
    }

    /**
     * @param  resource|\IMAP\Connection  $mbox
     */
    private function findPart(mixed $mbox, int $msgNo, object $structure, string $subtype, string $prefix = ''): ?string
    {
        $currentSubtype = strtoupper((string) ($structure->subtype ?? ''));
        $isText = ((int) ($structure->type ?? 0)) === 0;

        if ($isText && $currentSubtype === $subtype) {
            $raw = $prefix === ''
                ? (string) @imap_body($mbox, $msgNo, FT_PEEK)
                : (string) @imap_fetchbody($mbox, $msgNo, $prefix, FT_PEEK);

            return $this->decodePart($raw, (int) ($structure->encoding ?? 0), $this->extractCharset($structure));
        }

        if (! empty($structure->parts) && is_array($structure->parts)) {
            foreach ($structure->parts as $index => $part) {
                $partNumber = $prefix === '' ? (string) ($index + 1) : "{$prefix}." . ($index + 1);
                $found = $this->findPart($mbox, $msgNo, $part, $subtype, $partNumber);
                if ($found !== null && trim($found) !== '') {
                    return $found;
                }
            }
        }

        return null;
    }

    private function decodePart(string $data, int $encoding, string $charset): string
    {
        $decoded = match ($encoding) {
            3 => base64_decode($data, true) ?: $data,
            4 => quoted_printable_decode($data),
            default => $data,
        };

        $charset = strtoupper(trim($charset));
        if ($charset !== '' && $charset !== 'UTF-8' && $charset !== 'UTF8') {
            $converted = @mb_convert_encoding($decoded, 'UTF-8', $charset);
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }

        return $decoded;
    }

    private function extractCharset(object $structure): string
    {
        if (! empty($structure->parameters) && is_array($structure->parameters)) {
            foreach ($structure->parameters as $param) {
                if (isset($param->attribute) && strtolower((string) $param->attribute) === 'charset') {
                    return (string) ($param->value ?? 'UTF-8');
                }
            }
        }

        return 'UTF-8';
    }

    private function decodeMime(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $elements = @imap_mime_header_decode($value);
        if (! is_array($elements)) {
            return $value;
        }

        $out = '';
        foreach ($elements as $el) {
            $charset = strtoupper((string) ($el->charset ?? 'default'));
            $text = (string) ($el->text ?? '');
            if ($charset !== 'DEFAULT' && $charset !== 'UTF-8' && $charset !== 'UTF8') {
                $converted = @mb_convert_encoding($text, 'UTF-8', $charset);
                $out .= is_string($converted) ? $converted : $text;
            } else {
                $out .= $text;
            }
        }

        return $out;
    }

    private function generateTicketNumber(): string
    {
        do {
            $candidate = 'TKT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (SupportTicket::query()->where('ticket_number', $candidate)->exists());

        return $candidate;
    }
}
