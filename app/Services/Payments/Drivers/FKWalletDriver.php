<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payments\DTOs\PaymentStatusResult;
use App\Services\Payments\FKWalletService;
use App\Services\Payments\PaymentCurrencyConverter;
use Illuminate\Http\Request;

class FKWalletDriver extends AbstractGatewayDriver
{
    public function __construct(
        PaymentGateway $gateway,
        PaymentCurrencyConverter $currencyConverter,
        private readonly FKWalletService $fkWalletService,
    ) {
        parent::__construct($gateway, $currencyConverter);
    }

    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $init = $this->fkWalletService->createPayment($order, $clientIp, $payment);

        return [
            'payment_url' => $init->paymentUrl,
            'provider_transaction_id' => $init->providerTransactionId,
            'raw' => ['mode' => $init->provider],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        return $this->fkWalletService->verifyFreeKassaWebhookSignature($request->all());
    }

    public function parseWebhook(Request $request): array
    {
        $payload = $request->all();
        $paidAmount = $payload['AMOUNT'] ?? null;

        return [
            'paid' => ! empty($payload['MERCHANT_ORDER_ID']),
            'order_number' => isset($payload['MERCHANT_ORDER_ID']) ? (string) $payload['MERCHANT_ORDER_ID'] : null,
            'payment_id' => null,
            'external_tx_id' => isset($payload['intid']) ? (string) $payload['intid'] : null,
            'amount_usd' => $paidAmount !== null ? number_format((float) $paidAmount, 2, '.', '') : null,
            'fee_usd' => isset($payload['commission']) ? number_format((float) $payload['commission'], 2, '.', '') : null,
            'raw' => $payload,
        ];
    }

    public function checkStatus(Payment $payment): ?PaymentStatusResult
    {
        return $this->fkWalletService->checkStatus($payment);
    }

    public function webhookAckBody(): string
    {
        return 'YES';
    }
}
