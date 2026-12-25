<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Jobs\AnalyzeSupportTicketJob;
use App\Mail\StoreEventMail;
use App\Models\AuditLog;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Services\Support\SupportAiTriageService;
use App\Services\Support\SupportAntiSpamService;
use App\Services\Telegram\Bot\TelegramUpdateRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SupportAntiSpamAndAiTriageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config()->set('telegram.enabled', true);
        config()->set('telegram.bot_token', 'test-bot-token');
        config()->set('telegram.admin_chat_id', '640075202');
        config()->set('telegram.admin_ids', ['640075202']);
        config()->set('support_ai.enabled', true);
        config()->set('support_ai.project_label', 'VaultKey Digital');
        config()->set('support_ai.gemini.api_key', 'test-gemini-key');
        config()->set('support_ai.gemini.model', 'gemini-2.5-flash');
    }

    public function test_contacts_antispam_blocks_honeypot_fast_missing_url_and_promo_spam(): void
    {
        Mail::fake();
        Queue::fake();

        $antiSpam = app(SupportAntiSpamService::class);
        $validToken = $antiSpam->issueFormToken(now()->subSeconds(10));
        $tooFastToken = $antiSpam->issueFormToken(now());

        $payloads = [
            // Honeypot filled
            ['_vk_ts' => $validToken, 'website' => 'http://spam.test', 'email' => 'bot1@example.test', 'subject' => 'Question about PSN', 'message' => 'Hello I have a normal question about order.'],
            // Submitted too fast
            ['_vk_ts' => $tooFastToken, 'email' => 'bot2@example.test', 'subject' => 'Question about PSN', 'message' => 'Hello I have a normal question about order.'],
            // Missing token
            ['email' => 'bot3@example.test', 'subject' => 'Question about PSN', 'message' => 'Hello I have a normal question about order.'],
            // URL in subject
            ['_vk_ts' => $validToken, 'email' => 'bot4@example.test', 'subject' => 'Hello https://vaultkeydigital.com/spam', 'message' => 'Check my website offer please.'],
            // Promo cold outreach phrase
            ['_vk_ts' => $validToken, 'email' => 'bot5@example.test', 'subject' => 'Manual Instagram growth for vaultkeydigital.com', 'message' => 'We can boost your followers today quickly.'],
        ];

        foreach ($payloads as $payload) {
            $this->post('/en/contacts', $payload)
                ->assertRedirect()
                ->assertSessionHas('status');
        }

        $this->assertSame(0, SupportTicket::count());
        Mail::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_valid_contacts_submission_dispatches_ai_triage_job(): void
    {
        Mail::fake();
        Queue::fake();

        $token = app(SupportAntiSpamService::class)->issueFormToken(now()->subSeconds(10));

        $this->post('/en/contacts', [
            '_vk_ts' => $token,
            'email' => 'buyer@example.test',
            'subject' => 'Need help redeeming PSN US card',
            'message' => 'My PlayStation account is US, please help check the code region.',
        ])->assertRedirect();

        $ticket = SupportTicket::firstOrFail();
        $this->assertSame('web', $ticket->source);
        Queue::assertPushed(AnalyzeSupportTicketJob::class, fn (AnalyzeSupportTicketJob $job) => $job->ticketId === $ticket->id);
        Mail::assertSent(StoreEventMail::class, 1);
    }

    public function test_ai_triage_job_analyzes_with_gemini_and_sends_interactive_telegram_card(): void
    {
        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-20261225-AI0001',
            'email' => 'buyer@example.test',
            'subject' => 'PSN region question',
            'message' => 'Will a Turkey PSN card work on my US account?',
            'status' => TicketStatus::Open,
            'priority' => 'normal',
            'locale' => 'en',
            'source' => 'web',
        ]);
        SupportTicketMessage::create([
            'support_ticket_id' => $ticket->id,
            'sender_type' => 'customer',
            'body' => 'Will a Turkey PSN card work on my US account?',
            'created_at' => now(),
        ]);

        $geminiJson = json_encode([
            'is_spam' => false,
            'spam_score' => 5,
            'category' => 'region',
            'priority' => 'high',
            'detected_language' => 'en',
            'summary_ru' => 'Клиент спрашивает, подойдёт ли карта PSN Турции к аккаунту США.',
            'translation_ru' => 'Подойдёт ли карта PSN Турции для моего аккаунта США?',
            'suggested_replies' => [
                ['label' => 'Нет, регионы разные', 'reply_ru' => 'Объяснить, что нужна карта США.', 'reply_customer_lang' => 'Hello! No, PSN Turkey codes only work on Turkey accounts. Please choose a US card. VaultKey Digital Support'],
                ['label' => 'Запросить детали', 'reply_ru' => 'Уточнить регион аккаунта.', 'reply_customer_lang' => 'Hello! Could you confirm your PSN store country in account settings? VaultKey Digital Support'],
                ['label' => 'Ссылка на PSN US', 'reply_ru' => 'Дать инструкцию по выбору региона.', 'reply_customer_lang' => 'Hello! Please select the US region filter in our catalog before purchasing. VaultKey Digital Support'],
            ],
        ], JSON_UNESCAPED_UNICODE);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => $geminiJson]]]]],
            ], 200),
            'https://api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 777],
            ], 200),
        ]);

        (new AnalyzeSupportTicketJob($ticket->id))->handle(app(SupportAiTriageService::class));

        $ticket->refresh();
        $this->assertSame('region', $ticket->ai_analysis['category']);
        $this->assertSame('high', $ticket->priority);
        $this->assertSame(777, (int) $ticket->admin_tg_message_id);

        Http::assertSent(function ($request): bool {
            if (! str_contains($request->url(), 'api.telegram.org/bottest-bot-token/sendMessage')) {
                return false;
            }
            $text = (string) ($request['text'] ?? '');
            $buttons = json_encode($request['reply_markup'] ?? []);

            return str_contains($text, '[VaultKey Digital]')
                && str_contains($text, 'Перевод:')
                && str_contains($buttons, "ait:send:")
                && str_contains($buttons, "ait:spam:")
                && str_contains($buttons, "ait:close:");
        });
    }

    public function test_admin_callbacks_send_reply_close_delete_spam_and_block_non_admins(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 888]], 200),
        ]);

        $admin = User::factory()->create([
            'email' => 'admin@vaultkeydigital.com',
            'role' => 'super_admin',
            'telegram_user_id' => '640075202',
            'is_active' => true,
        ]);
        $this->assertNotNull($admin);

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-20261225-CB0001',
            'email' => 'client@example.test',
            'subject' => 'Help',
            'message' => 'Where is my code?',
            'status' => TicketStatus::Open,
            'locale' => 'en',
            'source' => 'web',
            'admin_tg_message_id' => 555,
            'ai_analysis' => [
                'is_spam' => false,
                'spam_score' => 0,
                'category' => 'delivery',
                'priority' => 'normal',
                'detected_language' => 'en',
                'summary_ru' => 'Где код?',
                'translation_ru' => 'Где мой код?',
                'suggested_replies' => [
                    ['label' => 'Проверить заказ', 'reply_ru' => 'Попросить номер заказа.', 'reply_customer_lang' => 'Hello! Please share your ORD number so we can check delivery right away. VaultKey Digital Support'],
                ],
            ],
        ]);

        $router = app(TelegramUpdateRouter::class);

        // Non-admin must be denied
        $router->handle([
            'callback_query' => [
                'id' => 'cb-denied',
                'from' => ['id' => 999999, 'first_name' => 'Stranger'],
                'data' => "ait:send:{$ticket->id}:1",
                'message' => ['message_id' => 555],
            ],
        ]);
        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
        Mail::assertNothingSent();

        // Admin sends option #1
        $router->handle([
            'callback_query' => [
                'id' => 'cb-send',
                'from' => ['id' => 640075202, 'first_name' => 'Admin'],
                'data' => "ait:send:{$ticket->id}:1",
                'message' => ['message_id' => 555],
            ],
        ]);
        $this->assertSame(TicketStatus::WaitingCustomer, $ticket->fresh()->status);
        $this->assertSame(1, SupportTicketMessage::where('support_ticket_id', $ticket->id)->where('sender_type', 'staff')->count());
        Mail::assertSent(StoreEventMail::class, 1);

        // Admin closes ticket
        $router->handle([
            'callback_query' => [
                'id' => 'cb-close',
                'from' => ['id' => 640075202, 'first_name' => 'Admin'],
                'data' => "ait:close:{$ticket->id}",
                'message' => ['message_id' => 555],
            ],
        ]);
        $this->assertSame(TicketStatus::Closed, $ticket->fresh()->status);

        // Admin deletes spam ticket
        $router->handle([
            'callback_query' => [
                'id' => 'cb-spam',
                'from' => ['id' => 640075202, 'first_name' => 'Admin'],
                'data' => "ait:spam:{$ticket->id}",
                'message' => ['message_id' => 555],
            ],
        ]);
        $this->assertNull(SupportTicket::find($ticket->id));
        $this->assertTrue(AuditLog::where('action', 'support_ticket.marked_spam')->exists());
    }

    public function test_fallback_card_is_sent_when_gemini_fails(): void
    {
        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-20261225-FAIL01',
            'email' => 'buyer@example.test',
            'subject' => 'Code issue',
            'message' => 'Need support with order.',
            'status' => TicketStatus::Open,
            'locale' => 'en',
            'source' => 'email',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/*' => Http::response(['error' => ['message' => 'Overloaded']], 500),
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 999]], 200),
        ]);

        (new AnalyzeSupportTicketJob($ticket->id))->handle(app(SupportAiTriageService::class));

        $ticket->refresh();
        $this->assertNull($ticket->ai_analysis);
        $this->assertSame(999, (int) $ticket->admin_tg_message_id);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'api.telegram.org/bottest-bot-token/sendMessage')
            && str_contains((string) ($req['text'] ?? ''), 'ИИ-анализ недоступен'));
    }
}
