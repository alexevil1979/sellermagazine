<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\PaymentGateway;
use App\Services\Orders\OrderService;
use App\Services\Payments\Contracts\ModularGatewayDriverInterface;
use App\Services\Payments\DTOs\PaymentInitResult;
use App\Services\Payments\DTOs\PaymentOffer;
use App\Services\Payments\DTOs\PaymentStatusResult;
use App\Services\Payments\DTOs\WebhookResult;
use App\Services\Payments\Support\BetaTransferDirections;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

class PaymentGatewayManager
{
    public function __construct(
        private readonly PaymentCurrencyConverter $currencyConverter,
        private readonly OrderService $orderService,
        private readonly OrderPaymentFinalizer $finalizer,
        private readonly FKWalletService $fkWalletService,
    ) {
    }

    /**
     * @return list<PaymentOffer>
     */
    public function availableOffers(float $amountUsd, ?string $locale = null): array
    {
        $amountUsd = round(max(0.0, $amountUsd), 2);
        $amountRub = $this->currencyConverter->usdToRub($amountUsd);

        $gateways = PaymentGateway::query()
            ->enabled()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $offers = [];
        foreach ($gateways as $gateway) {
            $minUsd = (float) $gateway->min_amount_usd;
            if ($amountUsd > 0 && $minUsd > $amountUsd) {
                continue;
            }

            if ($gateway->code === BetaTransferDirections::GATEWAY_CODE) {
                $rows = BetaTransferDirections::enabledRowsForAmountRub($gateway, $amountUsd > 0 ? $amountRub : PHP_FLOAT_MAX);
                foreach ($rows as $row) {
                    $direction = (string) $row['code'];
                    $offers[] = new PaymentOffer(
                        code: BetaTransferDirections::offerCode($direction),
                        label: (string) $row['client_label'],
                        gatewayCode: BetaTransferDirections::GATEWAY_CODE,
                        minAmountUsd: round(max($minUsd, (float) $row['min_rub'] / max(0.0001, $this->currencyConverter->usdToRubRate())), 2),
                        extraCommissionPercent: (float) $gateway->extra_commission_percent,
                        direction: $direction,
                    );
                }

                continue;
            }

            $offers[] = new PaymentOffer(
                code: $gateway->code,
                label: $gateway->name,
                gatewayCode: $gateway->code,
                minAmountUsd: $minUsd,
                extraCommissionPercent: (float) $gateway->extra_commission_percent,
            );
        }

        return $offers;
    }

    /**
     * @return array{gateway: PaymentGateway, offer_code: string, direction: ?string}
     */
    public function resolveOffer(?string $offerCode, float $amountUsd): array
    {
        $requested = trim((string) $offerCode);
        if ($requested === '') {
            $offers = $this->availableOffers($amountUsd);
            if ($offers === []) {
                // Backwards compatibility if table has no enabled gateways (e.g. legacy test)
                $fallback = PaymentGateway::query()->where('code', 'fk_merchant')->first();
                if ($fallback && $fallback->enabled) {
                    return ['gateway' => $fallback, 'offer_code' => 'fk_merchant', 'direction' => null];
                }
                throw new PaymentGatewayException('No active payment gateways are currently available.');
            }
            $requested = $offers[0]->code;
        }

        $bt = BetaTransferDirections::parseOfferCode($requested);
        if ($bt !== null) {
            $gateway = PaymentGateway::query()->where('code', BetaTransferDirections::GATEWAY_CODE)->enabled()->first();
            if (! $gateway) {
                throw new PaymentGatewayException('Selected payment gateway is unavailable.');
            }
            $row = BetaTransferDirections::findRow($gateway, $bt['direction']);
            if (! $row || ! (bool) ($row['enabled'] ?? false)) {
                throw new PaymentGatewayException('Selected payment direction is disabled.');
            }
            $amountRub = $this->currencyConverter->usdToRub($amountUsd);
            if ((float) ($row['min_rub'] ?? 0) > $amountRub) {
                throw new PaymentGatewayException('Order amount is below minimum for this payment method.');
            }

            return [
                'gateway' => $gateway,
                'offer_code' => $requested,
                'direction' => (string) $row['code'],
            ];
        }

        $gateway = PaymentGateway::query()->where('code', strtolower($requested))->enabled()->first();
        if (! $gateway) {
            throw new PaymentGatewayException("Payment gateway [{$requested}] is not available or disabled.");
        }

        if ((float) $gateway->min_amount_usd > round($amountUsd, 2)) {
            throw new PaymentGatewayException("Order amount is below minimum (\${$gateway->min_amount_usd}) for {$gateway->name}.");
        }

        return [
            'gateway' => $gateway,
            'offer_code' => $gateway->code,
            'direction' => null,
        ];
    }

