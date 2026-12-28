<?php

namespace App\Services\Payments\Contracts;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\DTOs\PaymentStatusResult;
use Illuminate\Http\Request;

interface ModularGatewayDriverInterface
{
    public function code(): string;

    /**
     * @param  array<string, mixed>  $context
     * @return array{payment_url: string, provider_transaction_id: ?string, raw?: array<string, mixed>}
     */
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array;

    public function verifyWebhook(Request $request): bool;

    /**
     * @return array{
     *     paid: bool,
     *     order_number: ?string,
     *     payment_id: ?int,
     *     external_tx_id: ?string,
     *     amount_usd: ?string,
     *     fee_usd: ?string,
     *     raw: array<string, mixed>
     * }
     */
    public function parseWebhook(Request $request): array;

    public function checkStatus(Payment $payment): ?PaymentStatusResult;

    public function webhookAckBody(): string;
}
