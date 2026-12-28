<?php

namespace App\Services\Telegram\Bot;

use App\Models\TelegramUser;
use App\Services\Telegram\Bot\Handlers\AccountOrderHandler;
use App\Services\Telegram\Bot\Handlers\AdminHandler;
use App\Services\Telegram\Bot\Handlers\CartCheckoutHandler;
use App\Services\Telegram\Bot\Handlers\CatalogHandler;
use App\Services\Telegram\Bot\Handlers\HelpSupportHandler;
use App\Services\Telegram\Bot\Handlers\MenuHandler;
use App\Services\Telegram\TelegramUserService;
use Illuminate\Support\Facades\App;

class TelegramUpdateRouter
{
    public function __construct(
        private readonly TelegramUserService $users,
        private readonly BotResponder $responder,
        private readonly MenuHandler $menu,
        private readonly CatalogHandler $catalog,
        private readonly CartCheckoutHandler $cartCheckout,
        private readonly AccountOrderHandler $accountOrders,
        private readonly HelpSupportHandler $helpSupport,
        private readonly AdminHandler $admin,
    ) {
    }

    /**
     * @param  array<string, mixed>  $update
     */
    public function handle(array $update): void
    {
        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $this->handleCallback($update['callback_query']);

            return;
        }

        if (isset($update['message']) && is_array($update['message'])) {
            $this->handleMessage($update['message']);
        }
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function handleMessage(array $message): void
    {
        $from = $message['from'] ?? null;
        if (! is_array($from) || empty($from['id'])) {
            return;
        }

        $user = $this->users->upsertFromPayload($from);
        App::setLocale($user->preferred_locale ?: 'en');

        // Handle photo attachment in support ticket flow
        if (! empty($message['photo']) && is_array($message['photo']) && $user->state === 'support_photo') {
            $this->helpSupport->handlePhotoAndSubmit($user, $message['photo'], $message['caption'] ?? null);

            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '') {
            return;
        }

        // Slash commands always take priority over active FSM state
        if (str_starts_with($text, '/')) {
            $parts = preg_split('/\s+/', $text, 2);
            $cmd = strtolower(explode('@', $parts[0])[0]);
            $arg = trim((string) ($parts[1] ?? ''));

            switch ($cmd) {
                case '/start':
                    if (str_starts_with($arg, 'p_') && ctype_digit(substr($arg, 2))) {
                        $this->catalog->showProduct($user, (int) substr($arg, 2));

                        return;
                    }
                    if (str_starts_with($arg, 'ord_')) {
                        $this->accountOrders->showOrderDetail($user, substr($arg, 4));

                        return;
                    }
                    if ($arg === 'help') {
                        $this->helpSupport->showHelpMenu($user);

                        return;
                    }
                    $this->menu->showMainMenu($user, forceNew: true, trackStart: true);

                    return;
                case '/menu':
                case '/cancel':
                    $this->menu->showMainMenu($user, forceNew: true);

                    return;
                case '/catalog':
                    $this->catalog->showSections($user);

                    return;
                case '/search':
                    if ($arg !== '') {
                        $this->catalog->showProductList($user, ['q' => $arg], 1, 'srch');
                    } else {
                        $this->catalog->promptSearch($user);
                    }

                    return;
                case '/cart':
                    $this->cartCheckout->showCart($user);

                    return;
                case '/orders':
                    $this->accountOrders->showOrders($user);

                    return;
                case '/check':
                    $this->accountOrders->promptLookup($user);

                    return;
                case '/help':
                    $this->helpSupport->showHelpMenu($user);

                    return;
                case '/support':
                    $this->helpSupport->showSupportMenu($user);

                    return;
                case '/lang':
                    $this->menu->showLanguageMenu($user);

                    return;
                case '/admin':
                    $this->admin->showDashboard($user);

                    return;
            }
        }

        // State-based message routing
        $state = (string) ($user->state ?? '');
        match (true) {
            $state === 'catalog_search' => $this->catalog->showProductList($user, ['q' => $text], 1, 'srch'),
            str_starts_with($state, 'checkout_') => $this->cartCheckout->handleTextInput($user, $text),
            str_starts_with($state, 'order_lookup_') => $this->accountOrders->handleLookupInput($user, $text),
            $state === 'help_search' => $this->helpSupport->performHelpSearch($user, $text),
            str_starts_with($state, 'support_') => $this->helpSupport->handleTextInput($user, $text),
            $state === 'admin_search_order' => $this->admin->handleOrderSearch($user, $text),
            $state === 'admin_ticket_reply' => $this->admin->handleTicketReply($user, $text),
            default => $this->menu->showMainMenu($user, forceNew: true),
        };
    }

