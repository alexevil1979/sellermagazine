<?php

namespace App\Services\Telegram\Bot;

use App\Models\TelegramUser;
use App\Services\Notifications\TelegramBotService;

class BotResponder
{
    public function __construct(
        private readonly TelegramBotService $bot,
    ) {
    }

    /**
     * Edit the existing bot message to avoid flooding the chat, or send a new one if unavailable.
     *
     * @param  array<string, mixed>  $replyMarkup
     */
    public function render(TelegramUser $user, string $htmlText, array $replyMarkup, bool $forceNew = false): void
    {
        $chatId = (string) $user->telegram_id;
        $messageId = $user->last_bot_message_id;

        if (! $forceNew && $messageId) {
            $edit = $this->bot->editMessageText($chatId, $messageId, $htmlText, $replyMarkup);
            if ($edit['ok']) {
                return;
            }
        }

        $sent = $this->bot->sendMessage($chatId, $htmlText, $replyMarkup);
        if ($sent['ok'] && $sent['message_id']) {
            $user->update(['last_bot_message_id' => $sent['message_id']]);
        }
    }

    /**
     * @param  array<string, mixed>  $replyMarkup
     */
    public function sendFresh(TelegramUser $user, string $htmlText, array $replyMarkup): void
    {
        $this->render($user, $htmlText, $replyMarkup, forceNew: true);
    }

    public function answerCallback(?string $callbackQueryId, ?string $text = null, bool $alert = false): void
    {
        if ($callbackQueryId) {
            $this->bot->answerCallbackQuery($callbackQueryId, $text, $alert);
        }
    }

    /**
     * @return list<array<string, string>>
     */
    public function navRow(string $locale, ?string $backCallback = 'nav:back'): array
    {
        $row = [];
        if ($backCallback !== null && $backCallback !== '') {
            $row[] = [
                'text' => '← ' . trans('telegram.menu.back', [], $locale),
                'callback_data' => $backCallback,
            ];
        }
        $row[] = [
            'text' => '⌂ ' . trans('telegram.menu.main_menu', [], $locale),
            'callback_data' => 'menu:home',
        ];

        return $row;
    }

    public function miniAppUrl(array $params = []): string
    {
        return $this->bot->miniAppUrl($params);
    }

    public function bot(): TelegramBotService
    {
        return $this->bot;
    }
}
