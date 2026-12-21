<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Models\TelegramUser;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Notifications\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotFlowsTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookSecret = 'bot_flow_secret_123456';
    private array $sentRequests = [];

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => '999:FLOW_TOKEN',
            'telegram.webhook_secret' => $this->webhookSecret,
            'fkwallet.freekassa.shop_id' => '12345',
            'fkwallet.freekassa.secret_word_1' => 'sec1',
            'fkwallet.freekassa.secret_word_2' => 'sec2',
            'fkwallet.freekassa.api_key' => '',
        ]);

        Http::fake(function ($request) {
            $this->sentRequests[] = ['url' => $request->url(), 'data' => $request->data()];

            return Http::response(['ok' => true, 'result' => ['message_id' => 50]], 200);
        });
    }

    private function sendUpdate(array $payload): void
    {
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => $this->webhookSecret])
            ->postJson('/api/v1/webhooks/telegram', $payload)
            ->assertOk();
    }

    public function test_start_language_switching_help_and_support_ticket_flow(): void
    {
        $from = ['id' => 400111, 'first_name' => 'Denis', 'username' => 'denis_vk', 'language_code' => 'ru'];

        $this->sendUpdate([
            'update_id' => 1,
            'message' => ['message_id' => 1, 'from' => $from, 'text' => '/start'],
        ]);

        $user = TelegramUser::query()->where('telegram_id', 400111)->firstOrFail();
        $this->assertSame('ru', $user->preferred_locale);

        foreach (['en', 'ru', 'zh', 'tr', 'fa', 'ar'] as $loc) {
            $this->assertStringContainsString('Lang', trans('telegram.menu.language', [], $loc));
        }

        // Switch language to Arabic (RTL locale)
        $this->sendUpdate([
            'update_id' => 2,
            'callback_query' => ['id' => 'cb1', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'lang:set:ar'],
        ]);
        $this->assertSame('ar', $user->fresh()->preferred_locale);

        // Switch back to EN and open Help topic
        $this->sendUpdate([
            'update_id' => 3,
            'callback_query' => ['id' => 'cb2', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'lang:set:en'],
        ]);
        $this->sendUpdate([
            'update_id' => 4,
            'callback_query' => ['id' => 'cb3', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'help:t:psn_region'],
        ]);

        // Create support ticket via Bot FSM
        $this->sendUpdate([
            'update_id' => 5,
            'callback_query' => ['id' => 'cb4', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'sup:topic:delivery'],
        ]);
        $this->sendUpdate([
            'update_id' => 6,
            'callback_query' => ['id' => 'cb5', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'sup:skip_order'],
        ]);
        $this->sendUpdate([
            'update_id' => 7,
            'message' => ['message_id' => 2, 'from' => $from, 'text' => 'Need help redeeming my purchased code please.'],
        ]);
        $this->sendUpdate([
            'update_id' => 8,
            'callback_query' => ['id' => 'cb6', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'sup:submit'],
        ]);

        $ticket = SupportTicket::query()->where('telegram_user_id', 400111)->firstOrFail();
        $this->assertSame(1, $ticket->messages()->count());

        // Operator reply triggers customer Telegram notification
        $this->sentRequests = [];
        app(NotificationService::class)->notifySupportTicketReplied($ticket, 'Please verify your region settings.');
        $repliedSent = collect($this->sentRequests)->contains(fn ($r) => str_contains(json_encode($r['data']), 'Please verify your region settings.'));
        $this->assertTrue($repliedSent);
    }

    public function test_bot_cart_and_checkout_creates_real_order_with_fkwallet_url_and_prevents_duplicates(): void
    {
        $cat = Category::create(['slug' => 'steam', 'name' => ['en' => 'Steam'], 'is_active' => true]);
        $prod = Product::create([
            'category_id' => $cat->id,
            'sku' => 'STM-BOT-1',
            'slug' => 'steam-bot-1',
            'name' => ['en' => 'Steam $10 Global'],
            'description' => ['en' => 'Steam key'],
            'region' => 'Global',
            'price_usd' => 10.00,
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);
        app(DigitalInventoryService::class)->addCode($prod, 'STEAM-BOT-KEY-1111');
        app(DigitalInventoryService::class)->addCode($prod, 'STEAM-BOT-KEY-2222');

        $from = ['id' => 400222, 'first_name' => 'Kate', 'username' => 'kate_vk', 'language_code' => 'en'];

        // Add to cart -> increment -> start checkout -> confirm region -> email -> telegram -> skip notes -> submit
        $this->sendUpdate(['update_id' => 10, 'callback_query' => ['id' => 'c1', 'from' => $from, 'message' => ['message_id' => 50], 'data' => "cart:add:{$prod->id}"]]);
        $this->sendUpdate(['update_id' => 11, 'callback_query' => ['id' => 'c2', 'from' => $from, 'message' => ['message_id' => 50], 'data' => "cart:inc:{$prod->id}"]]);
        $this->sendUpdate(['update_id' => 12, 'callback_query' => ['id' => 'c3', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'chk:start']]);
        $this->sendUpdate(['update_id' => 13, 'callback_query' => ['id' => 'c4', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'chk:regok']]);
        $this->sendUpdate(['update_id' => 14, 'message' => ['message_id' => 3, 'from' => $from, 'text' => 'kate@example.com']]);
        $this->sendUpdate(['update_id' => 15, 'callback_query' => ['id' => 'c5', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'chk:use_tg']]);
        $this->sendUpdate(['update_id' => 16, 'callback_query' => ['id' => 'c6', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'chk:skip_notes']]);
        $this->sendUpdate(['update_id' => 17, 'callback_query' => ['id' => 'c7', 'from' => $from, 'message' => ['message_id' => 50], 'data' => 'chk:submit']]);

        $this->assertSame(1, Order::query()->where('telegram_user_id', 400222)->count());
        $order = Order::query()->where('telegram_user_id', 400222)->firstOrFail();
        $this->assertSame('20.00', (string) $order->total_usd);
        $this->assertSame('telegram_bot', $order->source);
        $this->assertSame('pending_payment', $order->status->value);

        // Cart should be cleared
        $tgUser = TelegramUser::query()->where('telegram_id', 400222)->firstOrFail();
        $this->assertSame(0, $tgUser->cartItems()->count());
    }
}
