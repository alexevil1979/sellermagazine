<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\TicketStatus;
use App\Mail\StoreEventMail;
use App\Models\Customer;
use App\Models\NotificationLog;
use App\Models\Order;
use App\Models\Refund;
use App\Models\SupportTicket;
use App\Services\Notifications\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_six_events_dispatch_email_and_telegram_and_support_resend(): void
    {
        Mail::fake();
        config([
            'telegram.enabled' => true,
            'telegram.bot_token' => 'test_bot_token',
            'telegram.admin_chat_id' => '999888777',
        ]);

        Http::fake([
            'https://api.telegram.org/bottest_bot_token/sendMessage' => Http::response(['ok' => true], 200),
        ]);

        $service = app(NotificationService::class);

        $customer = Customer::create([
            'name' => 'Notify User',
            'email' => 'notify@example.test',
            'status' => CustomerStatus::Active,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-NOTIF-1',
            'customer_id' => $customer->id,
            'customer_email' => $customer->email,
            'status' => OrderStatus::New,
            'subtotal_usd' => '15.00',
            'total_usd' => '15.00',
            'public_access_token_hash' => hash('sha256', 'tok'),
        ]);

        $refund = Refund::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'amount_usd' => '15.00',
            'reason' => 'Test refund',
            'status' => RefundStatus::Requested,
        ]);

        $ticket = SupportTicket::create([
            'ticket_number' => 'TKT-NOTIF-1',
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'email' => $customer->email,
            'subject' => 'Help needed',
            'message' => 'Test message',
            'status' => TicketStatus::Open,
        ]);

        $service->notifyCustomerRegistered($customer);
        $service->notifyOrderCreated($order, 'tok');
        $service->notifyOrderPaid($order);
        $service->notifyOrderDelivered($order);
        $service->notifyRefundUpdated($refund);
        $service->notifySupportTicketCreated($ticket);

        Mail::assertSent(StoreEventMail::class, 6);
        Mail::assertSent(StoreEventMail::class, function (StoreEventMail $mail): bool {
            return $mail->hasFrom((string) config('mail.from.address'))
                && $mail->hasReplyTo((string) config('mail.reply_to.address'));
        });
        Http::assertSentCount(6);

        $this->assertSame(6, NotificationLog::where('channel', 'email')->where('status', 'sent')->count());
        $this->assertSame(6, NotificationLog::where('channel', 'telegram')->where('status', 'sent')->count());

        $firstEmailLog = NotificationLog::where('channel', 'email')->firstOrFail();
        $service->resend($firstEmailLog);
        $this->assertSame(2, $firstEmailLog->fresh()->attempts);
    }
}
