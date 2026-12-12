<?php

namespace App\Policies;

class SettingPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'settings';
    }
}
