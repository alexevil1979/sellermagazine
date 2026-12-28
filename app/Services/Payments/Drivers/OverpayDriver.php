<?php

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\DTOs\PaymentStatusResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class OverpayDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $merchantId = trim((string) $this->cfg('merchant_id', ''));
        if ($merchantId === '') {
            throw new PaymentGatewayException('Overpay Merchant ID is not configured.');
        }

        $base = rtrim((string) $this->cfg('api_base_url', 'https://api-pay.overpay.io'), '/');
        $path = '/' . ltrim((string) $this->cfg('api_create_path', '/orders/preflight'), '/');
        $defaultMethod = $this->code() === 'overpay_card' ? 'card' : 'fps';
        $method = strtolower(trim((string) $this->cfg('payment_method', $defaultMethod)));
        if (! in_array($method, ['card', 'fps'], true)) {
            $method = $defaultMethod;
        }

        $currency = strtoupper(trim((string) $this->cfg('currency', 'RUB')));
        $amount = $currency === 'USD' ? $this->chargeUsd($order) : $this->chargeRub($order);

        $payload = [
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => $currency,
            'livetimeMinutes' => max(5, min(144000, (int) $this->cfg('livetime_minutes', 60))),
            'projectId' => trim((string) $this->cfg('project_id', '')) ?: $merchantId,
            'merchantTransactionId' => $order->order_number,
            'description' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
            'paymentMethod' => $method,
            'returnUrl' => $this->returnUrl($order, 'success'),
            'callbackUrl' => $this->webhookUrl('overpay'),
        ];

        $response = $this->httpClient()->post("{$base}{$path}", $payload);
        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString(is_array($data) ? $data : [], [
            'paymentUrl', 'payment_url', 'url', 'redirectUrl', 'data.paymentUrl', 'data.url', 'result.paymentUrl',
        ]);
        $extId = $this->extractFirstString(is_array($data) ? $data : [], ['id', 'orderId', 'payment_id', 'data.id', 'result.id']);

        if (! $response->successful() || ! $payUrl) {
            throw new PaymentGatewayException('Overpay error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $extId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = trim((string) $this->cfg('secret', ''));
        if ($secret === '') {
            return $this->isTestMode();
        }

        $header = trim((string) $this->cfg('webhook_signature_header', 'x-overpay-signature'));
        $algo = strtolower(trim((string) $this->cfg('webhook_hmac_algo', 'sha256')));
        $incoming = trim((string) $request->header($header, ''));
        if ($incoming === '') {
            return false;
        }
        if (str_contains($incoming, '=')) {
            [, $incoming] = explode('=', $incoming, 2);
            $incoming = trim($incoming);
        }

        return hash_equals(strtolower(hash_hmac($algo, (string) $request->getContent(), $secret)), strtolower($incoming));
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = strtolower((string) ($this->extractFirstString($data, ['status', 'state', 'data.status', 'result.status']) ?? ''));
        $paid = in_array($status, ['success', 'paid', 'completed', 'settled'], true);
        $ref = $this->extractFirstString($data, ['merchantTransactionId', 'order_id', 'data.merchantTransactionId', 'result.merchantTransactionId']);

        return [
            'paid' => $paid,
            'order_number' => $this->resolveOrderNumberFromPaymentId($ref) ?? $ref,
            'payment_id' => null,
            'external_tx_id' => $this->extractFirstString($data, ['id', 'payment_id', 'transaction_id', 'data.id', 'result.id']),
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }

    public function checkStatus(Payment $payment): ?PaymentStatusResult
    {
        $extId = trim((string) ($payment->provider_transaction_id ?? ''));
        if ($extId === '') {
            return null;
        }
        $base = rtrim((string) $this->cfg('api_base_url', 'https://api-pay.overpay.io'), '/');
        $path = str_replace('{external_id}', rawurlencode($extId), (string) $this->cfg('api_status_path', '/orders/{external_id}'));
        $res = $this->httpClient()->get("{$base}/" . ltrim($path, '/'));
        if (! $res->successful()) {
            return null;
        }
        $data = $res->json() ?? [];
        $status = strtolower((string) ($this->extractFirstString(is_array($data) ? $data : [], ['status', 'state', 'data.status']) ?? ''));

        return new PaymentStatusResult(
            status: in_array($status, ['success', 'paid', 'completed', 'settled'], true) ? PaymentStatus::Paid : PaymentStatus::Pending,
            providerTransactionId: $extId,
            raw: is_array($data) ? $data : [],
        );
    }

    private function httpClient(): \Illuminate\Http\Client\PendingRequest
    {
        $req = Http::timeout($this->timeoutSeconds())->acceptJson()->asJson();
        $user = trim((string) $this->cfg('api_username', ''));
        $pass = trim((string) $this->cfg('api_password', ''));
        if ($user !== '' && $pass !== '') {
            $req = $req->withBasicAuth($user, $pass);
        }

        $certPath = trim((string) $this->cfg('certificate_path', ''));
        if ($certPath !== '') {
            $resolved = str_starts_with($certPath, '/') ? $certPath : storage_path($certPath);
            if (is_file($resolved)) {
                $options = [];
                $certPass = (string) $this->cfg('certificate_password', '');
                $options['cert'] = $certPass !== '' ? [$resolved, $certPass] : $resolved;
                $keyPath = trim((string) $this->cfg('certificate_key_path', ''));
                if ($keyPath !== '') {
                    $resolvedKey = str_starts_with($keyPath, '/') ? $keyPath : storage_path($keyPath);
                    if (is_file($resolvedKey)) {
                        $keyPass = (string) $this->cfg('certificate_key_password', '');
                        $options['ssl_key'] = $keyPass !== '' ? [$resolvedKey, $keyPass] : $resolvedKey;
                    }
                }
                $req = $req->withOptions($options);
            }
        }

        return $req;
    }
}
