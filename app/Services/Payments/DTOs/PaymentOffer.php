<?php

namespace App\Services\Payments\DTOs;

final class PaymentOffer
{
    public function __construct(
        public readonly string $code,
        public readonly string $label,
        public readonly string $gatewayCode,
        public readonly float $minAmountUsd = 0.0,
        public readonly float $extraCommissionPercent = 0.0,
        public readonly ?string $direction = null,
    ) {
    }

    /**
     * @return array{code: string, label: string, gateway_code: string, min_amount_usd: float, extra_commission_percent: float, direction: ?string}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
            'gateway_code' => $this->gatewayCode,
            'min_amount_usd' => $this->minAmountUsd,
            'extra_commission_percent' => $this->extraCommissionPercent,
            'direction' => $this->direction,
        ];
    }
}
