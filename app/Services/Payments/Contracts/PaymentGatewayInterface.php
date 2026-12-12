<?php

namespace App\Services\Payments\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\DTOs\PaymentInitResult;
use App\Services\Payments\DTOs\PaymentStatusResult;
use App\Services\Payments\DTOs\WebhookResult;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    public function createPayment(Order $order, ?string $clientIp = null): PaymentInitResult;

    public function checkStatus(Payment $payment): PaymentStatusResult;

    public function handleWebhook(Request $request): WebhookResult;
}
