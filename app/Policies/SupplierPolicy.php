<?php

namespace App\Policies;

class SupplierPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'suppliers';
    }
}
