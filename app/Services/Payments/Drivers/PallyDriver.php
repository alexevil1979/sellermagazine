<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PallyDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $apiKey = trim((string) $this->cfg('api_key', ''));
        if ($apiKey === '') {
            throw new PaymentGatewayException('Pally.info Bearer API key is not configured.');
        }

        $base = rtrim((string) $this->cfg('api_base_url', 'https://pally.info'), '/');
        $path = '/' . ltrim((string) $this->cfg('api_create_path', '/api/v1/bill/create'), '/');
        $currency = strtoupper(trim((string) $this->cfg('currency', 'RUB')));
        $amount = $currency === 'USD' ? $this->chargeUsd($order) : $this->chargeRub($order);

        $payload = [
            'amount' => round($amount, 2),
            'currency' => $currency,
            'description' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
            'order_id' => $order->order_number,
            'success_url' => $this->returnUrl($order, 'success'),
            'fail_url' => $this->returnUrl($order, 'fail'),
            'webhook_url' => $this->webhookUrl('pally'),
            'custom' => json_encode(['order_number' => $order->order_number, 'payment_id' => $payment->id], JSON_UNESCAPED_UNICODE),
        ];

        $response = Http::timeout($this->timeoutSeconds())
            ->withToken($apiKey)
            ->acceptJson()
            ->post("{$base}{$path}", $payload);

        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString(is_array($data) ? $data : [], [
            'payment_url', 'checkout_url', 'bill_url', 'pay_url', 'url', 'data.payment_url', 'data.checkout_url', 'result.payment_url',
        ]);
        $extId = $this->extractFirstString(is_array($data) ? $data : [], ['id', 'payment_id', 'bill_id', 'transaction_id', 'data.id', 'result.id']);

        if (! $response->successful() || ! $payUrl) {
            throw new PaymentGatewayException('Pally.info error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $extId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = trim((string) $this->cfg('webhook_secret', ''));
        if ($secret === '') {
            return $this->isTestMode();
        }

        $headerName = trim((string) $this->cfg('webhook_signature_header', 'x-pally-signature'));
        $incoming = trim((string) $request->header($headerName, ''));
        if ($incoming === '') {
            return false;
        }
        if (str_contains($incoming, '=')) {
            [, $incoming] = explode('=', $incoming, 2);
            $incoming = trim($incoming);
        }

        $algo = strtolower(trim((string) $this->cfg('webhook_hmac_algo', 'sha256')));

        return hash_equals(strtolower(hash_hmac($algo, (string) $request->getContent(), $secret)), strtolower($incoming));
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = strtolower((string) ($this->extractFirstString($data, ['status', 'payment_status', 'state', 'data.status', 'result.status']) ?? ''));
        $paid = in_array($status, ['paid', 'success', 'succeeded', 'completed', 'finished'], true);

        $orderRef = $this->extractFirstString($data, ['order_id', 'merchant_order_id', 'data.order_id', 'result.order_id']);
        $paymentId = null;
        if (! $orderRef && ($custom = $this->extractFirstString($data, ['custom', 'data.custom', 'result.custom']))) {
            $decoded = json_decode($custom, true);
            if (is_array($decoded)) {
                $orderRef = $decoded['order_number'] ?? $decoded['order_id'] ?? null;
                $paymentId = isset($decoded['payment_id']) && is_numeric($decoded['payment_id']) ? (int) $decoded['payment_id'] : null;
            }
        }
        $orderNumber = $this->resolveOrderNumberFromPaymentId($orderRef) ?? $orderRef;

        return [
            'paid' => $paid,
            'order_number' => $orderNumber,
            'payment_id' => $paymentId,
            'external_tx_id' => $this->extractFirstString($data, ['payment_id', 'transaction_id', 'id', 'bill_id', 'data.id', 'result.id']),
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }
}
