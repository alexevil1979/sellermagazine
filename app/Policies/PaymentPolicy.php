<?php

namespace App\Policies;

use App\Models\User;

class PaymentPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'payments';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, mixed $model): bool
    {
        return false;
    }

    public function delete(User $user, mixed $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