    /**
     * @param  array<string, mixed>  $callback
     */
    private function handleCallback(array $callback): void
    {
        $from = $callback['from'] ?? null;
        if (! is_array($from) || empty($from['id'])) {
            return;
        }

        $callbackId = isset($callback['id']) ? (string) $callback['id'] : null;
        $data = trim((string) ($callback['data'] ?? ''));

        $user = $this->users->upsertFromPayload($from);
        $callbackMessageId = null;
        if (isset($callback['message']['message_id'])) {
            $callbackMessageId = (int) $callback['message']['message_id'];
            $user->last_bot_message_id = $callbackMessageId;
            $user->save();
        }
        App::setLocale($user->preferred_locale ?: 'en');

        if ($data === '' || $data === 'noop') {
            $this->responder->answerCallback($callbackId);

            return;
        }

        $parts = explode(':', $data);
        $prefix = $parts[0] ?? '';

        if ($data === 'menu:home') {
            $this->responder->answerCallback($callbackId);
            $this->menu->showMainMenu($user);

            return;
        }

        if ($data === 'nav:back') {
            $this->responder->answerCallback($callbackId);
            $previous = $user->popNav();
            if ($previous && $previous !== 'nav:back' && $previous !== 'menu:home') {
                $this->dispatchRoute($user, $previous, null, $callbackMessageId);
            } else {
                $this->menu->showMainMenu($user);
            }

            return;
        }

        $this->dispatchRoute($user, $data, $callbackId, $callbackMessageId);
    }

