<?php

namespace App\Services\Payments\Drivers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StripeDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $secret = trim((string) $this->cfg('secret_key', ''));
        if ($secret === '') {
            throw new PaymentGatewayException('Stripe secret_key is not configured.');
        }

        $amountCents = (int) round($this->chargeUsd($order) * 100);
        $response = Http::timeout($this->timeoutSeconds())
            ->withToken($secret)
            ->asForm()
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $this->returnUrl($order, 'success'),
                'cancel_url' => $this->returnUrl($order, 'fail'),
                'line_items[0][price_data][currency]' => 'usd',
                'line_items[0][price_data][unit_amount]' => max(50, $amountCents),
                'line_items[0][price_data][product_data][name]' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
                'line_items[0][quantity]' => 1,
                'client_reference_id' => $order->order_number,
                'metadata[order_number]' => $order->order_number,
                'metadata[payment_id]' => (string) $payment->id,
                'customer_email' => $order->customer_email,
            ]);

        $data = $response->json() ?? [];
        $url = $this->extractFirstString(is_array($data) ? $data : [], ['url']);
        $id = $this->extractFirstString(is_array($data) ? $data : [], ['id']);

        if (! $response->successful() || ! $url) {
            $err = is_array($data) ? data_get($data, 'error.message', $response->body()) : $response->body();
            throw new PaymentGatewayException("Stripe error: {$err}");
        }

        return [
            'payment_url' => $url,
            'provider_transaction_id' => $id,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $whSecret = trim((string) $this->cfg('webhook_secret', ''));
        if ($whSecret === '') {
            return $this->isTestMode();
        }

        $sigHeader = trim((string) $request->header('Stripe-Signature', ''));
        if ($sigHeader === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $sigHeader) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) !== 2) {
                continue;
            }
            if ($kv[0] === 't') {
                $timestamp = $kv[1];
            } elseif ($kv[0] === 'v1') {
                $signatures[] = $kv[1];
            }
        }

        if (! $timestamp || $signatures === []) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$timestamp}." . (string) $request->getContent(), $whSecret);
        foreach ($signatures as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    public function parseWebhook(Request $request): array
    {
        $json = $this->decodeRequestData($request);
        $type = (string) ($json['type'] ?? '');
        $obj = is_array(data_get($json, 'data.object')) ? data_get($json, 'data.object') : [];
        $paid = $type === 'checkout.session.completed' && (($obj['payment_status'] ?? '') === 'paid');
        $orderRef = (string) ($obj['client_reference_id'] ?? data_get($obj, 'metadata.order_number') ?? '');
        $paymentId = data_get($obj, 'metadata.payment_id');
        $amountUsd = isset($obj['amount_total']) ? number_format(((float) $obj['amount_total']) / 100, 2, '.', '') : null;

        return [
            'paid' => $paid,
            'order_number' => $orderRef !== '' ? $orderRef : null,
            'payment_id' => is_numeric($paymentId) ? (int) $paymentId : null,
            'external_tx_id' => isset($obj['payment_intent']) ? (string) $obj['payment_intent'] : ($obj['id'] ?? null),
            'amount_usd' => $amountUsd,
            'fee_usd' => null,
            'raw' => $json,
        ];
    }
}
