<?php

namespace App\Services\Payments\DTOs;

use App\Models\Payment;

readonly class PaymentInitResult
{
    public function __construct(
        public Payment $payment,
        public string $paymentUrl,
        public string $provider,
        public ?string $providerTransactionId = null,
    ) {
    }
}
