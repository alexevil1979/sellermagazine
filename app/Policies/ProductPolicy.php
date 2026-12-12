<?php

namespace App\Policies;

class ProductPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'products';
    }
}
