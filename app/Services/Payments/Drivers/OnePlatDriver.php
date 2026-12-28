<?php

namespace App\Services\Payments\Drivers;

use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\DTOs\PaymentStatusResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class OnePlatDriver extends AbstractGatewayDriver
{
    public function createPayment(Order $order, Payment $payment, ?string $clientIp = null, array $context = []): array
    {
        $partnerId = trim((string) $this->cfg('partner_id', ''));
        $projectId = trim((string) $this->cfg('project_id', ''));
        $sigKey = $this->signatureKey();

        if ($partnerId === '' || $projectId === '' || $sigKey === '') {
            throw new PaymentGatewayException('1Plat credentials (partner_id / project_id / api_key) are not configured.');
        }

        $base = rtrim((string) $this->cfg('api_base_url', 'https://api.1payment.com'), '/');
        $mode = strtolower(trim((string) $this->cfg('mode', 'form')));
        $method = $mode === 'invoice' ? 'init_invoice' : 'init_form';
        $path = '/' . ltrim((string) $this->cfg($mode === 'invoice' ? 'init_invoice_path' : 'init_form_path', "/{$method}"), '/');

        $payload = [
            'partner_id' => $partnerId,
            'project_id' => $projectId,
            'amount' => number_format($this->chargeRub($order), 2, '.', ''),
            'description' => config('store.brand_name', 'VaultKey Digital') . " {$order->order_number}",
            'success_url' => $this->returnUrl($order, 'success'),
            'failure_url' => $this->returnUrl($order, 'fail'),
        ];

        if ($mode === 'invoice') {
            $payload['invoice_user_data'] = $order->order_number;
        } else {
            $payload['user_data'] = $order->order_number;
            $payload['lang'] = in_array($order->locale, ['ru', 'en'], true) ? $order->locale : 'ru';
            $payload['shop_url'] = (string) config('app.url');
        }

        $payload['sign'] = $this->makeRequestSignature($method, $payload);

        $response = Http::timeout($this->timeoutSeconds())->acceptJson()->post("{$base}{$path}", $payload);
        $data = $response->json() ?? [];
        $payUrl = $this->extractFirstString(is_array($data) ? $data : [], ['url', 'redirect_url', 'payment_url']);
        $extId = $this->extractFirstString(is_array($data) ? $data : [], ['order_id', 'invoice_id', 'id']);

        if (! $response->successful() || ! $payUrl) {
            throw new PaymentGatewayException('1Plat error: ' . ($data['message'] ?? $response->body()));
        }

        return [
            'payment_url' => $payUrl,
            'provider_transaction_id' => $extId,
            'raw' => is_array($data) ? $data : [],
        ];
    }

    public function verifyWebhook(Request $request): bool
    {
        $sigKey = $this->signatureKey();
        if ($sigKey === '') {
            return $this->isTestMode();
        }

        $payload = $request->all();
        $incoming = strtolower(trim((string) ($payload['sign'] ?? '')));
        if ($incoming === '') {
            return false;
        }

        unset($payload['sign']);
        $expected = md5($this->buildSortedQuery($payload) . $sigKey);

        return hash_equals(strtolower($expected), $incoming);
    }

    public function parseWebhook(Request $request): array
    {
        $data = $this->decodeRequestData($request);
        $status = (string) ($data['status'] ?? '');
        $desc = strtoupper(trim((string) ($data['status_description'] ?? '')));
        $paid = ((int) $status === 3) || in_array($desc, ['SUCCESS', 'PAID'], true);
        $ref = $this->extractFirstString($data, ['user_data', 'invoice_user_data', 'merchant_order_id']);
        $orderNumber = $this->resolveOrderNumberFromPaymentId($ref) ?? $ref;

        return [
            'paid' => $paid,
            'order_number' => $orderNumber,
            'payment_id' => null,
            'external_tx_id' => $this->extractFirstString($data, ['order_id', 'invoice_id', 'id']),
            'amount_usd' => null,
            'fee_usd' => null,
            'raw' => $data,
        ];
    }

    public function checkStatus(Payment $payment): ?PaymentStatusResult
    {
        $partnerId = trim((string) $this->cfg('partner_id', ''));
        $projectId = trim((string) $this->cfg('project_id', ''));
        $sigKey = $this->signatureKey();
        if ($partnerId === '' || $projectId === '' || $sigKey === '') {
            return null;
        }

        $base = rtrim((string) $this->cfg('api_base_url', 'https://api.1payment.com'), '/');
        $path = '/' . ltrim((string) $this->cfg('status_payment_path', '/status_payment'), '/');
        $payload = [
            'partner_id' => $partnerId,
            'project_id' => $projectId,
            'order_id' => $payment->provider_transaction_id ?: (string) $payment->id,
        ];
        $payload['sign'] = $this->makeRequestSignature('status_payment', $payload);

        $response = Http::timeout($this->timeoutSeconds())->acceptJson()->post("{$base}{$path}", $payload);
        if (! $response->successful()) {
            return null;
        }
        $data = $response->json() ?? [];
        $paid = ((int) ($data['status'] ?? 0) === 3)
            || in_array(strtoupper(trim((string) ($data['status_description'] ?? ''))), ['SUCCESS', 'PAID'], true);

        return new PaymentStatusResult(
            status: $paid ? PaymentStatus::Paid : PaymentStatus::Pending,
            providerTransactionId: $this->extractFirstString($data, ['order_id', 'invoice_id', 'id']) ?? $payment->provider_transaction_id,
            raw: is_array($data) ? $data : [],
        );
    }

    private function signatureKey(): string
    {
        return trim((string) ($this->cfg('signature_key') ?: $this->cfg('api_key', '')));
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function makeRequestSignature(string $method, array $params): string
    {
        unset($params['sign']);

        return md5($method . $this->buildSortedQuery($params) . $this->signatureKey());
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function buildSortedQuery(array $params): string
    {
        $normalized = [];
        foreach ($params as $k => $v) {
            if ($v === null || $v === '' || ! is_scalar($v)) {
                continue;
            }
            $normalized[(string) $k] = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
        }
        ksort($normalized, SORT_STRING);

        return implode('&', array_map(fn ($k, $v) => "{$k}={$v}", array_keys($normalized), $normalized));
    }
}
