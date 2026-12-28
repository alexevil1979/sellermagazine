<?php

namespace App\Policies;

class PaymentGatewayPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'payment_gateways';
    }
}
