<?php

namespace App\Policies;

class SupplierPurchasePolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'supplier_purchases';
    }
}