    public function driver(PaymentGateway $gateway): ModularGatewayDriverInterface
    {
        $class = config("payments.map.{$gateway->code}");
        if (! is_string($class) || ! class_exists($class)) {
            throw new PaymentGatewayException("No driver registered for payment gateway [{$gateway->code}].");
        }

        return app($class, [
            'gateway' => $gateway,
            'currencyConverter' => $this->currencyConverter,
        ]);
    }

    public function createPayment(Order $order, ?string $offerCode = null, ?string $clientIp = null): PaymentInitResult
    {
        if ($order->status->isPaidState() || $order->status->isTerminal()) {
            throw new PaymentGatewayException("Order [{$order->order_number}] is already in status [{$order->status->value}].");
        }

        $resolved = $this->resolveOffer($offerCode, (float) $order->total_usd);
        $gateway = $resolved['gateway'];
        $providerKey = $resolved['offer_code'];

        // Preserve exact fk_merchant / fkwallet_direct behavior when fk_merchant is chosen
        if ($gateway->code === 'fk_merchant') {
            return $this->fkWalletService->createPayment($order, $clientIp);
        }

        $existing = Payment::query()
            ->where('order_id', $order->id)
            ->where('provider', $providerKey)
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
                provider: $existing->provider,
                providerTransactionId: $existing->provider_transaction_id,
            );
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'provider' => $providerKey,
            'idempotency_key' => 'pay_' . $order->order_number . '_' . Str::lower(Str::random(10)),
            'amount_usd' => $gateway->chargeUsdFor((float) $order->total_usd),
            'currency' => $order->currency ?: 'USD',
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours(2),
            'is_demo' => (bool) $order->is_demo,
        ]);

        $driver = $this->driver($gateway);
        $result = $driver->createPayment($order, $payment, $clientIp, [
            'direction' => $resolved['direction'],
            'offer_code' => $providerKey,
        ]);

        $payment->update([
            'payment_url' => $result['payment_url'],
            'provider_transaction_id' => $result['provider_transaction_id'] ?? null,
            'raw_response' => $result['raw'] ?? null,
        ]);

        if (! empty($result['provider_transaction_id'])) {
            $order->update(['fkwallet_payment_id' => (string) $result['provider_transaction_id']]);
        }

        if ($order->status === OrderStatus::New) {
            $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::PendingPayment,
                comment: "Payment initiated via {$providerKey} (Payment #{$payment->id})",
                actorType: 'system',
            );
        } elseif ($order->status === OrderStatus::PaymentFailed) {
            $this->orderService->transitionStatus(
                order: $order,
                toStatus: OrderStatus::PendingPayment,
                comment: "Payment retried via {$providerKey} (Payment #{$payment->id})",
                actorType: 'system',
            );
        }

        return new PaymentInitResult(
            payment: $payment->fresh(),
            paymentUrl: $result['payment_url'],
            provider: $providerKey,
            providerTransactionId: $result['provider_transaction_id'] ?? null,
        );
    }

    public function handleWebhook(string $gatewaySlug, Request $request): WebhookResult
    {
        $slug = strtolower(trim($gatewaySlug));
        $candidatesCodes = (array) config("payments.families.{$slug}", [$slug]);

        $gateways = PaymentGateway::query()
            ->whereIn('code', $candidatesCodes)
            ->enabled()
            ->orderBy('sort_order')
            ->get();

        $event = PaymentEvent::create([
            'provider' => $slug,
            'event_type' => 'webhook_received',
            'source_ip' => (string) $request->ip(),
            'headers' => $this->scrubHeaders($request->headers->all()),
            'payload' => $request->all() ?: (json_decode((string) $request->getContent(), true) ?: null),
            'created_at' => now(),
        ]);

        if ($gateways->isEmpty()) {
            $event->update([
                'event_type' => 'webhook_rejected',
                'signature_valid' => false,
                'http_status' => 503,
                'error_message' => "No enabled payment gateway found for [{$slug}].",
            ]);

            return new WebhookResult(false, 503, 'Gateway unavailable');
        }

        $verifiedDriver = null;
        $verifiedGateway = null;

        foreach ($gateways as $candidate) {
            try {
                $driver = $this->driver($candidate);
                if ($driver->verifyWebhook($request)) {
                    $verifiedDriver = $driver;
                    $verifiedGateway = $candidate;
                    break;
                }
            } catch (Throwable) {
                continue;
            }
        }

        if (! $verifiedDriver || ! $verifiedGateway) {
            $event->update([
                'event_type' => 'webhook_rejected',
                'signature_valid' => false,
                'http_status' => 400,
                'error_message' => "Invalid webhook signature for [{$slug}].",
            ]);

            return new WebhookResult(false, 400, 'Invalid signature');
        }

        $parsed = $verifiedDriver->parseWebhook($request);
        $ack = $verifiedDriver->webhookAckBody();

        if (! ($parsed['paid'] ?? false)) {
            $event->update([
                'provider' => $verifiedGateway->code,
                'event_type' => 'webhook_non_final_status',
                'signature_valid' => true,
                'http_status' => 200,
            ]);

            return new WebhookResult(true, 200, $ack);
        }

        $payment = ! empty($parsed['payment_id']) ? Payment::query()->with('order')->find((int) $parsed['payment_id']) : null;
        $order = $payment?->order;
        if (! $order && ! empty($parsed['order_number'])) {
            $order = Order::query()->where('order_number', (string) $parsed['order_number'])->first();
        }
        if (! $order && ! empty($parsed['external_tx_id'])) {
            $payment = Payment::query()->with('order')->where('provider_transaction_id', (string) $parsed['external_tx_id'])->first();
            $order = $payment?->order;
        }

        if (! $order) {
            $event->update([
                'provider' => $verifiedGateway->code,
                'event_type' => 'webhook_rejected',
                'signature_valid' => true,
                'http_status' => 404,
                'error_message' => 'Order not found for webhook payload.',
            ]);

            return new WebhookResult(false, 404, 'Order not found');
        }

        if (! empty($parsed['amount_usd']) && bccomp((string) $parsed['amount_usd'], (string) $order->total_usd, 2) < 0) {
            $event->update([
                'order_id' => $order->id,
                'provider' => $verifiedGateway->code,
                'event_type' => 'webhook_rejected',
                'signature_valid' => true,
                'http_status' => 400,
                'error_message' => "Underpaid amount [{$parsed['amount_usd']}] < expected [{$order->total_usd}].",
            ]);

            return new WebhookResult(false, 400, 'Invalid amount', $order->id);
        }

        $finalized = $this->finalizer->finalizeAndFulfill(
            order: $order,
            payment: $payment,
            externalTxId: $parsed['external_tx_id'] ?? null,
            feeUsd: $parsed['fee_usd'] ?? null,
            rawPayload: is_array($parsed['raw'] ?? null) ? $parsed['raw'] : [],
            provider: $verifiedGateway->code,
            actorType: 'webhook',
        );

        $event->update([
            'order_id' => $finalized['order']->id,
            'payment_id' => $finalized['payment']->id,
            'provider' => $verifiedGateway->code,
            'external_event_id' => $parsed['external_tx_id'] ?? null,
            'signature_valid' => true,
            'event_type' => $finalized['transitioned'] ? 'webhook_verified' : 'duplicate_ignored',
            'http_status' => 200,
        ]);

        return new WebhookResult(
            accepted: true,
            httpStatus: 200,
            responseBody: $ack,
            orderId: $finalized['order']->id,
            paymentId: $finalized['payment']->id,
            wasDuplicate: ! $finalized['transitioned'],
        );
    }

    public function syncPaymentStatus(Payment $payment): PaymentStatusResult
    {
        if (in_array($payment->provider, ['fk_merchant', 'fkwallet_direct'], true)) {
            return $this->fkWalletService->syncPaymentStatus($payment);
        }

        $baseCode = BetaTransferDirections::parseOfferCode($payment->provider)['gateway'] ?? $payment->provider;
        $gateway = PaymentGateway::query()->where('code', $baseCode)->first();
        if (! $gateway) {
            return new PaymentStatusResult($payment->status, $payment->provider_transaction_id);
        }

        $result = $this->driver($gateway)->checkStatus($payment);
        if (! $result) {
            return new PaymentStatusResult($payment->status, $payment->provider_transaction_id);
        }

        if ($result->status === PaymentStatus::Paid) {
            $order = $payment->order()->firstOrFail();
            $this->finalizer->finalizeAndFulfill(
                order: $order,
                payment: $payment,
                externalTxId: $result->providerTransactionId,
                feeUsd: $result->feeUsd,
                rawPayload: $result->raw,
                provider: $payment->provider,
                actorType: 'system',
            );
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $headers
     * @return array<string, mixed>
     */
    private function scrubHeaders(array $headers): array
    {
        $blocked = ['authorization', 'cookie', 'x-api-key', 'x-secret', 'x-fp-api-token', 'x-merchantid'];
        $clean = [];
        foreach ($headers as $key => $value) {
            $clean[$key] = in_array(strtolower((string) $key), $blocked, true) ? ['[REDACTED]'] : $value;
        }

        return $clean;
    }
}
