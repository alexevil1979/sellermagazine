<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaAndSeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_exist(): void
    {
        $requiredTables = [
            'users',
            'customers',
            'products',
            'categories',
            'suppliers',
            'supplier_purchases',
            'digital_inventory',
            'orders',
            'order_status_histories',
            'order_items',
            'payments',
            'payment_events',
            'refunds',
            'support_tickets',
            'support_ticket_messages',
            'notifications',
            'settings',
            'audit_logs',
        ];

        foreach ($requiredTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing expected table [{$table}].");
        }
    }

    public function test_seeders_create_six_language_categories_demo_products_and_zero_fake_sales(): void
    {
        $this->seed();

        $locales = ['en', 'ru', 'zh', 'tr', 'fa', 'ar'];

        $categories = Category::all();
        $this->assertCount(5, $categories);

        foreach ($categories as $category) {
            foreach ($locales as $locale) {
                $this->assertNotEmpty(
                    $category->name[$locale] ?? null,
                    "Category {$category->slug} missing translation for {$locale}."
                );
            }
        }

        $products = Product::all();
        $this->assertGreaterThanOrEqual(6, $products->count());
        $this->assertTrue($products->every(fn (Product $p) => $p->is_demo === true));

        $codes = DigitalInventory::all();
        $this->assertGreaterThan(0, $codes->count());
        $this->assertTrue($codes->every(fn (DigitalInventory $c) => $c->is_demo === true));

        $this->assertSame(0, Order::count(), 'Seeders must never create fake orders.');
        $this->assertSame(0, Payment::count(), 'Seeders must never create fake payments.');
        $this->assertSame(1, User::count());
    }
}
