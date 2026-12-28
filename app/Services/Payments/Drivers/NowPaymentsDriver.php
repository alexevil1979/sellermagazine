<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NowPaymentsDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $apiKey = trim((string) $this->cfg('api_key', ''));
        if ($apiKey === '') {
            throw new PaymentGatewayException('NOWPayments API key is not configured.');
        }

        $amountUsd = round($this->chargeUsd($order), 2);
        $payCurrency = strtolower(trim((string) $this->cfg('pay_currency', 'usdttrc20')));

        $makePayload = fn (?string $currency) => array_filter([
            'price_amount' => $amountUsd,
            'price_currency' => 'usd',
            'pay_currency' => $currency ?: null,
            'order_id' => $order->order_number,
            'order_description' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
            'ipn_callback_url' => $this->webhookUrl('nowpayments'),
            'success_url' => $this->returnUrl($order, 'success'),
            'cancel_url' => $this->returnUrl($order, 'fail'),
        ], fn ($v) => $v !== null && $v !== '');

        $response = Http::timeout($this->timeoutSeconds())
            ->withHeaders(['x-api-key' => $apiKey])
            ->acceptJson()
            ->post('https://api.nowpayments.io/v1/invoice', $makePayload($payCurrency));

        if ($response->failed() && ($response->json('code') === 'AMOUNT_MINIMAL_ERROR') && $payCurrency !== '') {
            $response = Http::timeout($this->timeoutSeconds())
                ->withHeaders(['x-api-key' => $apiKey])
                ->acceptJson()
                ->post('https://api.nowpayments.io/v1/invoice', $makePayload(null));
        }

        $data = $response->json() ?? [];
        $invoiceUrl = $this->extractFirstString(is_array($data) ? $data : [], ['invoice_url']);
        $externalId = $this->extractFirstString(is_array($data) ? $data : [], ['id', 'payment_id']);

        if (! $invoiceUrl && $externalId) {
            $invoiceUrl = "https://nowpayments.io/payment/?iid={$externalId}";
        }

        if (! $response->successful() || ! $invoiceUrl) {
            $msg = is_array($data) ? ($data['message'] ?? $response->body()) : $response->body();
            throw new PaymentGatewayException("NOWPayments error: {$msg}");
        }

        return [
            'payment_url' => $invoiceUrl,
            'provider_transaction_id' => $externalId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = trim((string) $this->cfg('ipn_secret', ''));
        if ($secret === '') {
            return $this->isTestMode();
        }

        $sig = trim((string) $request->header('x-nowpayments-sig', ''));
        $raw = (string) $request->getContent();
        if ($sig === '' || $raw === '') {
            return false;
        }

        $decoded = json_decode($raw, false);
        if (! is_object($decoded) && ! is_array($decoded)) {
            return false;
        }

        $sorted = $this->sortIpnValue($decoded);
        $encoded = $this->encodeIpnValue($sorted);
        $calc = hash_hmac('sha512', $encoded, $secret);

        return hash_equals(strtolower($calc), strtolower($sig));
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = strtolower(trim((string) ($data['payment_status'] ?? '')));
        $paid = in_array($status, ['finished', 'confirmed'], true);
        $orderRef = trim((string) ($data['order_id'] ?? ''));
        $orderNumber = $this->resolveOrderNumberFromPaymentId($orderRef) ?? ($orderRef !== '' ? $orderRef : null);
        $extId = $this->extractFirstString($data, ['payment_id', 'invoice_id', 'id']);

        return [
            'paid' => $paid,
            'order_number' => $orderNumber,
            'payment_id' => is_numeric($orderRef) ? (int) $orderRef : null,
            'external_tx_id' => $extId,
            'amount_usd' => isset($data['price_amount']) ? number_format((float) $data['price_amount'], 2, '.', '') : null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }

    private function sortIpnValue(mixed $value): mixed
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->sortIpnValue($v);
            }

            return $value;
        }

        if (is_object($value)) {
            $vars = get_object_vars($value);
            ksort($vars);
            $out = new \stdClass();
            foreach ($vars as $k => $v) {
                $out->{$k} = $this->sortIpnValue($v);
            }

            return $out;
        }

        return $value;
    }

    private function encodeIpnValue(mixed $value): string
    {
        if (is_array($value)) {
            if ($value === []) {
                return '[]';
            }
            if (array_is_list($value)) {
                return '[' . implode(',', array_map(fn ($i) => $this->encodeIpnValue($i), $value)) . ']';
            }
            $parts = [];
            foreach ($value as $k => $v) {
                $parts[] = $this->encodeIpnValue((string) $k) . ':' . $this->encodeIpnValue($v);
            }

            return '{' . implode(',', $parts) . '}';
        }

        if (is_object($value)) {
            $vars = get_object_vars($value);
            if ($vars === []) {
                return '{}';
            }
            $parts = [];
            foreach ($vars as $k => $v) {
                $parts[] = $this->encodeIpnValue((string) $k) . ':' . $this->encodeIpnValue($v);
            }

            return '{' . implode(',', $parts) . '}';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (is_nan($value) || is_infinite($value)) {
                return 'null';
            }
            $formatted = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');

            return ($formatted === '' || $formatted === '-0') ? '0' : $formatted;
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value === null) {
            return 'null';
        }

        return (string) json_encode((string) $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
