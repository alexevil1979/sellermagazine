<?php

namespace App\Services\Telegram\Bot\Handlers;

use App\Models\TelegramUser;
use App\Services\Telegram\Bot\BotResponder;
use App\Services\Telegram\TelegramAdminGuard;
use App\Services\Telegram\TelegramAnalyticsService;
use App\Services\Telegram\TelegramCartService;
use App\Services\Telegram\TelegramUserService;

class MenuHandler
{
    public function __construct(
        private readonly BotResponder $responder,
        private readonly TelegramUserService $users,
        private readonly TelegramCartService $cart,
        private readonly TelegramAnalyticsService $analytics,
        private readonly TelegramAdminGuard $adminGuard,
    ) {
    }

    public function showMainMenu(TelegramUser $user, bool $forceNew = false, bool $trackStart = false): void
    {
        $user->clearState();
        $user->nav_stack = ['menu:home'];
        $user->save();

        $locale = $user->preferred_locale ?: 'en';

        if ($trackStart) {
            $this->analytics->track('bot_start', $user->telegram_id, 'bot', $locale);
        }

        $cartCount = $this->cart->countItems($user);
        $cartLabel = trans('telegram.menu.cart', [], $locale) . ($cartCount > 0 ? " ({$cartCount})" : '');

        $text = '<b>' . e(trans('telegram.welcome_title', [], $locale)) . "</b>\n\n"
            . trans('telegram.welcome_body', [], $locale);

        $rows = [
            [['text' => '⚡ ' . trans('telegram.menu.open_miniapp', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl()]]],
            [
                ['text' => '🛍 ' . trans('telegram.menu.catalog', [], $locale), 'callback_data' => 'cat:sections'],
                ['text' => '🔎 ' . trans('telegram.menu.search', [], $locale), 'callback_data' => 'cat:search'],
            ],
            [
                ['text' => '🔥 ' . trans('telegram.menu.popular', [], $locale), 'callback_data' => 'cat:pop:1'],
                ['text' => '🛒 ' . $cartLabel, 'callback_data' => 'cart:view'],
            ],
            [
                ['text' => '📦 ' . trans('telegram.menu.orders', [], $locale), 'callback_data' => 'acc:orders:all:1'],
                ['text' => '🔍 ' . trans('telegram.menu.check_order', [], $locale), 'callback_data' => 'ord:lookup'],
            ],
            [
                ['text' => '📚 ' . trans('telegram.menu.help', [], $locale), 'callback_data' => 'help:menu'],
                ['text' => '💬 ' . trans('telegram.menu.support', [], $locale), 'callback_data' => 'sup:menu'],
            ],
            [
                ['text' => '👤 ' . trans('telegram.account.title', [], $locale), 'callback_data' => 'acc:profile'],
                ['text' => '🌐 ' . trans('telegram.menu.language', [], $locale), 'callback_data' => 'lang:menu'],
            ],
        ];

        if ($this->adminGuard->isAdmin($user->telegram_id)) {
            $rows[] = [['text' => '🛡 ' . trans('telegram.menu.admin', [], $locale), 'callback_data' => 'adm:home']];
        }

        $this->responder->render($user, $text, ['inline_keyboard' => $rows], $forceNew);
    }

    public function showLanguageMenu(TelegramUser $user): void
    {
        $user->pushNav('lang:menu');
        $locale = $user->preferred_locale ?: 'en';
        $locales = (array) config('store.locales', []);

        $buttons = [];
        $pair = [];
        foreach ($locales as $code => $meta) {
            $prefix = $code === $locale ? '● ' : '';
            $pair[] = [
                'text' => $prefix . ($meta['native'] ?? strtoupper($code)),
                'callback_data' => "lang:set:{$code}",
            ];
            if (count($pair) === 2) {
                $buttons[] = $pair;
                $pair = [];
            }
        }
        if ($pair !== []) {
            $buttons[] = $pair;
        }
        $buttons[] = $this->responder->navRow($locale, 'menu:home');

        $text = '<b>' . e(trans('telegram.language.title', [], $locale)) . "</b>\n\n"
            . e(trans('telegram.language.subtitle', [], $locale));

        $this->responder->render($user, $text, ['inline_keyboard' => $buttons]);
    }

    public function setLanguage(TelegramUser $user, string $newLocale, ?string $callbackId = null): void
    {
        $updated = $this->users->setLocale($user, $newLocale);
        $locale = $updated->preferred_locale;
        $meta = config("store.locales.{$locale}", []);
        $native = (string) ($meta['native'] ?? strtoupper($locale));

        $this->responder->answerCallback($callbackId, trans('telegram.language.updated', ['name' => $native], $locale));
        $this->showMainMenu($updated, forceNew: false, trackStart: false);
    }
}
