<?php

namespace App\Policies;

class CategoryPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'categories';
    }
}
