<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\Support\FriendlyPaySignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FriendlyPayDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $apiToken = trim((string) $this->cfg('api_token', ''));
        if ($apiToken === '') {
            throw new PaymentGatewayException('Friendly Pay API token is not configured.');
        }

        $type = $this->resolveTransactionType();
        $base = rtrim((string) $this->cfg('api_base_url', 'https://pay.friendlypay.io/api'), '/');
        $currency = strtoupper(trim((string) $this->cfg('currency', 'RUB')));
        $amount = $currency === 'USD' ? $this->chargeUsd($order) : $this->chargeRub($order);
        $amountVal = (bool) $this->cfg('amount_in_minor_units', true) ? (int) round($amount * 100) : round($amount, 2);

        $payload = [
            'merchantOrderId' => $order->order_number,
            'callbackUrl' => $this->webhookUrl('friendlypay'),
            'orderAmount' => ['value' => $amountVal, 'currency' => $currency],
            'description' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        $createRes = $this->signedRequest('POST', "{$base}/v1/transactions/{$type}", $body);
        $txId = $this->extractFirstString($createRes, ['transactionId', 'transaction_id', 'id']);
        if (! $txId) {
            throw new PaymentGatewayException('Friendly Pay did not return a transaction ID.');
        }

        $payUrl = null;
        $keys = $type === 'sbp'
            ? ['qrLink', 'qr_link', 'formLink', 'form_link', 'paymentUrl', 'payment_url']
            : ['formLink', 'form_link', 'paymentUrl', 'payment_url', 'qrLink', 'qr_link'];
        for ($i = 0; $i < 3; $i++) {
            $txData = $this->signedRequest('GET', "{$base}/v1/transactions/{$type}/" . rawurlencode($txId));
            $payUrl = $this->extractFirstString($txData, $keys);
            if ($payUrl) {
                break;
            }
            usleep(300_000);
        }

        if (! $payUrl) {
            throw new PaymentGatewayException('Friendly Pay did not return a payment URL.');
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $txId,
            'raw' => ['transaction_type' => $type, 'create' => $createRes],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $configuredToken = trim((string) $this->cfg('api_token', ''));
        if ($configuredToken === '') {
            return $this->isTestMode();
        }

        $incomingToken = trim((string) $request->header('x-fp-api-token', ''));
        if ($incomingToken === '' || ! hash_equals($configuredToken, $incomingToken)) {
            return false;
        }

        $secret = trim((string) $this->cfg('secret_key', ''));
        if ($secret === '') {
            return true;
        }

        $timestamp = trim((string) $request->header('x-fp-timestamp', ''));
        $nonce = trim((string) $request->header('x-fp-nonce', ''));
        $signature = trim((string) $request->header('x-fp-signature', ''));
        if ($timestamp === '' || $nonce === '' || $signature === '') {
            return false;
        }

        $body = (string) $request->getContent();
        $enc = (string) $this->cfg('signature_encoding', 'hex');

        return FriendlyPaySignature::verify($timestamp, $nonce, $body, $secret, $signature, $enc)
            || FriendlyPaySignature::verify($timestamp, $nonce, $body, $secret, $signature, $enc === 'hex' ? 'base64' : 'hex');
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $txId = $this->extractFirstString($data, ['id', 'transactionId', 'transaction_id']);
        $ref = $this->extractFirstString($data, ['merchantOrderId', 'merchant_order_id']);
        $paid = false;

        if ($txId) {
            $base = rtrim((string) $this->cfg('api_base_url', 'https://pay.friendlypay.io/api'), '/');
            $type = $this->resolveTransactionType();
            $remote = $this->signedRequest('GET', "{$base}/v1/transactions/{$type}/" . rawurlencode($txId));
            $paid = strtolower(trim((string) ($remote['status'] ?? ''))) === 'success';
            $ref = $ref ?: $this->extractFirstString($remote, ['merchantOrderId', 'merchant_order_id']);
        }

        return [
            'paid' => $paid,
            'order_number' => $this->resolveOrderNumberFromPaymentId($ref) ?? $ref,
            'payment_id' => null,
            'external_tx_id' => $txId,
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }

    private function resolveTransactionType(): string
    {
        $configured = strtolower(trim((string) $this->cfg('transaction_type', '')));
        if (in_array($configured, ['card', 'sbp'], true)) {
            return $configured;
        }

        return str_contains($this->code(), 'sbp') ? 'sbp' : 'card';
    }

    /**
     * @return array<string, mixed>
     */
    private function signedRequest(string $method, string $endpoint, string $body = ''): array
    {
        $apiToken = trim((string) $this->cfg('api_token', ''));
        $secret = trim((string) $this->cfg('secret_key', ''));
        $enc = (string) $this->cfg('signature_encoding', 'hex');
        $timestamp = (string) (int) floor(microtime(true) * 1000);
        $nonce = (string) Str::uuid();

        $headers = [
            'x-fp-timestamp' => $timestamp,
            'x-fp-nonce' => $nonce,
            'x-fp-api-token' => $apiToken,
        ];
        if ($secret !== '') {
            $headers['x-fp-signature'] = FriendlyPaySignature::sign($timestamp, $nonce, $body, $secret, $enc);
        }

        $req = Http::timeout($this->timeoutSeconds())->withHeaders($headers)->acceptJson();
        $res = strtoupper($method) === 'POST'
            ? $req->withBody($body, 'application/json')->post($endpoint)
            : $req->get($endpoint);

        $json = $res->json();

        return is_array($json) ? $json : [];
    }
}