    private function dispatchRoute(TelegramUser $user, string $data, ?string $callbackId, ?int $callbackMessageId = null): void
    {
        $parts = explode(':', $data);
        $p0 = $parts[0] ?? '';
        $p1 = $parts[1] ?? '';
        $p2 = $parts[2] ?? '';
        $p3 = $parts[3] ?? '';

        switch ($p0) {
            case 'lang':
                if ($p1 === 'set' && $p2 !== '') {
                    $this->menu->setLanguage($user, $p2, $callbackId);
                } else {
                    $this->responder->answerCallback($callbackId);
                    $this->menu->showLanguageMenu($user);
                }

                return;

            case 'cat':
                $this->responder->answerCallback($callbackId);
                if ($p1 === 'sections') {
                    $this->catalog->showSections($user);
                } elseif ($p1 === 'cats') {
                    $this->catalog->showCategories($user, $p2 ?: 'all', max(1, (int) $p3));
                } elseif ($p1 === 'lst') {
                    $this->catalog->showProductList($user, ['category' => (int) $p2], max(1, (int) $p3), 'lst');
                } elseif ($p1 === 'pop') {
                    $this->catalog->showProductList($user, ['sort' => 'popular'], max(1, (int) $p2), 'pop');
                } elseif ($p1 === 'search') {
                    $this->catalog->promptSearch($user);
                } elseif ($p1 === 'esim') {
                    $this->catalog->showEsimFilters($user);
                } elseif ($p1 === 'esf') {
                    $this->catalog->showProductList($user, ['section' => 'esim', 'esim_plan' => $p2], max(1, (int) $p3), 'esim');
                } elseif ($p1 === 'esd') {
                    $this->catalog->showProductList($user, ['section' => 'esim', 'esim_data' => $p2], max(1, (int) $p3), 'esim');
                } elseif ($p1 === 'esy') {
                    $this->catalog->showProductList($user, ['section' => 'esim', 'esim_days' => (int) $p2], max(1, (int) $p3), 'esim');
                } elseif ($p1 === 'pg') {
                    $saved = (array) ($user->state_payload['catalog_filters'] ?? []);
                    $ctx = (string) ($user->state_payload['context_key'] ?? 'lst');
                    $this->catalog->showProductList($user, $saved, max(1, (int) $p2), $ctx);
                } elseif ($p1 === 'flt') {
                    $saved = (array) ($user->state_payload['catalog_filters'] ?? []);
                    $ctx = (string) ($user->state_payload['context_key'] ?? 'lst');
                    if ($p2 === 'stock') {
                        $saved['in_stock'] = empty($saved['in_stock']);
                    } elseif ($p2 === 'instant') {
                        $saved['instant_only'] = empty($saved['instant_only']);
                    } elseif ($p2 === 'sort') {
                        $order = ['popular', 'price_asc', 'price_desc', 'relevance'];
                        $idx = array_search($saved['sort'] ?? 'popular', $order, true);
                        $saved['sort'] = $order[(($idx === false ? 0 : $idx) + 1) % count($order)];
                    }
                    $this->catalog->showProductList($user, $saved, 1, $ctx);
                }

                return;

            case 'prd':
                $this->responder->answerCallback($callbackId);
                $pid = (int) $p2;
                match ($p1) {
                    'd' => $this->catalog->showProduct($user, $pid, showDetails: true),
                    'h' => $this->catalog->showProductInstructions($user, $pid),
                    'sim' => $this->catalog->showSimilar($user, $pid),
                    default => $this->catalog->showProduct($user, $pid, showDetails: false),
                };

                return;

            case 'cart':
                match ($p1) {
                    'add' => $this->cartCheckout->addToCart($user, (int) $p2, $callbackId),
                    'inc' => $this->cartCheckout->adjustQty($user, (int) $p2, 1, $callbackId),
                    'dec' => $this->cartCheckout->adjustQty($user, (int) $p2, -1, $callbackId),
                    'rm' => $this->cartCheckout->removeItem($user, (int) $p2, $callbackId),
                    'clear' => $this->cartCheckout->clearCart($user, $callbackId),
                    default => (function () use ($user, $callbackId) {
                        $this->responder->answerCallback($callbackId);
                        $this->cartCheckout->showCart($user);
                    })(),
                };

                return;

            case 'chk':
                if ($p1 === 'submit') {
                    $this->cartCheckout->finalizeOrder($user, $callbackId);

                    return;
                }
                $this->responder->answerCallback($callbackId);
                match ($p1) {
                    'buy' => $this->cartCheckout->startCheckout($user, (int) $p2),
                    'start' => $this->cartCheckout->startCheckout($user, null),
                    'regok' => $this->cartCheckout->confirmRegionAndContinue($user),
                    'use_tg' => $this->cartCheckout->handleSkipOrUseCurrent($user, 'use_tg'),
                    'skip_notes' => $this->cartCheckout->handleSkipOrUseCurrent($user, 'skip_notes'),
                    default => $this->cartCheckout->showCart($user),
                };

                return;

            case 'acc':
                $this->responder->answerCallback($callbackId);
                if ($p1 === 'orders') {
                    $this->accountOrders->showOrders($user, $p2 ?: 'all', max(1, (int) $p3));
                } else {
                    $this->accountOrders->showProfile($user);
                }

                return;

            case 'ord':
                if ($p1 === 'view' && $p2 !== '') {
                    $this->accountOrders->showOrderDetail($user, $p2, $callbackId);
                } else {
                    $this->responder->answerCallback($callbackId);
                    $this->accountOrders->promptLookup($user);
                }

                return;

            case 'pay':
                if ($p1 !== '' && $p2 !== '') {
                    $this->accountOrders->initiateGatewayPayment($user, $p1, $p2, $callbackId);
                } else {
                    $this->responder->answerCallback($callbackId);
                }

                return;

            case 'help':
                $this->responder->answerCallback($callbackId);
                if ($p1 === 't' && $p2 !== '') {
                    $this->helpSupport->showHelpArticle($user, $p2);
                } elseif ($p1 === 'search') {
                    $this->helpSupport->promptHelpSearch($user);
                } else {
                    $this->helpSupport->showHelpMenu($user);
                }

                return;

            case 'sup':
                $this->responder->answerCallback($callbackId);
                match ($p1) {
                    'faq' => $this->helpSupport->showQuickFaq($user, $p2),
                    'tickets' => $this->helpSupport->showMyTickets($user),
                    'new' => $this->helpSupport->startTicketTopicSelection($user),
                    'topic' => $this->helpSupport->startTicketWithTopic($user, $p2 ?: 'other'),
                    'skip_order' => $this->helpSupport->skipTicketOrder($user),
                    'submit' => $this->helpSupport->submitTicket($user),
                    default => $this->helpSupport->showSupportMenu($user),
                };

                return;

            case 'adm':
                match ($p1) {
                    'q' => $this->admin->showOrderQueue($user, $p2 ?: 'new', $callbackId),
                    'search' => (function () use ($user, $callbackId) {
                        $this->responder->answerCallback($callbackId);
                        $this->admin->promptOrderSearch($user);
                    })(),
                    'tickets' => (function () use ($user, $callbackId) {
                        $this->responder->answerCallback($callbackId);
                        $this->admin->showOpenTickets($user);
                    })(),
                    'tr' => (function () use ($user, $p2, $callbackId) {
                        $this->responder->answerCallback($callbackId);
                        $this->admin->promptTicketReply($user, (int) $p2);
                    })(),
                    default => $this->admin->showDashboard($user, $callbackId),
                };

                return;

            case 'ait':
                $this->admin->handleAiTriageCallback($user, $p1, (int) $p2, $p3, $callbackId, $callbackMessageId);

                return;

            default:
                $this->responder->answerCallback($callbackId);
                $this->menu->showMainMenu($user);
        }
    }
}
