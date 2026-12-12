<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'users';
    }

    public function update(User $user, mixed $model): bool
    {
        if (! parent::update($user, $model)) {
            return false;
        }

        if ($model instanceof User && $model->hasRole(UserRole::SuperAdmin) && ! $user->hasRole(UserRole::SuperAdmin)) {
            return false;
        }

        return true;
    }

    public function delete(User $user, mixed $model): bool
    {
        if (! parent::delete($user, $model)) {
            return false;
        }

        if ($model instanceof User && ($model->id === $user->id || $model->hasRole(UserRole::SuperAdmin))) {
            return false;
        }

        return true;
    }
}
