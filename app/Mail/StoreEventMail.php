<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StoreEventMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $lines
     */
    public function __construct(
        public string $mailSubject,
        public string $headline,
        public array $lines,
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public string $brandName = 'VaultKey Digital',
        public ?string $replyToAddress = null,
    ) {
    }

    public function envelope(): Envelope
    {
        // Strict anti-spoofing: From must always match MAIL_USERNAME (noreply@vaultkeydigital.com).
        $fromAddress = (string) config('mail.from.address', 'noreply@vaultkeydigital.com');
        $fromName = (string) config('mail.from.name', $this->brandName);

        $replyTo = trim((string) ($this->replyToAddress ?: config('mail.reply_to.address', '')));
        $replyToList = [];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $replyToName = (string) config('mail.reply_to.name', $this->brandName . ' Support');
            $replyToList[] = new Address($replyTo, $replyToName);
        }

        return new Envelope(
            from: new Address($fromAddress, $fromName),
            replyTo: $replyToList,
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.store-event',
        );
    }
}
