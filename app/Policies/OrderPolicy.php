<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy extends BasePermissionPolicy
{
    protected function resource(): string
    {
        return 'orders';
    }

    public function create(User $user): bool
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

    public function deliver(User $user, Order $order): bool
    {
        return $user->hasPermission('orders.deliver');
    }

    public function resendNotifications(User $user, Order $order): bool
    {
        return $user->hasPermission('orders.resend_notifications');
    }
}
