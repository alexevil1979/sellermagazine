<?php

namespace App\Services\Payments;

use App\Models\PaymentGateway;
use App\Services\Settings\SettingsService;

class PaymentCurrencyConverter
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    public function usdToRubRate(): float
    {
        try {
            $raw = (string) $this->settings->get('catalog.fkwallet_usd_rate', '');
            $rate = (float) $raw;
            if ($rate > 1.0 && $rate < 1000.0) {
                return $rate;
            }
        } catch (\Throwable) {
            // Fall back to config default
        }

        $fallback = (float) config('payments.default_usd_rub_rate', 90.0);

        return $fallback > 1.0 ? $fallback : 90.0;
    }

    public function rubPerUah(): float
    {
        $rate = (float) config('payments.default_rub_per_uah', 2.15);

        return $rate > 0.1 ? $rate : 2.15;
    }

    public function usdToRub(float $amountUsd): float
    {
        return round(max(0.0, $amountUsd) * $this->usdToRubRate(), 2);
    }

    public function applyCommission(float $baseUsd, PaymentGateway $gateway): float
    {
        return $gateway->chargeUsdFor($baseUsd);
    }
}
