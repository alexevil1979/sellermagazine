<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Administrator = 'administrator';
    case Manager = 'manager';
    case Support = 'support';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Administrator => 'Administrator',
            self::Manager => 'Manager',
            self::Support => 'Support',
            self::Accountant => 'Accountant',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Administrator => 'primary',
            self::Manager => 'info',
            self::Support => 'success',
            self::Accountant => 'warning',
        };
    }

    /**
     * Centralized permission matrix for staff RBAC.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => ['*'],
            self::Administrator => [
                'categories.*',
                'products.*',
                'suppliers.*',
                'supplier_purchases.*',
                'digital_inventory.view',
                'digital_inventory.create',
                'digital_inventory.update',
                'digital_inventory.reveal',
                'orders.view',
                'orders.update',
                'orders.deliver',
                'orders.resend_notifications',
                'customers.view',
                'customers.create',
                'customers.update',
                'payments.view',
                'refunds.view',
                'refunds.create',
                'refunds.approve',
                'support_tickets.*',
                'reports.view',
                'audit_logs.view',
                'users.view',
                'users.create',
                'users.update',
                'settings.view',
                'video_factory.*',
            ],
            self::Manager => [
                'categories.*',
                'products.*',
                'suppliers.*',
                'supplier_purchases.*',
                'digital_inventory.view',
                'digital_inventory.create',
                'digital_inventory.update',
                'digital_inventory.reveal',
                'orders.view',
                'orders.update',
                'orders.deliver',
                'orders.resend_notifications',
                'customers.view',
                'customers.update',
                'support_tickets.view',
                'support_tickets.update',
                'video_factory.*',
            ],
            self::Support => [
                'customers.view',
                'customers.update',
                'orders.view',
                'orders.resend_notifications',
                'support_tickets.*',
                'refunds.view',
                'refunds.create',
            ],
            self::Accountant => [
                'orders.view',
                'payments.view',
                'refunds.view',
                'refunds.approve',
                'supplier_purchases.view',
                'reports.view',
                'audit_logs.view',
            ],
        };
    }

    public function allows(string $permission): bool
    {
        $granted = $this->permissions();

        if (in_array('*', $granted, true) || in_array($permission, $granted, true)) {
            return true;
        }

        $group = explode('.', $permission)[0] ?? '';

        return $group !== '' && in_array($group . '.*', $granted, true);
    }
}
