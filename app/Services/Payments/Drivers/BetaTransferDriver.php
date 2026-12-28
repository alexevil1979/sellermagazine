<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\Support\BetaTransferDirections;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BetaTransferDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $token = trim((string) $this->cfg('token', ''));
        $secret = trim((string) $this->cfg('secret_key', ''));
        if ($token === '' || $secret === '') {
            throw new PaymentGatewayException('BetaTransfer credentials (token / secret_key) are not configured.');
        }

        $directionCode = (string) ($context['direction'] ?? $this->cfg('payment_system', 'Card4'));
        $direction = BetaTransferDirections::findRow($this->gateway, $directionCode)
            ?? ['code' => $directionCode, 'order_currency' => 'RUB', 'order_to_rub' => 1.0, 'min_order' => 0.0];

        $orderCurrency = strtoupper((string) ($direction['order_currency'] ?? 'RUB'));
        $amountRub = $this->chargeRub($order);
        $orderToRub = max(0.0001, (float) ($direction['order_to_rub'] ?? 1.0));
        $amountOrder = match ($orderCurrency) {
            'RUB' => $amountRub,
            'USD' => $this->chargeUsd($order),
            default => round($amountRub / $orderToRub, 2),
        };
        $minOrder = (float) ($direction['min_order'] ?? 0);
        if ($minOrder > 0 && $amountOrder < $minOrder) {
            $amountOrder = $minOrder;
        }

        $btOrderId = preg_replace('/[^A-Za-z0-9]/', '', 'P' . $payment->id) ?: (string) $payment->id;
        $payload = [
            'amount' => number_format($amountOrder, 2, '.', ''),
            'currency' => $orderCurrency,
            'paymentSystem' => (string) $direction['code'],
            'orderId' => $btOrderId,
            'urlResult' => $this->webhookUrl('betatransfer'),
            'urlSuccess' => $this->returnUrl($order, 'success'),
            'urlFail' => $this->returnUrl($order, 'fail'),
            'locale' => in_array($order->locale, ['ru', 'en'], true) ? $order->locale : 'ru',
            'redirect' => '0',
            'fullCallback' => (string) ((int) $this->cfg('full_callback', 1)),
        ];
        if (! empty($order->customer_email)) {
            $payload['payerEmail'] = $order->customer_email;
        }
        if ((bool) $this->cfg('include_payer_ip', true)) {
            $payload['ip'] = $this->resolvePayerIp($clientIp);
        }

        $payload['sign'] = $this->signCreatePayload($payload, $secret);

        $base = rtrim((string) $this->cfg('api_base_url', 'https://merchant.betatransfer.io/api'), '/');
        $path = '/' . ltrim((string) $this->cfg('payment_path', '/payment'), '/');
        $endpoint = "{$base}{$path}?token=" . urlencode($token);

        $response = Http::timeout($this->timeoutSeconds())
            ->asForm()
            ->acceptJson()
            ->post($endpoint, $payload);

        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString(is_array($data) ? $data : [], ['urlPayment', 'Url', 'url', 'payment_url', 'data.urlPayment']);
        $extId = $this->extractFirstString(is_array($data) ? $data : [], ['id', 'paymentId', 'transaction_id', 'data.id']);

        if (! $response->successful() || ! $payUrl) {
            throw new PaymentGatewayException('BetaTransfer error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $extId,
            'raw' => array_merge(is_array($data) ? $data : [], ['bt_order_id' => $btOrderId, 'direction' => $direction['code']]),
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $secret = trim((string) $this->cfg('secret_key', ''));
        if ($secret === '') {
            return $this->isTestMode();
        }

        $data = $this->decodeRequestData($request);
        $incoming = strtolower(trim((string) ($data['sign'] ?? '')));
        if ($incoming === '') {
            return false;
        }

        $amount = (string) ($data['amount'] ?? '');
        $orderId = (string) ($data['orderId'] ?? '');
        $expected1 = strtolower(md5($amount . $orderId . $secret));
        if (hash_equals($expected1, $incoming)) {
            return true;
        }

        $copy = $data;
        unset($copy['sign']);
        $expected2 = strtolower(md5(implode('', array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $copy)) . $secret));

        return hash_equals($expected2, $incoming);
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = strtolower(trim((string) ($data['status'] ?? $data['paymentStatus'] ?? $data['state'] ?? '')));
        $paid = in_array($status, ['success', 'paid', 'completed'], true);
        $ref = trim((string) ($data['orderId'] ?? $data['order_id'] ?? ''));

        return [
            'paid' => $paid,
            'order_number' => $this->resolveOrderNumberFromPaymentId($ref) ?? ($ref !== '' ? $ref : null),
            'payment_id' => preg_match('/^P(\d+)$/i', $ref, $m) ? (int) $m[1] : null,
            'external_tx_id' => $this->extractFirstString($data, ['id', 'paymentId', 'transaction_id']),
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signCreatePayload(array $payload, string $secret): string
    {
        unset($payload['sign']);
        $mode = (string) $this->cfg('signature_mode', 'all_post');

        if ($mode === 'all_post_alpha') {
            ksort($payload, SORT_STRING);
        } elseif ($mode === 'explicit') {
            $fields = array_filter(array_map('trim', explode(',', (string) $this->cfg('signature_fields', ''))));
            $ordered = [];
            foreach ($fields as $f) {
                if (array_key_exists($f, $payload)) {
                    $ordered[$f] = $payload[$f];
                }
            }
            $payload = $ordered;
        }

        $parts = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', array_values($payload));

        return md5(implode('', $parts) . $secret);
    }
}
