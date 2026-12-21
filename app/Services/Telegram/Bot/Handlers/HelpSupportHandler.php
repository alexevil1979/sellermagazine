<?php

namespace App\Services\Telegram\Bot\Handlers;

use App\Models\TelegramUser;
use App\Services\Telegram\Bot\BotResponder;
use App\Services\Telegram\TelegramHelpService;
use App\Services\Telegram\TelegramSupportService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HelpSupportHandler
{
    public function __construct(
        private readonly BotResponder $responder,
        private readonly TelegramHelpService $help,
        private readonly TelegramSupportService $support,
    ) {
    }

    public function showHelpMenu(TelegramUser $user): void
    {
        $user->clearState();
        $user->pushNav('help:menu');
        $locale = $user->preferred_locale ?: 'en';

        $rows = [];
        $pair = [];
        foreach ($this->help->topics($locale) as $topic) {
            $pair[] = [
                'text' => mb_substr($topic['title'], 0, 26),
                'callback_data' => "help:t:{$topic['key']}",
            ];
            if (count($pair) === 2) {
                $rows[] = $pair;
                $pair = [];
            }
        }
        if ($pair !== []) {
            $rows[] = $pair;
        }

        $rows[] = [['text' => '🔎 ' . trans('telegram.help.search_btn', [], $locale), 'callback_data' => 'help:search']];
        $rows[] = $this->responder->navRow($locale, 'menu:home');

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.help.title', [], $locale)) . "</b>\n\n" . e(trans('telegram.help.subtitle', [], $locale)),
            ['inline_keyboard' => $rows]
        );
    }

    public function showHelpArticle(TelegramUser $user, string $key): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $article = $this->help->article($key, $locale);

        $rows = [];
        if (! empty($article['url'])) {
            $rows[] = [['text' => '🌐 ' . trans('telegram.product.details', [], $locale), 'url' => $article['url']]];
        }
        $rows[] = [['text' => '💬 ' . trans('telegram.menu.support', [], $locale), 'callback_data' => 'sup:menu']];
        $rows[] = $this->responder->navRow($locale, 'help:menu');

        $this->responder->render(
            $user,
            '<b>' . e($article['title']) . "</b>\n\n" . $article['body'],
            ['inline_keyboard' => $rows]
        );
    }

    public function promptHelpSearch(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $user->setState('help_search', []);

        $this->responder->render(
            $user,
            e(trans('telegram.help.search_prompt', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'help:menu')]]
        );
    }

    public function performHelpSearch(TelegramUser $user, string $query): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $user->clearState();

        $results = $this->help->search($query, $locale);
        if ($results === []) {
            $this->responder->render(
                $user,
                e(trans('telegram.help.no_results', [], $locale)),
                ['inline_keyboard' => [
                    [['text' => '💬 ' . trans('telegram.menu.support', [], $locale), 'callback_data' => 'sup:menu']],
                    $this->responder->navRow($locale, 'help:menu'),
                ]]
            );

            return;
        }

        $rows = [];
        foreach (array_slice($results, 0, 8) as $res) {
            if (str_starts_with($res['key'], 'guide:')) {
                $rows[] = [['text' => mb_substr($res['title'], 0, 38), 'url' => $res['url']]];
            } else {
                $rows[] = [['text' => mb_substr($res['title'], 0, 38), 'callback_data' => "help:t:{$res['key']}"]];
            }
        }
        $rows[] = $this->responder->navRow($locale, 'help:menu');

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.help.title', [], $locale)) . ': ' . e($query) . '</b>',
            ['inline_keyboard' => $rows]
        );
    }

    public function showSupportMenu(TelegramUser $user): void
    {
        $user->clearState();
        $user->pushNav('sup:menu');
        $locale = $user->preferred_locale ?: 'en';
        $supportHandle = ltrim((string) config('store.support_telegram', '@vaultkey_support'), '@');

        $rows = [
            [['text' => '💬 ' . trans('telegram.support.contact_operator', [], $locale), 'url' => "https://t.me/{$supportHandle}"]],
            [['text' => '✉ ' . trans('telegram.support.create_ticket', [], $locale), 'callback_data' => 'sup:new']],
            [['text' => '📋 ' . trans('telegram.support.my_tickets', [], $locale), 'callback_data' => 'sup:tickets']],
            [
                ['text' => trans('telegram.support.topics.payment', [], $locale), 'callback_data' => 'sup:faq:payment'],
                ['text' => trans('telegram.support.topics.delivery', [], $locale), 'callback_data' => 'sup:faq:delivery'],
            ],
            [
                ['text' => trans('telegram.support.topics.region', [], $locale), 'callback_data' => 'sup:faq:region'],
                ['text' => trans('telegram.support.topics.refund', [], $locale), 'callback_data' => 'sup:faq:refund'],
            ],
            $this->responder->navRow($locale, 'menu:home'),
        ];

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.support.title', [], $locale)) . "</b>\n\n" . e(trans('telegram.support.subtitle', [], $locale)),
            ['inline_keyboard' => $rows]
        );
    }

    public function showQuickFaq(TelegramUser $user, string $topic): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $faq = $this->support->quickFaqAnswer($topic, $locale);
        $supportHandle = ltrim($faq['escalate_contact'], '@');

        $this->responder->render(
            $user,
            '<b>' . e($faq['title']) . "</b>\n\n" . e($faq['body']) . "\n\n" . e(trans('telegram.support.need_human', [], $locale)),
            ['inline_keyboard' => [
                [['text' => '💬 ' . trans('telegram.support.contact_operator', [], $locale), 'url' => "https://t.me/{$supportHandle}"]],
                [['text' => '✉ ' . trans('telegram.support.create_ticket', [], $locale), 'callback_data' => "sup:topic:{$topic}"]],
                $this->responder->navRow($locale, 'sup:menu'),
            ]]
        );
    }

    public function showMyTickets(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $tickets = $this->support->listUserTickets($user, 10);

        if ($tickets->isEmpty()) {
            $this->responder->render(
                $user,
                '<b>' . e(trans('telegram.support.my_tickets', [], $locale)) . "</b>\n\n" . e(trans('telegram.support.no_tickets', [], $locale)),
                ['inline_keyboard' => [
                    [['text' => '✉ ' . trans('telegram.support.create_ticket', [], $locale), 'callback_data' => 'sup:new']],
                    $this->responder->navRow($locale, 'sup:menu'),
                ]]
            );

            return;
        }

        $lines = ['<b>' . e(trans('telegram.support.my_tickets', [], $locale)) . '</b>', ''];
        foreach ($tickets as $t) {
            $lines[] = "<code>{$t->ticket_number}</code> — <b>{$t->status->label()}</b>\n" . e($t->subject);
        }

        $this->responder->render(
            $user,
            implode("\n\n", $lines),
            ['inline_keyboard' => [
                [['text' => '✉ ' . trans('telegram.support.create_ticket', [], $locale), 'callback_data' => 'sup:new']],
                $this->responder->navRow($locale, 'sup:menu'),
            ]]
        );
    }

    public function startTicketTopicSelection(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $rows = [];
        foreach (['payment', 'delivery', 'region', 'refund', 'other'] as $topic) {
            $rows[] = [['text' => trans("telegram.support.topics.{$topic}", [], $locale), 'callback_data' => "sup:topic:{$topic}"]];
        }
        $rows[] = $this->responder->navRow($locale, 'sup:menu');

        $this->responder->render(
            $user,
            e(trans('telegram.support.choose_topic', [], $locale)),
            ['inline_keyboard' => $rows]
        );
    }

    public function startTicketWithTopic(TelegramUser $user, string $topic): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $user->setState('support_order', ['topic' => $topic]);

        $this->responder->render(
            $user,
            e(trans('telegram.support.enter_order', [], $locale)),
            ['inline_keyboard' => [
                [['text' => trans('telegram.checkout.skip', [], $locale), 'callback_data' => 'sup:skip_order']],
                $this->responder->navRow($locale, 'sup:menu'),
            ]]
        );
    }

    public function skipTicketOrder(TelegramUser $user): void
    {
        $draft = is_array($user->state_payload) ? $user->state_payload : [];
        $draft['order_number'] = null;
        $user->setState('support_message', $draft);
        $locale = $user->preferred_locale ?: 'en';

        $this->responder->render(
            $user,
            e(trans('telegram.support.enter_message', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'sup:menu')]]
        );
    }

    public function handleTextInput(TelegramUser $user, string $text): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $draft = is_array($user->state_payload) ? $user->state_payload : [];
        $trimmed = trim($text);

        if ($user->state === 'support_order') {
            $draft['order_number'] = strtoupper($trimmed);
            $user->setState('support_message', $draft);
            $this->responder->render(
                $user,
                e(trans('telegram.support.enter_message', [], $locale)),
                ['inline_keyboard' => [$this->responder->navRow($locale, 'sup:menu')]]
            );

            return;
        }

        if ($user->state === 'support_message') {
            if (mb_strlen($trimmed) < 10) {
                $this->responder->render(
                    $user,
                    e(trans('telegram.support.enter_message', [], $locale)),
                    ['inline_keyboard' => [$this->responder->navRow($locale, 'sup:menu')]]
                );

                return;
            }
            $draft['message'] = $trimmed;
            $user->setState('support_photo', $draft);
            $this->responder->render(
                $user,
                e(trans('telegram.support.send_screenshot', [], $locale)),
                ['inline_keyboard' => [
                    [['text' => trans('telegram.checkout.skip', [], $locale), 'callback_data' => 'sup:submit']],
                    $this->responder->navRow($locale, 'sup:menu'),
                ]]
            );
        }
    }

    public function handlePhotoAndSubmit(TelegramUser $user, array $photoSizes, ?string $caption = null): void
    {
        $draft = is_array($user->state_payload) ? $user->state_payload : [];
        $largest = end($photoSizes);
        $attachmentPath = null;

        if (is_array($largest) && ! empty($largest['file_id'])) {
            $downloaded = $this->responder->bot()->downloadFile((string) $largest['file_id']);
            if ($downloaded !== null) {
                $filename = 'support_attachments/' . now()->format('Ymd') . '_' . Str::random(16) . '.' . $downloaded['extension'];
                Storage::disk('local')->put($filename, $downloaded['content']);
                $attachmentPath = $filename;
            }
        }

        if ($caption !== null && trim($caption) !== '' && empty($draft['message'])) {
            $draft['message'] = trim($caption);
        }

        $draft['attachment_path'] = $attachmentPath;
        $user->state_payload = $draft;
        $user->save();

        $this->submitTicket($user);
    }

    public function submitTicket(TelegramUser $user): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $draft = is_array($user->state_payload) ? $user->state_payload : [];
        $message = trim((string) ($draft['message'] ?? ''));

        if ($message === '') {
            $this->showSupportMenu($user);

            return;
        }

        $ticket = $this->support->createTicket($user, [
            'topic' => $draft['topic'] ?? 'other',
            'order_number' => $draft['order_number'] ?? null,
            'message' => $message,
            'attachment_path' => $draft['attachment_path'] ?? null,
        ], 'bot');

        $user->clearState();
        $supportHandle = ltrim((string) config('store.support_telegram', '@vaultkey_support'), '@');

        $this->responder->render(
            $user,
            trans('telegram.support.ticket_created', ['number' => $ticket->ticket_number], $locale),
            ['inline_keyboard' => [
                [['text' => '💬 ' . trans('telegram.support.contact_operator', [], $locale), 'url' => "https://t.me/{$supportHandle}"]],
                $this->responder->navRow($locale, 'sup:menu'),
            ]]
        );
    }
}
