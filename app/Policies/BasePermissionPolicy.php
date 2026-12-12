<?php

namespace App\Policies;

use App\Models\User;

abstract class BasePermissionPolicy
{
    abstract protected function resource(): string;

    public function viewAny(User $user): bool
    {
        return $user->hasPermission($this->resource() . '.view');
    }

    public function view(User $user, mixed $model): bool
    {
        return $user->hasPermission($this->resource() . '.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission($this->resource() . '.create');
    }

    public function update(User $user, mixed $model): bool
    {
        return $user->hasPermission($this->resource() . '.update');
    }

    public function delete(User $user, mixed $model): bool
    {
        return $user->hasPermission($this->resource() . '.delete');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermission($this->resource() . '.delete');
    }
}
