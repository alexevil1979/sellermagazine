<?php

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\DTOs\PaymentStatusResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ExnodeDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $apiPublic = trim((string) $this->cfg('api_public', ''));
        $apiPrivate = trim((string) $this->cfg('api_private', ''));
        $merchantUuid = trim((string) $this->cfg('merchant_uuid', ''));

        if ($apiPublic === '' || $apiPrivate === '' || $merchantUuid === '') {
            throw new PaymentGatewayException('Exnode credentials (api_public / api_private / merchant_uuid) are not configured.');
        }

        $baseUrl = rtrim((string) $this->cfg('api_base_url', 'https://my.exnode.io'), '/');
        $createPath = '/' . ltrim((string) $this->cfg('api_create_path', '/api/crypto/invoice/create'), '/');
        $token = strtoupper(trim((string) $this->cfg('token', 'USDTTRC')));

        $payload = [
            'token' => $token,
            'amount' => round($this->chargeUsd($order), 2),
            'fiat_currency' => 'USD',
            'client_transaction_id' => $order->order_number,
            'payform' => true,
            'payment_delta' => max(0.01, min(1.0, (float) $this->cfg('payment_delta', 1.0))),
            'redirect_url' => $this->returnUrl($order, 'success'),
            'auto_redirect' => (bool) $this->cfg('auto_redirect', true),
            'merchant_uuid' => $merchantUuid,
            'strict_currency' => (bool) $this->cfg('strict_currency', true),
            'call_back_url' => $this->webhookUrl('exnode'),
        ];

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha512', $timestamp . $body, $apiPrivate);

        $response = Http::timeout($this->timeoutSeconds())
            ->withHeaders([
                'ApiPublic' => $apiPublic,
                'TimeStamp' => $timestamp,
                'Signature' => $signature,
                'User-Agent' => 'VaultKey-ExnodeIntegration/1.0 (+' . config('app.url') . ')',
            ])
            ->withBody($body, 'application/json')
            ->acceptJson()
            ->post("{$baseUrl}{$createPath}");

        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString(is_array($data) ? $data : [], ['payment_url']);
        $trackerId = $this->extractFirstString(is_array($data) ? $data : [], ['tracker_id']);

        if (! $response->successful() || ! $payUrl) {
            throw new PaymentGatewayException('Exnode error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $trackerId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = trim((string) $this->cfg('webhook_secret', ''));
        if ($secret === '') {
            return $this->isTestMode();
        }

        $header = trim((string) $this->cfg('webhook_signature_header', 'x-exnode-signature'));
        $algo = strtolower(trim((string) $this->cfg('webhook_hmac_algo', 'sha256')));
        $incoming = trim((string) $request->header($header, ''));
        if ($incoming === '') {
            return false;
        }

        return hash_equals(strtolower(hash_hmac($algo, (string) $request->getContent(), $secret)), strtolower($incoming));
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = strtoupper(trim((string) ($data['status'] ?? '')));
        $paidStatuses = ['SUCCESS'];
        if ((bool) $this->cfg('treat_partially_paid_as_success', false)) {
            $paidStatuses[] = 'PARTIALLYPAID';
        }

        $ref = trim((string) ($data['client_transaction_id'] ?? $data['order_id'] ?? ''));
        $orderNumber = $this->resolveOrderNumberFromPaymentId($ref) ?? ($ref !== '' ? $ref : null);
        $txId = $this->extractFirstString($data, ['hash', 'tracker_id', 'id', 'transaction_id']);

        return [
            'paid' => in_array($status, $paidStatuses, true),
            'order_number' => $orderNumber,
            'payment_id' => is_numeric($ref) ? (int) $ref : null,
            'external_tx_id' => $txId,
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }

    public function checkStatus(Payment $payment): ?PaymentStatusResult
    {
        $apiPublic = trim((string) $this->cfg('api_public', ''));
        $apiPrivate = trim((string) $this->cfg('api_private', ''));
        if ($apiPublic === '' || $apiPrivate === '') {
            return null;
        }

        $payment->loadMissing('order');
        $baseUrl = rtrim((string) $this->cfg('api_base_url', 'https://my.exnode.io'), '/');
        $statusPath = '/' . ltrim((string) $this->cfg('api_status_path', '/api/order/info'), '/');
        $payload = array_filter([
            'tracker_id' => $payment->provider_transaction_id ?: null,
            'client_transaction_id' => $payment->order?->order_number,
        ]);
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha512', $timestamp . $body, $apiPrivate);

        $response = Http::timeout($this->timeoutSeconds())
            ->withHeaders(['ApiPublic' => $apiPublic, 'TimeStamp' => $timestamp, 'Signature' => $signature])
            ->withBody($body, 'application/json')
            ->acceptJson()
            ->post("{$baseUrl}{$statusPath}");

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json() ?? [];
        $status = strtoupper(trim((string) ($this->extractFirstString($data, ['status', 'state', 'data.status']) ?? '')));

        return new PaymentStatusResult(
            status: $status === 'SUCCESS' ? PaymentStatus::Paid : PaymentStatus::Pending,
            providerTransactionId: $this->extractFirstString($data, ['tracker_id', 'hash', 'id']) ?? $payment->provider_transaction_id,
            raw: is_array($data) ? $data : [],
        );
    }
}
