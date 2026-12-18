<?php

namespace App\Console\Commands;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Supplier;
use App\Services\Audit\AuditLogService;
use App\Services\Settings\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepareProductionCommand extends Command
{
    protected $signature = 'store:prepare-production
                            {--purge-demo : Delete all demo products, demo inventory, demo suppliers, and demo orders}
                            {--force : Skip interactive confirmation when purging demo records}';

    protected $description = 'Audit production launch readiness and optionally purge demo records without touching real data';

    public function handle(SettingsService $settings, AuditLogService $audit): int
    {
        if ($this->option('purge-demo')) {
            if (! $this->option('force') && ! $this->confirm('Delete all records marked is_demo=true (and [DEMO] suppliers)?')) {
                $this->warn('Demo purge cancelled.');

                return self::SUCCESS;
            }

            $counts = DB::transaction(function () use ($audit): array {
                $demoOrderIds = Order::query()->where('is_demo', true)->pluck('id');
                $demoRefunds = Refund::query()->where('is_demo', true)->orWhereIn('order_id', $demoOrderIds)->delete();
                $demoPayments = Payment::query()->where('is_demo', true)->orWhereIn('order_id', $demoOrderIds)->delete();
                $demoOrders = Order::query()->where('is_demo', true)->delete();
                $demoCustomers = Customer::query()->withTrashed()->where('is_demo', true)->forceDelete();
                $demoInventory = DigitalInventory::query()->where('is_demo', true)->delete();
                $demoProducts = Product::query()->withTrashed()->where('is_demo', true)->forceDelete();
                $demoSuppliers = Supplier::query()->withTrashed()->where('name', 'like', '[DEMO]%')->forceDelete();

                $summary = [
                    'inventory' => $demoInventory,
                    'products' => $demoProducts,
                    'suppliers' => $demoSuppliers,
                    'orders' => $demoOrders,
                    'payments' => $demoPayments,
                    'refunds' => $demoRefunds,
                    'customers' => $demoCustomers,
                ];

                $audit->log('system.demo_purged', newValues: $summary, actorType: 'system');

                return $summary;
            });

            $this->info('Purged demo records: ' . json_encode($counts));
        }

        $appEnv = (string) config('app.env');
        $appDebug = (bool) config('app.debug');
        $appUrl = (string) config('app.url');
        $require2fa = (bool) config('admin.require_2fa', true);
        $fkMode = (string) $settings->get('payments.fkwallet_mode', config('fkwallet.mode', 'fk_merchant'));

        $fkConfigured = $fkMode === 'fk_merchant'
            ? (config('fkwallet.freekassa.shop_id') !== '' && config('fkwallet.freekassa.secret_word_2') !== '')
            : (config('fkwallet.fkwallet.public_key') !== '' && config('fkwallet.fkwallet.private_key') !== '');

        $supportEmail = (string) $settings->get('store.support_email', config('store.support_email'));
        $supportTelegram = (string) $settings->get('store.support_telegram', config('store.support_telegram'));

        $activeCategories = Category::query()->active()->count();
        $realProducts = Product::query()->where('is_demo', false)->where('is_active', true)->count();
        $realApiProducts = Product::query()
            ->where('is_demo', false)
            ->where('is_active', true)
            ->where('delivery_mode', DeliveryMode::FkWalletApi->value)
            ->count();
        $realCodes = DigitalInventory::query()
            ->where('is_demo', false)
            ->where('status', InventoryStatus::Available->value)
            ->count();
        $demoProductsRemaining = Product::query()->where('is_demo', true)->count();
        $demoCodesRemaining = DigitalInventory::query()->where('is_demo', true)->count();

        $this->table(
            ['Check', 'Current Value', 'Status'],
            [
                ['APP_ENV', $appEnv, $appEnv === 'production' ? 'OK' : 'STAGING / NON-PROD'],
                ['APP_DEBUG', $appDebug ? 'true' : 'false', $appDebug ? 'WARN (disable in prod)' : 'OK'],
                ['APP_URL', $appUrl, str_starts_with($appUrl, 'https://') ? 'OK (HTTPS)' : 'PENDING SSL/DOMAIN'],
                ['ADMIN_REQUIRE_2FA', $require2fa ? 'true' : 'false', $require2fa ? 'OK' : 'WARN'],
                ['FKWallet Mode', $fkMode, $fkConfigured ? 'CONFIGURED' : 'NEEDS API KEYS'],
                ['Support Contacts', "{$supportEmail} / {$supportTelegram}", 'CONFIGURED'],
                ['Active Categories', (string) $activeCategories, $activeCategories >= 5 ? 'OK' : 'WARN'],
                ['Real Active Products', (string) $realProducts, $realProducts > 0 ? 'OK' : 'ADD BEFORE MODERATION'],
                ['Real API / Code Stock', "{$realApiProducts} API / {$realCodes} codes", ($realApiProducts > 0 || $realCodes > 0) ? 'OK' : 'IMPORT CODES OR SYNC API'],
                ['Demo Products / Codes', "{$demoProductsRemaining} / {$demoCodesRemaining}", $demoProductsRemaining === 0 ? 'CLEAN' : 'DEMO PRESENT (run --purge-demo)'],
            ]
        );

        return self::SUCCESS;
    }
}
