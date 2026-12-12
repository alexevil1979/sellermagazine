<?php

namespace App\Services\Payments\DTOs;

use App\Enums\PaymentStatus;

readonly class PaymentStatusResult
{
    public function __construct(
        public PaymentStatus $status,
        public ?string $providerTransactionId = null,
        public ?string $amountUsd = null,
        public ?string $feeUsd = null,
        public array $raw = [],
    ) {
    }
}
