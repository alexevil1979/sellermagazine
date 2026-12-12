<?php

namespace App\Services\Payments\DTOs;

readonly class WebhookResult
{
    public function __construct(
        public bool $accepted,
        public int $httpStatus,
        public string $responseBody,
        public ?int $orderId = null,
        public ?int $paymentId = null,
        public bool $wasDuplicate = false,
    ) {
    }
}
