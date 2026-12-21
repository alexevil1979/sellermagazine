<?php

namespace App\Console\Commands;

use App\Services\Notifications\TelegramBotService;
use Illuminate\Console\Command;

class TelegramWebhookInfoCommand extends Command
{
    protected $signature = 'telegram:webhook-info';
    protected $description = 'Inspect Telegram Bot webhook configuration and health';

    public function handle(TelegramBotService $bot): int
    {
        $this->line('Bot enabled: ' . ($bot->isEnabled() ? 'YES' : 'NO'));
        $this->line('Bot token configured: ' . ($bot->botToken() !== '' ? 'YES' : 'NO'));
        $this->line('Webhook secret configured: ' . (strlen($bot->webhookSecret()) >= 16 ? 'YES' : 'NO'));
        $this->line('Mini App URL: ' . $bot->miniAppUrl());
        $this->line('Admin IDs configured: ' . count((array) config('telegram.admin_ids', [])));

        if ($bot->botToken() === '') {
            $this->warn('Set TELEGRAM_BOT_TOKEN to query live webhook info.');

            return self::SUCCESS;
        }

        $info = $bot->getWebhookInfo();
        if (! $info['ok']) {
            $this->error('getWebhookInfo failed: ' . $info['error']);

            return self::FAILURE;
        }

        $r = $info['result'];
        $this->line('URL: ' . ($r['url'] ?? '(none)'));
        $this->line('Pending updates: ' . ($r['pending_update_count'] ?? 0));
        if (! empty($r['last_error_message'])) {
            $this->error('Last error: ' . $r['last_error_message']);
        }

        return self::SUCCESS;
    }
}
