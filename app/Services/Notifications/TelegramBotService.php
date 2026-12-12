<?php

namespace App\Services\Notifications;

use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramBotService
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function isEnabled(): bool
    {
        $enabledSetting = $this->settings->get('notifications.telegram_enabled', null);
        $enabled = $enabledSetting !== null ? (bool) $enabledSetting : (bool) config('telegram.enabled', false);

        return $enabled && $this->botToken() !== '';
    }

    public function botToken(): string
    {
        return (string) ($this->settings->get('telegram.bot_token') ?: config('telegram.bot_token', ''));
    }

    public function adminChatId(): string
    {
        return (string) ($this->settings->get('telegram.admin_chat_id') ?: config('telegram.admin_chat_id', ''));
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function sendMessage(string $chatId, string $htmlMessage): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'error' => 'Telegram bot is disabled or bot token is not configured.'];
        }

        if (trim($chatId) === '') {
            return ['ok' => false, 'error' => 'Telegram chat_id is empty.'];
        }

        $baseUrl = rtrim((string) config('telegram.api_base_url', 'https://api.telegram.org'), '/');
        $timeout = (int) config('telegram.timeout_seconds', 10);

        try {
            $response = Http::timeout($timeout)->post("{$baseUrl}/bot{$this->botToken()}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $htmlMessage,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ]);

            if ($response->successful() && ($response->json('ok') === true)) {
                return ['ok' => true, 'error' => null];
            }

            return [
                'ok' => false,
                'error' => 'HTTP ' . $response->status() . ': ' . ($response->json('description') ?? $response->body()),
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
