<?php

namespace App\Policies;

class CustomerPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'customers';
    }
}
