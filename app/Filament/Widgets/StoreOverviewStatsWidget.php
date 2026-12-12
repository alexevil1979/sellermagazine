<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\DashboardMetricsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreOverviewStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasPermission('orders.view') || $user->hasPermission('reports.view'));
    }

    protected function getStats(): array
    {
        $summary = app(DashboardMetricsService::class)->summary();

        return [
            Stat::make('Real Revenue (USD)', '$' . number_format($summary['revenue_usd'], 2))
                ->description('Excludes demo orders')
                ->color('success'),
            Stat::make('Total / Paid / Unpaid Orders', "{$summary['orders_total']} / {$summary['orders_paid']} / {$summary['orders_unpaid']}")
                ->description('Real orders only')
                ->color('info'),
            Stat::make('Average Check (USD)', '$' . number_format($summary['average_check_usd'], 2))
                ->description('Across paid orders')
                ->color('primary'),
            Stat::make('Completed Refunds', "{$summary['refunds_count']} ($" . number_format($summary['refunds_total_usd'], 2) . ')')
                ->color('warning'),
            Stat::make('Real Digital Inventory', (string) $summary['inventory_available'])
                ->description($summary['low_stock_products_count'] . ' low-stock products')
                ->color($summary['low_stock_products_count'] > 0 ? 'danger' : 'success'),
        ];
    }
}
