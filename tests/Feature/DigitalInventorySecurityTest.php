<?php

namespace Tests\Feature;

use App\Enums\DeliveryMode;
use App\Enums\UserRole;
use App\Exceptions\DuplicateDigitalCodeException;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DigitalInventory;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\DigitalInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DigitalInventorySecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createAutoProduct(): Product
    {
        $category = Category::create([
            'slug' => 'psn-cards',
            'name' => ['en' => 'PSN Cards'],
            'is_active' => true,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'sku' => 'PSN-TEST-10',
            'slug' => 'psn-test-10',
            'name' => ['en' => 'PSN $10'],
            'description' => ['en' => 'Test product'],
            'region' => 'US',
            'price_usd' => '10.00',
            'delivery_mode' => DeliveryMode::Auto,
            'is_active' => true,
        ]);
    }

    public function test_codes_are_encrypted_deduplicated_masked_and_logged_on_reveal(): void
    {
        $product = $this->createAutoProduct();
        $admin = User::create([
            'name' => 'Manager',
            'email' => 'manager@example.test',
            'password' => Hash::make('Secret123!'),
            'role' => UserRole::Manager,
            'is_active' => true,
        ]);

        /** @var DigitalInventoryService $service */
        $service = app(DigitalInventoryService::class);
        $plainCode = 'ABCD-1234-EFGH-9876';

        $item = $service->addCode($product, $plainCode, actor: $admin);

        // Raw DB row must never store plaintext
        $rawEncrypted = DB::table('digital_inventory')->where('id', $item->id)->value('code_encrypted');
        $this->assertNotSame($plainCode, $rawEncrypted);
        $this->assertStringNotContainsString($plainCode, (string) $rawEncrypted);

        // Serialization must hide encrypted code and hash
        $serialized = $item->toArray();
        $this->assertArrayNotHasKey('code_encrypted', $serialized);
        $this->assertArrayNotHasKey('code_hash', $serialized);
        $this->assertSame('ABCD-****-9876', $item->code_mask);

        // Duplicate code (even lowercase/whitespace) must be rejected
        $this->expectException(DuplicateDigitalCodeException::class);
        $service->addCode($product, '  abcd-1234-efgh-9876  ', actor: $admin);
    }

    public function test_reveal_code_returns_plaintext_and_writes_redacted_audit_log(): void
    {
        $product = $this->createAutoProduct();
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('Secret123!'),
            'role' => UserRole::Administrator,
            'is_active' => true,
        ]);

        /** @var DigitalInventoryService $service */
        $service = app(DigitalInventoryService::class);
        $plainCode = 'ZYXW-9999-MNOP-1111';
        $item = $service->addCode($product, $plainCode, actor: $admin);

        $revealed = $service->revealCode($item, $admin, 'support_verification');
        $this->assertSame($plainCode, $revealed);

        $audit = AuditLog::query()
            ->where('action', 'digital_inventory.revealed')
            ->where('auditable_id', $item->id)
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($admin->id, $audit->user_id);
        $this->assertStringNotContainsString($plainCode, json_encode($audit->new_values));
    }
}
