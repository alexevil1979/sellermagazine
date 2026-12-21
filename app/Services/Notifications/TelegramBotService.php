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

    public function botUsername(): string
    {
        return ltrim((string) ($this->settings->get('telegram.bot_username') ?: config('telegram.bot_username', '')), '@');
    }

    public function webhookSecret(): string
    {
        return (string) config('telegram.webhook_secret', '');
    }

    public function adminChatId(): string
    {
        return (string) ($this->settings->get('telegram.admin_chat_id') ?: config('telegram.admin_chat_id', ''));
    }

    /**
     * @param  array<string, string|int>  $params
     */
    public function miniAppUrl(array $params = []): string
    {
        $configured = trim((string) ($this->settings->get('telegram.mini_app_url') ?: config('telegram.mini_app_url', '')));
        $base = $configured !== ''
            ? rtrim($configured, '/')
            : rtrim((string) config('app.url', 'https://vaultkeydigital.com'), '/') . '/tg-app';

        if ($params === []) {
            return $base;
        }

        $sep = str_contains($base, '?') ? '&' : '?';

        return $base . $sep . http_build_query($params);
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array{ok: bool, error: ?string, message_id: ?int}
     */
    public function sendMessage(string $chatId, string $htmlMessage, ?array $replyMarkup = null, bool $disablePreview = true): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'error' => 'Telegram bot is disabled or bot token is not configured.', 'message_id' => null];
        }

        if (trim($chatId) === '') {
            return ['ok' => false, 'error' => 'Telegram chat_id is empty.', 'message_id' => null];
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $htmlMessage,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => $disablePreview,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        $res = $this->callApi('sendMessage', $payload);

        return [
            'ok' => $res['ok'],
            'error' => $res['error'],
            'message_id' => isset($res['result']['message_id']) ? (int) $res['result']['message_id'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array{ok: bool, error: ?string, message_id: ?int}
     */
    public function editMessageText(string $chatId, int $messageId, string $htmlMessage, ?array $replyMarkup = null, bool $disablePreview = true): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'error' => 'Telegram bot is disabled or bot token is not configured.', 'message_id' => null];
        }

        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $htmlMessage,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => $disablePreview,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        $res = $this->callApi('editMessageText', $payload);

        // Treat "message is not modified" as a successful no-op on double clicks
        if (! $res['ok'] && is_string($res['error']) && str_contains(strtolower($res['error']), 'message is not modified')) {
            return ['ok' => true, 'error' => null, 'message_id' => $messageId];
        }

        return [
            'ok' => $res['ok'],
            'error' => $res['error'],
            'message_id' => isset($res['result']['message_id']) ? (int) $res['result']['message_id'] : $messageId,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array{ok: bool, error: ?string, message_id: ?int}
     */
    public function sendPhoto(string $chatId, string $photoUrl, string $htmlCaption, ?array $replyMarkup = null): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'error' => 'Telegram bot is disabled.', 'message_id' => null];
        }

        $payload = [
            'chat_id' => $chatId,
            'photo' => $photoUrl,
            'caption' => mb_substr($htmlCaption, 0, 1020),
            'parse_mode' => 'HTML',
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        $res = $this->callApi('sendPhoto', $payload);

        return [
            'ok' => $res['ok'],
            'error' => $res['error'],
            'message_id' => isset($res['result']['message_id']) ? (int) $res['result']['message_id'] : null,
        ];
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null, bool $showAlert = false): array
    {
        if (! $this->isEnabled() || trim($callbackQueryId) === '') {
            return ['ok' => false, 'error' => 'Skipped'];
        }

        $payload = ['callback_query_id' => $callbackQueryId];
        if ($text !== null && $text !== '') {
            $payload['text'] = mb_substr($text, 0, 200);
            $payload['show_alert'] = $showAlert;
        }

        $res = $this->callApi('answerCallbackQuery', $payload);

        return ['ok' => $res['ok'], 'error' => $res['error']];
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function setWebhook(string $url, string $secretToken, array $allowedUpdates = ['message', 'callback_query']): array
    {
        $res = $this->callApi('setWebhook', [
            'url' => $url,
            'secret_token' => $secretToken,
            'allowed_updates' => $allowedUpdates,
            'drop_pending_updates' => false,
        ]);

        return ['ok' => $res['ok'], 'error' => $res['error']];
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function deleteWebhook(bool $dropPending = false): array
    {
        $res = $this->callApi('deleteWebhook', ['drop_pending_updates' => $dropPending]);

        return ['ok' => $res['ok'], 'error' => $res['error']];
    }

    /**
     * @return array{ok: bool, error: ?string, result: array<string, mixed>}
     */
    public function getWebhookInfo(): array
    {
        return $this->callApi('getWebhookInfo', []);
    }

    /**
     * @param  list<array{command: string, description: string}>  $commands
     * @return array{ok: bool, error: ?string}
     */
    public function setMyCommands(array $commands, ?string $languageCode = null): array
    {
        $payload = ['commands' => $commands];
        if ($languageCode !== null && $languageCode !== '') {
            $payload['language_code'] = $languageCode;
        }

        $res = $this->callApi('setMyCommands', $payload);

        return ['ok' => $res['ok'], 'error' => $res['error']];
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function setChatMenuButton(string $url, string $text = 'Open Store'): array
    {
        $res = $this->callApi('setChatMenuButton', [
            'menu_button' => [
                'type' => 'web_app',
                'text' => mb_substr($text, 0, 32),
                'web_app' => ['url' => $url],
            ],
        ]);

        return ['ok' => $res['ok'], 'error' => $res['error']];
    }

    /**
     * Download a Telegram file safely (used for support ticket screenshots).
     *
     * @return array{content: string, extension: string}|null
     */
    public function downloadFile(string $fileId, int $maxBytes = 5_242_880): ?array
    {
        if (! $this->isEnabled() || trim($fileId) === '') {
            return null;
        }

        $info = $this->callApi('getFile', ['file_id' => $fileId]);
        if (! $info['ok']) {
            return null;
        }

        $filePath = (string) ($info['result']['file_path'] ?? '');
        $fileSize = (int) ($info['result']['file_size'] ?? 0);
        if ($filePath === '' || ($fileSize > 0 && $fileSize > $maxBytes)) {
            return null;
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $baseUrl = rtrim((string) config('telegram.api_base_url', 'https://api.telegram.org'), '/');
        $timeout = (int) config('telegram.timeout_seconds', 10);

        try {
            $resp = Http::timeout($timeout)->get("{$baseUrl}/file/bot{$this->botToken()}/" . ltrim($filePath, '/'));
            if (! $resp->successful() || strlen($resp->body()) > $maxBytes) {
                return null;
            }

            return ['content' => $resp->body(), 'extension' => $ext];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, error: ?string, result: array<string, mixed>}
     */
    private function callApi(string $method, array $payload): array
    {
        $token = $this->botToken();
        if ($token === '') {
            return ['ok' => false, 'error' => 'Bot token is not configured.', 'result' => []];
        }

        $baseUrl = rtrim((string) config('telegram.api_base_url', 'https://api.telegram.org'), '/');
        $timeout = (int) config('telegram.timeout_seconds', 10);

        try {
            $response = Http::timeout($timeout)->post("{$baseUrl}/bot{$token}/{$method}", $payload);

            if ($response->successful() && ($response->json('ok') === true)) {
                $result = $response->json('result');

                return [
                    'ok' => true,
                    'error' => null,
                    'result' => is_array($result) ? $result : [],
                ];
            }

            return [
                'ok' => false,
                'error' => 'HTTP ' . $response->status() . ': ' . ($response->json('description') ?? $response->body()),
                'result' => [],
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage(), 'result' => []];
        }
    }
}
