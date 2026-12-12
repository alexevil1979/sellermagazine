<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\DeliveryMode;
use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacPoliciesTest extends TestCase
{
    use RefreshDatabase;

    private function makeStaff(UserRole $role): User
    {
        return User::create([
            'name' => $role->label(),
            'email' => $role->value . '@vaultkey.test',
            'password' => Hash::make('Secret123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_role_permissions_enforce_strict_rbac_boundaries(): void
    {
        $superAdmin = $this->makeStaff(UserRole::SuperAdmin);
        $admin = $this->makeStaff(UserRole::Administrator);
        $manager = $this->makeStaff(UserRole::Manager);
        $support = $this->makeStaff(UserRole::Support);
        $accountant = $this->makeStaff(UserRole::Accountant);

        $category = Category::create(['slug' => 'cat', 'name' => ['en' => 'Cat']]);
        $product = Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-1',
            'slug' => 'sku-1',
            'name' => ['en' => 'Prod'],
            'description' => ['en' => 'Desc'],
            'region' => 'US',
            'price_usd' => '10.00',
            'delivery_mode' => DeliveryMode::Auto,
        ]);
        $inventory = DigitalInventory::create([
            'product_id' => $product->id,
            'code_encrypted' => 'enc',
            'code_hash' => hash('sha256', 'code1'),
            'code_mask' => '****',
        ]);
        $customer = Customer::create([
            'name' => 'Cust',
            'email' => 'cust@test.local',
            'status' => CustomerStatus::Active,
        ]);
        $order = Order::create([
            'order_number' => 'ORD-TEST-1',
            'customer_id' => $customer->id,
            'customer_email' => $customer->email,
            'status' => OrderStatus::Paid,
            'subtotal_usd' => '10.00',
            'total_usd' => '10.00',
            'public_access_token_hash' => hash('sha256', 'tok'),
        ]);
        $refund = Refund::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'amount_usd' => '10.00',
            'reason' => 'Duplicate',
            'status' => RefundStatus::Requested,
        ]);
        $auditLog = AuditLog::create([
            'action' => 'test.event',
            'created_at' => now(),
        ]);

        // Support & Accountant must NEVER view or reveal DigitalInventory codes
        $this->assertFalse($support->can('viewAny', DigitalInventory::class));
        $this->assertFalse($support->can('revealCode', $inventory));
        $this->assertFalse($accountant->can('viewAny', DigitalInventory::class));
        $this->assertFalse($accountant->can('revealCode', $inventory));

        // Manager, Admin, SuperAdmin CAN manage and reveal DigitalInventory
        $this->assertTrue($manager->can('viewAny', DigitalInventory::class));
        $this->assertTrue($manager->can('revealCode', $inventory));
        $this->assertTrue($admin->can('revealCode', $inventory));
        $this->assertTrue($superAdmin->can('revealCode', $inventory));

        // Support can create refunds, but CANNOT approve/update financial refunds
        $this->assertTrue($support->can('create', Refund::class));
        $this->assertFalse($support->can('approve', $refund));
        $this->assertFalse($support->can('update', $refund));

        // Accountant CAN view payments and approve refunds, CANNOT edit products
        $this->assertTrue($accountant->can('viewAny', Payment::class));
        $this->assertTrue($accountant->can('approve', $refund));
        $this->assertFalse($accountant->can('update', $product));

        // Nobody can update or delete AuditLogs (append-only)
        foreach ([$superAdmin, $admin, $manager, $support, $accountant] as $staff) {
            $this->assertFalse($staff->can('update', $auditLog));
            $this->assertFalse($staff->can('delete', $auditLog));
        }

        // Only SuperAdmin can update settings or SuperAdmin accounts
        $this->assertTrue($superAdmin->can('update', new Setting()));
        $this->assertFalse($admin->can('update', new Setting()));
        $this->assertFalse($admin->can('update', $superAdmin));
    }
}
