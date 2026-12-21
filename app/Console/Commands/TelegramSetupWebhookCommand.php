<?php

namespace App\Console\Commands;

use App\Services\Notifications\TelegramBotService;
use Illuminate\Console\Command;

class TelegramSetupWebhookCommand extends Command
{
    protected $signature = 'telegram:setup-webhook {--url= : Override webhook HTTPS URL} {--delete : Remove existing webhook}';
    protected $description = 'Configure Telegram Bot webhook with secret token, bot commands, and Mini App menu button';

    public function handle(TelegramBotService $bot): int
    {
        if ($bot->botToken() === '') {
            $this->error('TELEGRAM_BOT_TOKEN is not configured in .env.');

            return self::FAILURE;
        }

        if ($this->option('delete')) {
            $res = $bot->deleteWebhook(false);
            if (! $res['ok']) {
                $this->error('Failed to delete webhook: ' . $res['error']);

                return self::FAILURE;
            }
            $this->info('Telegram webhook deleted.');

            return self::SUCCESS;
        }

        $secret = $bot->webhookSecret();
        if (strlen($secret) < 16) {
            $this->error('TELEGRAM_WEBHOOK_SECRET must be set to a random string (min 16 characters) in .env.');

            return self::FAILURE;
        }

        $webhookUrl = trim((string) ($this->option('url') ?: rtrim((string) config('app.url'), '/') . '/api/v1/webhooks/telegram'));
        if (! str_starts_with($webhookUrl, 'https://')) {
            $this->error("Webhook URL must use HTTPS. Got: {$webhookUrl}");

            return self::FAILURE;
        }

        $set = $bot->setWebhook($webhookUrl, $secret);
        if (! $set['ok']) {
            $this->error('Failed to set webhook: ' . $set['error']);

            return self::FAILURE;
        }
        $this->info("Webhook registered: {$webhookUrl}");

        $enCommands = [
            ['command' => 'start', 'description' => 'Open VaultKey Digital store'],
            ['command' => 'catalog', 'description' => 'Browse categories'],
            ['command' => 'search', 'description' => 'Search products'],
            ['command' => 'cart', 'description' => 'View cart'],
            ['command' => 'orders', 'description' => 'My orders'],
            ['command' => 'check', 'description' => 'Check order status'],
            ['command' => 'help', 'description' => 'Guides & FAQ'],
            ['command' => 'support', 'description' => 'Customer support'],
            ['command' => 'lang', 'description' => 'Change language'],
        ];
        $ruCommands = [
            ['command' => 'start', 'description' => 'Открыть магазин VaultKey Digital'],
            ['command' => 'catalog', 'description' => 'Каталог товаров'],
            ['command' => 'search', 'description' => 'Поиск товаров'],
            ['command' => 'cart', 'description' => 'Корзина'],
            ['command' => 'orders', 'description' => 'Мои заказы'],
            ['command' => 'check', 'description' => 'Проверить заказ'],
            ['command' => 'help', 'description' => 'Инструкции и помощь'],
            ['command' => 'support', 'description' => 'Поддержка'],
            ['command' => 'lang', 'description' => 'Язык интерфейса'],
        ];

        $bot->setMyCommands($enCommands);
        $bot->setMyCommands($ruCommands, 'ru');
        $this->info('Bot commands registered (default + ru).');

        $miniAppUrl = $bot->miniAppUrl();
        if (str_starts_with($miniAppUrl, 'https://')) {
            $btn = $bot->setChatMenuButton($miniAppUrl, 'VaultKey Store');
            if ($btn['ok']) {
                $this->info("Mini App menu button configured: {$miniAppUrl}");
            } else {
                $this->warn('Mini App menu button setup warning: ' . $btn['error']);
            }
        }

        return self::SUCCESS;
    }
}
