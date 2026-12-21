<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Audit\AuditLogService;
use App\Services\Delivery\DigitalDeliveryService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\DTOs\PaymentInitResult;
use App\Services\Payments\DTOs\PaymentStatusResult;
use App\Services\Payments\DTOs\WebhookResult;
use App\Services\Settings\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class FKWalletService implements PaymentGatewayInterface
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DigitalDeliveryService $deliveryService,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $auditLogService,
        private readonly SettingsService $settings,
    ) {
    }

    public function mode(): string
    {
        $mode = (string) $this->settings->get('payments.fkwallet_mode', config('fkwallet.mode', 'fk_merchant'));

        return in_array($mode, ['fk_merchant', 'fkwallet_direct'], true) ? $mode : 'fk_merchant';
    }

    public function signFKWalletRequest(?string $rawJsonBody = null): string
    {
        $privateKey = (string) config('fkwallet.fkwallet.private_key', '');

        return hash('sha256', ($rawJsonBody ?? '') . $privateKey);
    }

    public function verifyFKWalletWebhookSignature(array $payload): bool
    {
        $provided = (string) ($payload['sign'] ?? '');
        $privateKey = (string) config('fkwallet.fkwallet.private_key', '');

        if ($provided === '' || $privateKey === '') {
            return false;
        }

        unset($payload['sign']);
        ksort($payload);

        $stringified = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $payload);
        $expected = hash('sha256', implode('|', $stringified) . $privateKey);

        return hash_equals(strtolower($expected), strtolower($provided));
    }

    public function signFreeKassaApiRequest(array $payload): string
    {
        $apiKey = (string) config('fkwallet.freekassa.api_key', '');
        unset($payload['signature']);
        ksort($payload);

        $stringified = array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $payload);

        return hash_hmac('sha256', implode('|', $stringified), $apiKey);
    }

    public function verifyFreeKassaWebhookSignature(array $payload): bool
    {
        $provided = (string) ($payload['SIGN'] ?? '');
        $secret2 = (string) config('fkwallet.freekassa.secret_word_2', '');
        $configuredShopId = (string) config('fkwallet.freekassa.shop_id', '');

        if ($provided === '' || $secret2 === '') {
            return false;
        }

        $merchantId = (string) ($payload['MERCHANT_ID'] ?? '');
        if ($configuredShopId !== '' && ! hash_equals($configuredShopId, $merchantId)) {
            return false;
        }

        $amount = (string) ($payload['AMOUNT'] ?? '');
        $orderId = (string) ($payload['MERCHANT_ORDER_ID'] ?? '');
        $expected = md5("{$merchantId}:{$amount}:{$secret2}:{$orderId}");

        return hash_equals(strtolower($expected), strtolower($provided));
    }

    public function buildFreeKassaSciUrl(Order $order): string
    {
        $shopId = (string) config('fkwallet.freekassa.shop_id', '');
        $secret1 = (string) config('fkwallet.freekassa.secret_word_1', '');
        $sciUrl = rtrim((string) config('fkwallet.freekassa.sci_url', 'https://pay.fk.money/'), '/') . '/';
        $amount = number_format((float) $order->total_usd, 2, '.', '');
        $currency = strtoupper($order->currency ?: 'USD');

        if ($shopId === '' || $secret1 === '') {
            throw new PaymentGatewayException('FreeKassa SCI credentials (shop_id / secret_word_1) are not configured.');
        }

        $sign = md5("{$shopId}:{$amount}:{$secret1}:{$currency}:{$order->order_number}");

        $params = [
            'm' => $shopId,
            'oa' => $amount,
            'currency' => $currency,
            'o' => $order->order_number,
            's' => $sign,
            'em' => $order->customer_email,
            'lang' => in_array($order->locale, ['ru', 'en'], true) ? $order->locale : 'en',
        ];

        $paymentSystemId = config('fkwallet.freekassa.payment_system_id');
        if (! empty($paymentSystemId)) {
            $params['i'] = $paymentSystemId;
        }

        return $sciUrl . '?' . http_build_query($params);
    }

    public function createPayment(Order $order, ?string $clientIp = null): PaymentInitResult
    {
        if ($order->status->isPaidState() || $order->status->isTerminal()) {
            throw new PaymentGatewayException("Order [{$order->order_number}] is already in status [{$order->status->value}].");
        }

        $mode = $this->mode();

        $existing = Payment::query()
            ->where('order_id', $order->id)
            ->where('provider', $mode)
            ->where('status', PaymentStatus::Pending->value)
            ->whereNotNull('payment_url')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest('id')
            ->first();

        if ($existing) {
            return new PaymentInitResult(
                payment: $existing,
                paymentUrl: (string) $existing->payment_url,
                provider: $mode,
                providerTransactionId: $existing->provider_transaction_id,
            );
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'provider' => $mode,
            'idempotency_key' => 'pay_' . $order->order_number . '_' . Str::lower(Str::random(10)),
            'amount_usd' => $order->total_usd,
            'currency' => $order->currency ?: 'USD',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(2),
            'is_demo' => (bool) $order->is_demo,
        ]);

        if ($mode === 'fk_merchant') {
            $init = $this->initFreeKassaMerchantPayment($order, $payment, $clientIp);
        } else {
            $init = $this->initFKWalletDirectPayment($order, $payment);
        }

        if ($order->status === OrderStatus::New) {
            $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::PendingPayment,
                comment: "Payment initiated via {$mode} (Payment #{$payment->id})",
                actorType: 'system',
            );
        } elseif ($order->status === OrderStatus::PaymentFailed) {
            $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::PendingPayment,
                comment: "Payment retried via {$mode} (Payment #{$payment->id})",
                actorType: 'system',
            );
        }

        return $init;
    }

    public function checkStatus(Payment $payment): PaymentStatusResult
    {
        $payment->loadMissing('order');
        $order = $payment->order;

        if ($payment->provider === 'fk_merchant') {
            $result = $this->checkFreeKassaOrderStatus($payment, $order);
        } else {
            $result = $this->checkFKWalletDirectStatus($payment, $order);
        }

        $this->logPaymentEvent(
            payment: $payment,
            order: $order,
            provider: $payment->provider,
            eventType: 'status_check',
            externalEventId: $result->providerTransactionId,
            payload: $result->raw,
            httpStatus: 200,
        );

        return $result;
    }

    public function syncPaymentStatus(Payment $payment): PaymentStatusResult
    {
        $result = $this->checkStatus($payment);

        if ($result->status === PaymentStatus::Paid) {
            $order = $payment->order()->firstOrFail();
            if ($result->amountUsd !== null && bccomp($result->amountUsd, (string) $order->total_usd, 2) < 0) {
                throw new PaymentGatewayException('Server status returned underpaid amount.');
            }

            $finalized = $this->finalizePaidOrder(
                order: $order,
                payment: $payment,
                externalTxId: $result->providerTransactionId,
                feeUsd: $result->feeUsd,
                rawPayload: $result->raw,
                eventType: 'status_sync_paid',
                sourceIp: null,
            );

            if ($finalized['transitioned']) {
                $this->notifications->notifyOrderPaid($finalized['order']);
                $this->deliveryService->fulfillOrder($finalized['order']);
            }
        }

        return $result;
    }

    public function getWalletBalance(): array
    {
        return $this->callFKWalletGet('balance');
    }

    public function getWalletHistory(array $query = []): array
    {
        return $this->callFKWalletGet('history', $query);
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $sourceIp = (string) $request->ip();
        $payload = $request->all();
        $provider = $this->detectWebhookProvider($payload);

        $event = $this->logPaymentEvent(
            payment: null,
            order: null,
            provider: $provider,
            eventType: 'webhook_received',
            externalEventId: $this->extractExternalTxId($payload),
            signatureValid: null,
            sourceIp: $sourceIp,
            headers: $this->scrubHeaders($request->headers->all()),
            payload: $payload,
        );

        if (config('fkwallet.verify_ip', true)) {
            $allowedIps = (array) config('fkwallet.allowed_ips', []);
            if ($allowedIps !== [] && ! in_array($sourceIp, $allowedIps, true)) {
                $event->update([
                    'event_type' => 'webhook_rejected',
                    'signature_valid' => false,
                    'http_status' => 403,
                    'error_message' => "Source IP [{$sourceIp}] is not in FKWallet/FreeKassa whitelist.",
                ]);

                return new WebhookResult(false, 403, 'Forbidden IP');
            }
        }

        $signatureValid = $provider === 'fk_merchant'
            ? $this->verifyFreeKassaWebhookSignature($payload)
            : $this->verifyFKWalletWebhookSignature($payload);

        if (! $signatureValid) {
            $event->update([
                'event_type' => 'webhook_rejected',
                'signature_valid' => false,
                'http_status' => 400,
                'error_message' => 'Invalid webhook cryptographic signature.',
            ]);

            return new WebhookResult(false, 400, 'Wrong sign');
        }

        $orderNumber = $provider === 'fk_merchant'
            ? (string) ($payload['MERCHANT_ORDER_ID'] ?? '')
            : (string) ($payload['order_id'] ?? '');

        if ($orderNumber === '') {
            $event->update([
                'event_type' => 'webhook_rejected',
                'signature_valid' => true,
                'http_status' => 400,
                'error_message' => 'Missing order identifier in webhook payload.',
            ]);

            return new WebhookResult(false, 400, 'Missing order_id');
        }

        $order = Order::query()->where('order_number', $orderNumber)->first();
        if (! $order) {
            $event->update([
                'event_type' => 'webhook_rejected',
                'signature_valid' => true,
                'http_status' => 404,
                'error_message' => "Order [{$orderNumber}] not found.",
            ]);

            return new WebhookResult(false, 404, 'Order not found');
        }

        // For FKWallet direct notifications, verify status === 1 (Done) if status is supplied
        if ($provider === 'fkwallet_direct' && array_key_exists('status', $payload) && (int) $payload['status'] !== 1) {
            $event->update([
                'order_id' => $order->id,
                'event_type' => 'webhook_non_final_status',
                'signature_valid' => true,
                'http_status' => 200,
                'error_message' => 'Non-completed FKWallet status: ' . $payload['status'],
            ]);

            return new WebhookResult(true, 200, 'YES', $order->id);
        }

        $paidAmount = $provider === 'fk_merchant'
            ? ($payload['AMOUNT'] ?? null)
            : ($payload['amount'] ?? null);

        if ($paidAmount !== null && bccomp(number_format((float) $paidAmount, 2, '.', ''), (string) $order->total_usd, 2) < 0) {
            $event->update([
                'order_id' => $order->id,
                'event_type' => 'webhook_rejected',
                'signature_valid' => true,
                'http_status' => 400,
                'error_message' => "Underpaid amount [{$paidAmount}] < expected [{$order->total_usd}].",
            ]);

            return new WebhookResult(false, 400, 'Invalid amount', $order->id);
        }

        $externalTxId = $this->extractExternalTxId($payload);
        $feeUsd = isset($payload['commission']) ? number_format((float) $payload['commission'], 2, '.', '') : null;

        $finalized = $this->finalizePaidOrder(
            order: $order,
            payment: null,
            externalTxId: $externalTxId,
            feeUsd: $feeUsd,
            rawPayload: $payload,
            eventType: 'webhook_verified',
            sourceIp: $sourceIp,
            provider: $provider,
        );

        $event->update([
            'order_id' => $finalized['order']->id,
            'payment_id' => $finalized['payment']->id,
            'signature_valid' => true,
            'event_type' => $finalized['transitioned'] ? 'webhook_verified' : 'duplicate_ignored',
            'http_status' => 200,
        ]);

        if ($finalized['transitioned']) {
            $this->notifications->notifyOrderPaid($finalized['order']);
            $this->deliveryService->fulfillOrder($finalized['order']);
        }

        return new WebhookResult(
            accepted: true,
            httpStatus: 200,
            responseBody: 'YES',
            orderId: $finalized['order']->id,
            paymentId: $finalized['payment']->id,
            wasDuplicate: ! $finalized['transitioned'],
        );
    }

    private function initFreeKassaMerchantPayment(Order $order, Payment $payment, ?string $clientIp): PaymentInitResult
    {
        $shopId = (string) config('fkwallet.freekassa.shop_id', '');
        $apiKey = (string) config('fkwallet.freekassa.api_key', '');
        $secret1 = (string) config('fkwallet.freekassa.secret_word_1', '');
        $paymentSystemId = config('fkwallet.freekassa.payment_system_id');
        $useSciCheckout = (bool) config('fkwallet.freekassa.use_sci_checkout', false);
        $apiBase = rtrim((string) config('fkwallet.freekassa.api_base_url', 'https://api.fk.life/v1'), '/');

        if ($shopId !== '' && $apiKey !== '' && ! $useSciCheckout) {
            $payload = [
                'shopId' => (int) $shopId,
                'nonce' => time() . random_int(100, 999),
                'paymentId' => $order->order_number,
                'amount' => (float) number_format((float) $order->total_usd, 2, '.', ''),
                'currency' => strtoupper($order->currency ?: 'USD'),
                'email' => $order->customer_email,
                'ip' => $clientIp ?: '127.0.0.1',
            ];

            if (! empty($paymentSystemId)) {
                $payload['i'] = (int) $paymentSystemId;
            }

            $payload['signature'] = $this->signFreeKassaApiRequest($payload);

            $this->logPaymentEvent(
                payment: $payment,
                order: $order,
                provider: 'fk_merchant',
                eventType: 'create_request',
                payload: collect($payload)->except('signature')->all(),
            );

            try {
                $response = Http::timeout((int) config('fkwallet.timeout_seconds', 15))
                    ->acceptJson()
                    ->post("{$apiBase}/orders/create", $payload);

                $json = $response->json() ?? [];

                $this->logPaymentEvent(
                    payment: $payment,
                    order: $order,
                    provider: 'fk_merchant',
                    eventType: 'create_response',
                    externalEventId: isset($json['orderId']) ? (string) $json['orderId'] : null,
                    payload: $json,
                    httpStatus: $response->status(),
                );

                $payUrl = $json['location'] ?? $json['pay_url'] ?? $json['url'] ?? null;
                $providerTxId = isset($json['orderId']) ? (string) $json['orderId'] : (isset($json['id']) ? (string) $json['id'] : null);

                if ($response->successful() && is_string($payUrl) && $payUrl !== '') {
                    $payment->update([
                        'payment_url' => $payUrl,
                        'provider_transaction_id' => $providerTxId,
                        'raw_response' => $json,
                    ]);

                    if ($providerTxId) {
                        $order->update(['fkwallet_payment_id' => $providerTxId]);
                    }

                    return new PaymentInitResult($payment->fresh(), $payUrl, 'fk_merchant', $providerTxId);
                }

                if (empty($paymentSystemId) && $secret1 !== '') {
                    // Graceful fallback to universal SCI checkout when no fixed payment system ID is configured
                } else {
                    throw new PaymentGatewayException('FK Merchant API error: ' . ($json['message'] ?? $response->body()));
                }
            } catch (Throwable $e) {
                if ($e instanceof PaymentGatewayException) {
                    throw $e;
                }

                throw new PaymentGatewayException('Failed to connect to FK Merchant API: ' . $e->getMessage(), 0, $e);
            }
        }

        $sciUrl = $this->buildFreeKassaSciUrl($order);
        $payment->update([
            'payment_url' => $sciUrl,
            'raw_response' => ['mode' => 'sci_redirect'],
        ]);

        return new PaymentInitResult($payment->fresh(), $sciUrl, 'fk_merchant');
    }

    private function initFKWalletDirectPayment(Order $order, Payment $payment): PaymentInitResult
    {
        $publicKey = (string) config('fkwallet.fkwallet.public_key', '');
        $privateKey = (string) config('fkwallet.fkwallet.private_key', '');

        if ($publicKey === '' || $privateKey === '') {
            throw new PaymentGatewayException('FKWallet direct credentials (public_key / private_key) are not configured.');
        }

        $lookupUrl = route('store.order-lookup', ['locale' => $order->locale ?: 'en']);
        $payment->update([
            'payment_url' => $lookupUrl,
            'raw_response' => [
                'mode' => 'fkwallet_direct',
                'wallet_account' => config('fkwallet.fkwallet.account', ''),
                'reference' => $order->order_number,
            ],
        ]);

        return new PaymentInitResult($payment->fresh(), $lookupUrl, 'fkwallet_direct');
    }

    private function checkFreeKassaOrderStatus(Payment $payment, Order $order): PaymentStatusResult
    {
        $shopId = (string) config('fkwallet.freekassa.shop_id', '');
        $apiKey = (string) config('fkwallet.freekassa.api_key', '');
        $apiBase = rtrim((string) config('fkwallet.freekassa.api_base_url', 'https://api.fk.life/v1'), '/');

        if ($shopId === '' || $apiKey === '') {
            throw new PaymentGatewayException('FreeKassa API credentials are not configured for status check.');
        }

        $payload = [
            'shopId' => (int) $shopId,
            'nonce' => time() . random_int(100, 999),
            'paymentId' => $order->order_number,
        ];
        $payload['signature'] = $this->signFreeKassaApiRequest($payload);

        $response = Http::timeout((int) config('fkwallet.timeout_seconds', 15))
            ->acceptJson()
            ->post("{$apiBase}/orders", $payload);

        if (! $response->successful()) {
            throw new PaymentGatewayException('FreeKassa status check failed: HTTP ' . $response->status());
        }

        $json = $response->json() ?? [];
        $ordersList = $json['orders'] ?? [$json];
        $matched = collect($ordersList)->first(function ($row) use ($order) {
            return is_array($row) && (($row['merchant_order_id'] ?? $row['paymentId'] ?? null) === $order->order_number);
        }) ?? ($ordersList[0] ?? $json);

        $rawStatus = (int) ($matched['status'] ?? 0);
        $mapped = match ($rawStatus) {
            1 => PaymentStatus::Paid,
            6 => PaymentStatus::Refunded,
            8 => PaymentStatus::Failed,
            9 => PaymentStatus::Cancelled,
            default => PaymentStatus::Pending,
        };

        return new PaymentStatusResult(
            status: $mapped,
            providerTransactionId: isset($matched['fk_order_id'])
                ? (string) $matched['fk_order_id']
                : (isset($matched['id']) ? (string) $matched['id'] : $payment->provider_transaction_id),
            amountUsd: isset($matched['amount']) ? number_format((float) $matched['amount'], 2, '.', '') : null,
            feeUsd: isset($matched['commission']) ? number_format((float) $matched['commission'], 2, '.', '') : null,
            raw: is_array($matched) ? $matched : $json,
        );
    }

    private function checkFKWalletDirectStatus(Payment $payment, Order $order): PaymentStatusResult
    {
        $history = $this->getWalletHistory();
        $records = $history['data'] ?? $history['history'] ?? $history;

        if (! is_array($records)) {
            return new PaymentStatusResult(PaymentStatus::Pending, $payment->provider_transaction_id, raw: (array) $history);
        }

        foreach ($records as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $matchesOrder = ($entry['order_id'] ?? null) === $order->order_number
                || ($payment->provider_transaction_id && (string) ($entry['id'] ?? '') === (string) $payment->provider_transaction_id);

            if (! $matchesOrder) {
                continue;
            }

            $rawStatus = (int) ($entry['status'] ?? 0);
            $mapped = match ($rawStatus) {
                1 => PaymentStatus::Paid,
                8, 10 => PaymentStatus::Failed,
                9 => PaymentStatus::Cancelled,
                default => PaymentStatus::Pending,
            };

            return new PaymentStatusResult(
                status: $mapped,
                providerTransactionId: isset($entry['id']) ? (string) $entry['id'] : $payment->provider_transaction_id,
                amountUsd: isset($entry['amount']) ? number_format((float) $entry['amount'], 2, '.', '') : null,
                feeUsd: isset($entry['fee']) ? number_format((float) $entry['fee'], 2, '.', '') : null,
                raw: $entry,
            );
        }

        return new PaymentStatusResult(PaymentStatus::Pending, $payment->provider_transaction_id, raw: $history);
    }

    private function callFKWalletGet(string $endpoint, array $query = []): array
    {
        $publicKey = (string) config('fkwallet.fkwallet.public_key', '');
        $privateKey = (string) config('fkwallet.fkwallet.private_key', '');
        $baseUrl = rtrim((string) config('fkwallet.fkwallet.base_url', 'https://api.fkwallet.io/v1'), '/');

        if ($publicKey === '' || $privateKey === '') {
            throw new PaymentGatewayException('FKWallet API keys are not configured.');
        }

        $sign = $this->signFKWalletRequest(null);
        $url = "{$baseUrl}/{$publicKey}/" . ltrim($endpoint, '/');

        $response = Http::timeout((int) config('fkwallet.timeout_seconds', 15))
            ->withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => "Bearer {$sign}",
            ])
            ->get($url, $query);

        if (! $response->successful()) {
            throw new PaymentGatewayException("FKWallet GET /{$endpoint} failed with HTTP {$response->status()}.");
        }

        return $response->json() ?? [];
    }

    /**
     * @return array{order: Order, payment: Payment, transitioned: bool}
     */
    private function finalizePaidOrder(
        Order $order,
        ?Payment $payment,
        ?string $externalTxId,
        ?string $feeUsd,
        array $rawPayload,
        string $eventType,
        ?string $sourceIp,
        string $provider = 'fk_merchant',
    ): array {
        return DB::transaction(function () use ($order, $payment, $externalTxId, $feeUsd, $rawPayload, $provider): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            $lockedPayment = $payment
                ? Payment::query()->lockForUpdate()->findOrFail($payment->id)
                : Payment::query()
                    ->where('order_id', $lockedOrder->id)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

            if (! $lockedPayment) {
                $lockedPayment = Payment::create([
                    'order_id' => $lockedOrder->id,
                    'provider' => $provider,
                    'idempotency_key' => 'wh_' . $lockedOrder->order_number . '_' . Str::lower(Str::random(8)),
                    'amount_usd' => $lockedOrder->total_usd,
                    'currency' => $lockedOrder->currency ?: 'USD',
                    'status' => PaymentStatus::Pending,
                    'is_demo' => (bool) $lockedOrder->is_demo,
                ]);
            }

            if ($lockedPayment->status === PaymentStatus::Paid || $lockedOrder->status->isPaidState()) {
                return [
                    'order' => $lockedOrder,
                    'payment' => $lockedPayment,
                    'transitioned' => false,
                ];
            }

            if ($externalTxId !== null) {
                $duplicateTx = Payment::query()
                    ->where('provider_transaction_id', $externalTxId)
                    ->where('id', '!=', $lockedPayment->id)
                    ->exists();

                if ($duplicateTx) {
                    return [
                        'order' => $lockedOrder,
                        'payment' => $lockedPayment,
                        'transitioned' => false,
                    ];
                }
            }

            $lockedPayment->update([
                'provider_transaction_id' => $externalTxId ?: $lockedPayment->provider_transaction_id,
                'fee_usd' => $feeUsd ?? $lockedPayment->fee_usd,
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'raw_response' => $rawPayload,
            ]);

            if ($externalTxId !== null) {
                $lockedOrder->update(['fkwallet_payment_id' => $externalTxId]);
            }

            if ($lockedOrder->status === OrderStatus::New) {
                $lockedOrder = $this->orderService->transitionStatus(
                    order: $lockedOrder,
                    toStatus: OrderStatus::PendingPayment,
                    comment: 'Auto-advancing order on server payment confirmation',
                    actorType: 'webhook',
                );
            } elseif ($lockedOrder->status === OrderStatus::PaymentFailed) {
                $lockedOrder = $this->orderService->transitionStatus(
                    order: $lockedOrder,
                    toStatus: OrderStatus::PendingPayment,
                    comment: 'Payment recovered via verified webhook',
                    actorType: 'webhook',
                );
            }

            $paidOrder = $this->orderService->transitionStatus(
                order: $lockedOrder,
                toStatus: OrderStatus::Paid,
                comment: "Verified payment ({$provider}, tx: " . ($externalTxId ?: 'n/a') . ')',
                actorType: 'webhook',
            );

            $this->auditLogService->log(
                action: 'payment.verified',
                auditable: $lockedPayment,
                newValues: [
                    'order_number' => $paidOrder->order_number,
                    'provider' => $provider,
                    'provider_transaction_id' => $externalTxId,
                    'amount_usd' => $lockedPayment->amount_usd,
                ],
                actorType: 'webhook',
            );

            return [
                'order' => $paidOrder,
                'payment' => $lockedPayment->fresh(),
                'transitioned' => true,
            ];
        });
    }

    private function detectWebhookProvider(array $payload): string
    {
        if (isset($payload['MERCHANT_ORDER_ID']) || isset($payload['SIGN'])) {
            return 'fk_merchant';
        }

        return 'fkwallet_direct';
    }

    private function extractExternalTxId(array $payload): ?string
    {
        $raw = $payload['intid'] ?? $payload['id'] ?? $payload['transaction_id'] ?? null;

        return $raw !== null && (string) $raw !== '' ? (string) $raw : null;
    }

    private function logPaymentEvent(
        ?Payment $payment,
        ?Order $order,
        string $provider,
        string $eventType,
        ?string $externalEventId = null,
        ?bool $signatureValid = null,
        ?string $sourceIp = null,
        array $headers = [],
        array $payload = [],
        ?int $httpStatus = null,
        ?string $errorMessage = null,
    ): PaymentEvent {
        return PaymentEvent::create([
            'payment_id' => $payment?->id,
            'order_id' => $order?->id,
            'provider' => $provider,
            'event_type' => $eventType,
            'external_event_id' => $externalEventId,
            'signature_valid' => $signatureValid,
            'source_ip' => $sourceIp,
            'headers' => $headers !== [] ? $headers : null,
            'payload' => $payload !== [] ? $payload : null,
            'http_status' => $httpStatus,
            'error_message' => $errorMessage,
            'created_at' => now(),
        ]);
    }

    private function scrubHeaders(array $headers): array
    {
        $blocked = ['authorization', 'cookie', 'x-api-key'];
        $clean = [];

        foreach ($headers as $key => $value) {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                $clean[$key] = ['[REDACTED]'];
                continue;
            }
            $clean[$key] = $value;
        }

        return $clean;
    }
}
