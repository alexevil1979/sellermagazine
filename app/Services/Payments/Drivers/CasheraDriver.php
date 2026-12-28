<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CasheraDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $apiKey = trim((string) $this->cfg('api_key', ''));
        if ($apiKey === '') {
            throw new PaymentGatewayException('Cashera X-Api-Key is not configured.');
        }

        $method = strtolower(trim((string) $this->cfg('payment_method', 'sbp')));
        $amountRub = $this->chargeRub($order);
        $minor = (int) round($amountRub * 100);

        if ($method === 'card' && $minor < 10000) {
            throw new PaymentGatewayException('Cashera card payments require minimum 100 RUB.');
        }

        $payload = [
            'amount' => $minor,
            'currency' => 'RUB',
            'external_id' => $order->order_number,
            'description' => mb_substr(config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}", 0, 255),
            'metadata' => [
                'order_number' => $order->order_number,
                'payment_id' => $payment->id,
            ],
            'callback_url' => $this->webhookUrl('cashera'),
            'success_url' => $this->returnUrl($order, 'success'),
            'fail_url' => $this->returnUrl($order, 'fail'),
        ];

        if (in_array($method, ['sbp', 'card', 'mastercard', 'crypto', 'cryptobot'], true)) {
            $payload['payment_method'] = $method;
        }

        $base = rtrim((string) $this->cfg('api_base_url', 'https://api.cashera.cash/api/v1'), '/');
        $response = Http::timeout($this->timeoutSeconds())
            ->withHeaders(['X-Api-Key' => $apiKey])
            ->acceptJson()
            ->asJson()
            ->post("{$base}/integration/transactions", $payload);

        $data = $response->json() ?? [];
        $payUrl = trim((string) ($data['payment_url'] ?? ''));
        if ($payUrl !== '' && ! preg_match('#^https?://#i', $payUrl)) {
            $payUrl = 'https://' . ltrim($payUrl, '/');
        }
        $uuid = trim((string) ($data['uuid'] ?? ''));

        if (! $response->successful() || $payUrl === '') {
            throw new PaymentGatewayException('Cashera error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $uuid !== '' ? $uuid : null,
            'raw' => array_merge(is_array($data) ? $data : [], ['amount_minor' => $minor]),
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $apiKey = trim((string) $this->cfg('api_key', ''));
        $secret = trim((string) $this->cfg('api_secret', ''));
        if ($apiKey === '' || $secret === '') {
            return $this->isTestMode();
        }

        $gotKey = trim((string) $request->header('X-Api-Key', ''));
        $gotSecret = trim((string) $request->header('X-Secret', ''));

        return hash_equals($apiKey, $gotKey) && hash_equals($secret, $gotSecret);
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $event = strtolower(trim((string) ($data['event'] ?? '')));
        $tx = is_array($data['transaction'] ?? null) ? $data['transaction'] : [];
        $status = strtolower(trim((string) ($tx['status'] ?? '')));
        $uuid = trim((string) ($tx['uuid'] ?? ''));
        $external = trim((string) ($tx['external_id'] ?? ''));
        $orderNumber = (string) (data_get($tx, 'metadata.order_number') ?: '');
        $paymentId = data_get($tx, 'metadata.payment_id');

        if ($orderNumber === '' && $external !== '') {
            $orderNumber = $this->resolveOrderNumberFromPaymentId($external) ?? $external;
        }

        $paid = $event === 'transaction.status_updated' && $status === 'paid';
        if ($paid && $uuid !== '' && (bool) $this->cfg('confirm_status', true)) {
            $apiKey = trim((string) $this->cfg('api_key', ''));
            $base = rtrim((string) $this->cfg('api_base_url', 'https://api.cashera.cash/api/v1'), '/');
            $res = Http::timeout($this->timeoutSeconds())
                ->withHeaders(['X-Api-Key' => $apiKey])
                ->acceptJson()
                ->get("{$base}/integration/transactions/" . rawurlencode($uuid));
            $remote = $res->successful() ? ($res->json() ?? []) : [];
            $paid = strtolower(trim((string) ($remote['status'] ?? ''))) === 'paid';
        }

        return [
            'paid' => $paid,
            'order_number' => $orderNumber !== '' ? $orderNumber : null,
            'payment_id' => is_numeric($paymentId) ? (int) $paymentId : null,
            'external_tx_id' => $uuid !== '' ? $uuid : ($external !== '' ? $external : null),
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }
}
