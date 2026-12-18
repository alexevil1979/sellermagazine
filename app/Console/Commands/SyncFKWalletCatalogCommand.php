<?php

namespace App\Console\Commands;

use App\Services\Catalog\FKWalletCatalogSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncFKWalletCatalogCommand extends Command
{
    protected $signature = 'fkwallet:sync-catalog
                            {--roots= : Comma-separated FKWallet root category IDs to sync}
                            {--limit= : Limit number of leaf categories to fetch (for quick testing)}';

    protected $description = 'Synchronize live categories, logos, USD prices, and products from FKWallet.io Online Products API';

    public function handle(FKWalletCatalogSyncService $syncService): int
    {
        $rootsOpt = trim((string) ($this->option('roots') ?? ''));
        $onlyRootIds = $rootsOpt !== ''
            ? array_values(array_filter(array_map('intval', explode(',', $rootsOpt)), fn ($v) => $v > 0))
            : null;

        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $this->info('Starting FKWallet Online Products catalog synchronization...');

        try {
            $summary = $syncService->sync(
                onlyRootIds: $onlyRootIds,
                limitLeaves: $limit,
                onProgress: function (int $roots, int $leaves): void {
                    $this->line("Discovered {$roots} root categories and {$leaves} leaf product categories. Fetching catalog...");
                },
            );
        } catch (Throwable $e) {
            $this->error('FKWallet sync failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Metric', 'Value'],
            [
                ['USD Course (RUB per 1 USD)', (string) $summary['usd_course']],
                ['Categories Synced', (string) $summary['categories_synced']],
                ['Leaf Categories Queried', (string) $summary['leaf_categories_queried']],
                ['Products Created', (string) $summary['products_created']],
                ['Products Updated', (string) $summary['products_updated']],
                ['Skipped (Zero/Variable Price)', (string) $summary['products_skipped']],
                ['Stale Deactivated', (string) $summary['products_deactivated']],
                ['Batch HTTP Errors', (string) $summary['errors']],
            ]
        );

        return self::SUCCESS;
    }
}
