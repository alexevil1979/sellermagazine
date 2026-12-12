<?php

namespace App\Policies;

use App\Models\DigitalInventory;
use App\Models\User;

class DigitalInventoryPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'digital_inventory';
    }

    public function revealCode(User $user, DigitalInventory $item): bool
    {
        return $user->hasPermission('digital_inventory.reveal');
    }
}
