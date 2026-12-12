<?php

namespace App\Policies;

use App\Models\Refund;
use App\Models\User;

class RefundPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'refunds';
    }

    public function update(User $user, mixed $model): bool
    {
        return $user->hasPermission('refunds.approve');
    }

    public function delete(User $user, mixed $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function approve(User $user, Refund $refund): bool
    {
        return $user->hasPermission('refunds.approve');
    }
}
