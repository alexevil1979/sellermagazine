<?php

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\DTOs\PaymentStatusResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FreekassaDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $shopId = (int) ($this->cfg('shop_id') ?: config('fkwallet.freekassa.shop_id', 0));
        $apiKey = trim((string) ($this->cfg('api_key') ?: config('fkwallet.freekassa.api_key', '')));
        $base = rtrim((string) ($this->cfg('api_base_url') ?: config('fkwallet.freekassa.api_base_url', 'https://api.fk.life/v1')), '/');
        $path = '/' . ltrim((string) $this->cfg('api_create_path', '/orders/create'), '/');

        if ($shopId <= 0 || $apiKey === '') {
            throw new PaymentGatewayException("FreeKassa [{$this->code()}] credentials (shop_id / api_key) are not configured.");
        }

        $methodId = $this->resolvePaymentMethod();
        $charge = $this->resolveCharge($order);

        $payload = [
            'shopId' => $shopId,
            'nonce' => $this->nextNonce($shopId),
            'paymentId' => $order->order_number,
            'email' => $this->resolveAcceptableEmail((string) $order->customer_email, $order->order_number),
            'ip' => $this->resolvePayerIp($clientIp),
            'amount' => (float) number_format($charge['amount'], 2, '.', ''),
            'currency' => $charge['currency'],
        ];

        if ($methodId !== null) {
            $payload['i'] = $methodId;
        }

        $notificationUrl = trim((string) $this->cfg('notification_url', ''));
        if ($notificationUrl !== '') {
            $payload['notification_url'] = $notificationUrl;
        }

        $payload['signature'] = $this->makeApiSignature($payload, $apiKey);

        $response = Http::timeout($this->timeoutSeconds())
            ->acceptJson()
            ->post("{$base}{$path}", $payload);

        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString($data, ['location', 'Location', 'data.location', 'url', 'payment_url']);
        $orderId = $this->extractFirstString($data, ['orderId', 'order_id', 'fk_order_id', 'data.orderId']);

        if (! $payUrl && $orderId && ($orderHash = $this->extractFirstString($data, ['orderHash', 'order_hash', 'data.orderHash']))) {
            $payUrl = "https://pay.freekassa.net/form/{$orderId}/{$orderHash}";
        }

        if (! $response->successful() || ! $payUrl) {
            $msg = is_array($data) ? ($data['message'] ?? $response->body()) : $response->body();
            throw new PaymentGatewayException("FreeKassa [{$this->code()}] error: {$msg}");
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $orderId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $verifyIp = (bool) $this->cfg('verify_webhook_ip', config('fkwallet.verify_ip', true));
        if ($verifyIp) {
            $allowedIps = (array) config('fkwallet.allowed_ips', []);
            if ($allowedIps !== [] && ! in_array((string) $request->ip(), $allowedIps, true)) {
                return false;
            }
        }

        $secret2 = trim((string) ($this->cfg('secret_word_2') ?: config('fkwallet.freekassa.secret_word_2', '')));
        if ($secret2 === '') {
            return $this->isTestMode();
        }

        $merchantId = trim((string) $request->input('MERCHANT_ID', ''));
        $amount = trim((string) $request->input('AMOUNT', ''));
        $orderId = trim((string) $request->input('MERCHANT_ORDER_ID', ''));
        $sign = strtolower(trim((string) $request->input('SIGN', '')));

        if ($merchantId === '' || $amount === '' || $orderId === '' || $sign === '') {
            return false;
        }

        $configuredShopId = trim((string) ($this->cfg('shop_id') ?: config('fkwallet.freekassa.shop_id', '')));
        if ($configuredShopId !== '' && ! hash_equals($configuredShopId, $merchantId)) {
            return false;
        }

        return hash_equals(strtolower(md5("{$merchantId}:{$amount}:{$secret2}:{$orderId}")), $sign);
    }

    public function parseWebhook(Request $request): array
    {
        $payload = $request->all();
        $amount = trim((string) ($payload['AMOUNT'] ?? ''));
        $orderId = trim((string) ($payload['MERCHANT_ORDER_ID'] ?? ''));
        $extId = trim((string) ($payload['intid'] ?? ''));

        return [
            'paid' => $amount !== '' && $orderId !== '',
            'order_number' => $orderId !== '' ? $orderId : null,
            'payment_id' => null,
            'external_tx_id' => $extId !== '' ? $extId : null,
            'amount_usd' => null, // Verified in gateway currency, may be RUB
            'fee_usd' => isset($payload['commission']) ? number_format((float) $payload['commission'], 2, '.', '') : null,
            'raw' => $payload,
        ];
    }

    public function checkStatus(Payment $payment): ?PaymentStatusResult
    {
        $payment->loadMissing('order');
        $order = $payment->order;
        $shopId = (int) ($this->cfg('shop_id') ?: config('fkwallet.freekassa.shop_id', 0));
        $apiKey = trim((string) ($this->cfg('api_key') ?: config('fkwallet.freekassa.api_key', '')));
        $base = rtrim((string) ($this->cfg('api_base_url') ?: config('fkwallet.freekassa.api_base_url', 'https://api.fk.life/v1')), '/');

        if ($shopId <= 0 || $apiKey === '' || ! $order) {
            return null;
        }

        $payload = [
            'shopId' => $shopId,
            'nonce' => $this->nextNonce($shopId),
            'paymentId' => $order->order_number,
        ];
        $payload['signature'] = $this->makeApiSignature($payload, $apiKey);

        $response = Http::timeout($this->timeoutSeconds())->acceptJson()->post("{$base}/orders", $payload);
        if (! $response->successful()) {
            return null;
        }

        $json = $response->json() ?? [];
        $list = $json['orders'] ?? [$json];
        $matched = collect($list)->first(fn ($row) => is_array($row) && (($row['merchant_order_id'] ?? $row['paymentId'] ?? null) === $order->order_number)) ?? ($list[0] ?? $json);
        $rawStatus = (int) ($matched['status'] ?? 0);
        $status = match ($rawStatus) {
            1 => PaymentStatus::Paid,
            6 => PaymentStatus::Refunded,
            8 => PaymentStatus::Failed,
            9 => PaymentStatus::Cancelled,
            default => PaymentStatus::Pending,
        };

        return new PaymentStatusResult(
            status: $status,
            providerTransactionId: $this->extractFirstString(is_array($matched) ? $matched : [], ['fk_order_id', 'id']) ?? $payment->provider_transaction_id,
            amountUsd: null,
            feeUsd: isset($matched['commission']) ? number_format((float) $matched['commission'], 2, '.', '') : null,
            raw: is_array($matched) ? $matched : $json,
        );
    }

    public function webhookAckBody(): string
    {
        return 'YES';
    }

    private function resolvePaymentMethod(): ?int
    {
        $configured = trim((string) $this->cfg('payment_method', ''));
        if ($configured !== '' && ctype_digit($configured)) {
            return (int) $configured;
        }

        return match ($this->code()) {
            'freekassa_sbp' => 44,
            'freekassa_card' => 36,
            'freekassa_world_card' => 32,
            default => null,
        };
    }

    /**
     * @return array{amount: float, currency: string}
     */
    private function resolveCharge(Order $order): array
    {
        if ($this->code() === 'freekassa_world_card') {
            return [
                'amount' => max(1.0, $this->chargeUsd($order)),
                'currency' => 'USD',
            ];
        }

        $configured = strtoupper(trim((string) $this->cfg('currency', 'RUB')));
        if ($configured === 'USD') {
            return [
                'amount' => $this->chargeUsd($order),
                'currency' => 'USD',
            ];
        }

        return [
            'amount' => $this->chargeRub($order),
            'currency' => $configured !== '' ? $configured : 'RUB',
        ];
    }

    private function nextNonce(int $shopId): int
    {
        $cacheKey = 'freekassa_nonce_' . $shopId;
        $candidate = (int) round(microtime(true) * 1000);
        $last = (int) Cache::get($cacheKey, 0);
        $nonce = max($candidate, $last + 1);
        Cache::forever($cacheKey, $nonce);

        return $nonce;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function makeApiSignature(array $payload, string $apiKey): string
    {
        $data = $payload;
        unset($data['signature']);
        ksort($data, SORT_STRING);

        $values = [];
        foreach ($data as $value) {
            if (is_bool($value)) {
                $values[] = $value ? '1' : '0';
            } elseif (is_scalar($value)) {
                $values[] = (string) $value;
            }
        }

        return hash_hmac('sha256', implode('|', $values), $apiKey);
    }

    private function resolveAcceptableEmail(string $email, string $orderNumber): string
    {
        $clean = strtolower(trim($email));
        $blocked = ['@telegram.org', '@t.me', '.test', '.invalid', '.localhost', '.local', '.example'];
        if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            $ok = true;
            foreach ($blocked as $suffix) {
                if (str_ends_with($clean, $suffix)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                return $clean;
            }
        }

        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'vaultkeydigital.com';

        return strtolower(preg_replace('/[^a-z0-9]/i', '', $orderNumber)) . '@' . preg_replace('/^www\./i', '', $host);
    }
}
