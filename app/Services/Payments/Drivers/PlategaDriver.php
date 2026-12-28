<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

class PlategaDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $merchantId = trim((string) $this->cfg('merchant_id', ''));
        $secret = trim((string) $this->cfg('secret', ''));
        if ($merchantId === '' || $secret === '') {
            throw new PaymentGatewayException('Platega credentials (merchant_id / secret) are not configured.');
        }

        $base = rtrim((string) $this->cfg('api_base_url', 'https://app.platega.io'), '/');
        $path = '/' . ltrim((string) $this->cfg('api_create_path', '/v2/transaction/process'), '/');
        $currency = strtoupper(trim((string) $this->cfg('currency', 'RUB')));
        $amount = $currency === 'USD' ? $this->chargeUsd($order) : $this->chargeRub($order);

        $payload = [
            'command' => trim((string) $this->cfg('command', 'process')) ?: 'process',
            'paymentDetails' => [
                'amount' => round($amount, 2),
                'currency' => $currency,
            ],
            'description' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
            'return' => $this->returnUrl($order, 'success'),
            'failedUrl' => $this->returnUrl($order, 'fail'),
            'payload' => json_encode([
                'order_number' => $order->order_number,
                'payment_id' => $payment->id,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];

        $paymentMethod = trim((string) $this->cfg('payment_method', ''));
        if ($paymentMethod !== '') {
            $payload['paymentMethod'] = ctype_digit($paymentMethod) ? (int) $paymentMethod : $paymentMethod;
        }

        $response = Http::timeout($this->timeoutSeconds())
            ->withHeaders(['X-MerchantId' => $merchantId, 'X-Secret' => $secret])
            ->acceptJson()
            ->post("{$base}{$path}", $payload);

        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString(is_array($data) ? $data : [], ['url', 'redirect', 'payment_url', 'checkout_url', 'data.url', 'data.redirect']);
        $externalId = $this->extractFirstString(is_array($data) ? $data : [], ['transactionId', 'transaction_id', 'id', 'data.transactionId']);

        if (! $response->successful() || ! $payUrl) {
            throw new PaymentGatewayException('Platega error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $externalId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $tokenKey = trim((string) $this->cfg('webhook_token_key', ''));
        $tokenValue = trim((string) $this->cfg('webhook_token_value', ''));

        if ($tokenKey !== '' && $tokenValue !== '') {
            $incoming = trim((string) data_get($request->all(), $tokenKey, ''));

            return $incoming !== '' && hash_equals($tokenValue, $incoming);
        }

        $merchantId = trim((string) $this->cfg('merchant_id', ''));
        $secret = trim((string) $this->cfg('secret', ''));
        $gotMerchant = trim((string) $request->header('X-MerchantId', ''));
        $gotSecret = trim((string) $request->header('X-Secret', ''));
        if ($merchantId !== '' && $secret !== '' && $gotMerchant !== '' && $gotSecret !== '') {
            return hash_equals($merchantId, $gotMerchant) && hash_equals($secret, $gotSecret);
        }

        return $this->isTestMode();
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = strtoupper(trim((string) ($this->extractFirstString($data, ['status', 'data.status', 'transaction.status']) ?? '')));
        $paid = in_array($status, ['CONFIRMED', 'PAID', 'SUCCESS', 'SUCCEEDED'], true);
        $externalId = $this->extractFirstString($data, ['transactionId', 'transaction_id', 'id', 'data.transactionId']);

        $orderNumber = $this->extractFirstString($data, ['order_number', 'payload.order_number']);
        $paymentId = $this->extractFirstString($data, ['payment_id', 'order_id', 'payload.payment_id']);
        if (! $orderNumber) {
            $rawPayload = Arr::get($data, 'payload');
            if (is_string($rawPayload) && $rawPayload !== '') {
                $decoded = json_decode($rawPayload, true);
                if (is_array($decoded)) {
                    $orderNumber = $decoded['order_number'] ?? null;
                    $paymentId = $paymentId ?: (isset($decoded['payment_id']) ? (string) $decoded['payment_id'] : null);
                }
            }
        }
        if (! $orderNumber && $paymentId) {
            $orderNumber = $this->resolveOrderNumberFromPaymentId($paymentId);
        }

        return [
            'paid' => $paid,
            'order_number' => $orderNumber,
            'payment_id' => is_numeric($paymentId) ? (int) $paymentId : null,
            'external_tx_id' => $externalId,
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }
}
