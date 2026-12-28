<?php

namespace App\Services\Payments\Drivers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentGateway;
use App\Services\Payments\Contracts\ModularGatewayDriverInterface;
use App\Services\Payments\DTOs\PaymentStatusResult;
use App\Services\Payments\PaymentCurrencyConverter;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

abstract class AbstractGatewayDriver implements ModularGatewayDriverInterface
{
    public function __construct(
        protected readonly PaymentGateway $gateway,
        protected readonly PaymentCurrencyConverter $currencyConverter,
    ) {
    }

    public function code(): string
    {
        return strtolower(trim((string) $this->gateway->code));
    }

    public function checkStatus(Payment $payment): ?PaymentStatusResult
    {
        return null;
    }

    public function webhookAckBody(): string
    {
        return 'OK';
    }

    protected function cfg(string $key, mixed $default = null): mixed
    {
        return $this->gateway->cfg($key, $default);
    }

    protected function isTestMode(): bool
    {
        return (bool) $this->gateway->test_mode;
    }

    protected function timeoutSeconds(): int
    {
        $raw = (int) $this->cfg('api_timeout_sec', config('payments.timeout_seconds', 25));

        return max(5, min(60, $raw));
    }

    protected function chargeUsd(Order $order): float
    {
        return $this->currencyConverter->applyCommission((float) $order->total_usd, $this->gateway);
    }

    protected function chargeRub(Order $order): float
    {
        return $this->currencyConverter->usdToRub($this->chargeUsd($order));
    }

    protected function webhookUrl(?string $slug = null): string
    {
        $target = $slug ?: $this->gateway->webhookSlug();

        return url('/api/v1/webhooks/payments/' . $target);
    }

    protected function returnUrl(Order $order, string $result = 'success'): string
    {
        $locale = in_array($order->locale, ['en', 'ru', 'zh', 'tr', 'fa', 'ar'], true)
            ? $order->locale
            : 'en';

        return route('store.payment.return', [
            'locale' => $locale,
            'result' => $result === 'fail' ? 'fail' : 'success',
        ]) . '?' . http_build_query(['order_id' => $order->order_number]);
    }

    protected function resolvePayerIp(?string $clientIp = null): string
    {
        if (is_string($clientIp) && $clientIp !== '' && filter_var($clientIp, FILTER_VALIDATE_IP) && ! in_array($clientIp, ['127.0.0.1', '::1'], true)) {
            return $clientIp;
        }

        $req = request();
        if ($req) {
            foreach (['CF-Connecting-IP', 'X-Real-IP'] as $header) {
                $candidate = trim((string) $req->header($header, ''));
                if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP)) {
                    return $candidate;
                }
            }
            $forwarded = trim((string) $req->header('X-Forwarded-For', ''));
            if ($forwarded !== '') {
                $first = trim(explode(',', $forwarded)[0]);
                if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP)) {
                    return $first;
                }
            }
            $ip = (string) ($req->ip() ?? '');
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) && ! in_array($ip, ['127.0.0.1', '::1'], true)) {
                return $ip;
            }
        }

        $fallback = trim((string) $this->cfg('fallback_ip', ''));
        if ($fallback !== '' && filter_var($fallback, FILTER_VALIDATE_IP)) {
            return $fallback;
        }

        return '8.8.8.8';
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @param  list<string>  $keys
     */
    protected function extractFirstString(?array $data, array $keys): ?string
    {
        if (! is_array($data)) {
            return null;
        }

        foreach ($keys as $key) {
            $value = Arr::get($data, $key);
            if (is_scalar($value)) {
                $str = trim((string) $value);
                if ($str !== '') {
                    return $str;
                }
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeRequestData(Request $request): array
    {
        $raw = (string) $request->getContent();
        if ($raw !== '') {
            $json = json_decode($raw, true);
            if (is_array($json) && $json !== []) {
                return $json;
            }
        }

        return $request->all();
    }

    protected function resolveOrderNumberFromPaymentId(mixed $raw): ?string
    {
        if (is_numeric($raw) && (int) $raw > 0) {
            $payment = Payment::query()->with('order')->find((int) $raw);

            return $payment?->order?->order_number;
        }

        if (is_string($raw)) {
            $trimmed = trim($raw);
            if (preg_match('/^ORD-/i', $trimmed)) {
                return strtoupper($trimmed);
            }
            if (preg_match('/^P(\d+)$/i', $trimmed, $m)) {
                $payment = Payment::query()->with('order')->find((int) $m[1]);

                return $payment?->order?->order_number;
            }
        }

        return null;
    }
}
