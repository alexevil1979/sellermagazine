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
            Stat::make(__('admin.widgets.real_revenue'), '$' . number_format($summary['revenue_usd'], 2))
                ->description(__('admin.widgets.excludes_demo'))
                ->color('success'),
            Stat::make(__('admin.widgets.orders_ratio'), "{$summary['orders_total']} / {$summary['orders_paid']} / {$summary['orders_unpaid']}")
                ->description(__('admin.widgets.real_orders_only'))
                ->color('info'),
            Stat::make(__('admin.widgets.avg_check'), '$' . number_format($summary['average_check_usd'], 2))
                ->description(__('admin.widgets.across_paid'))
                ->color('primary'),
            Stat::make(__('admin.widgets.completed_refunds'), "{$summary['refunds_count']} ($" . number_format($summary['refunds_total_usd'], 2) . ')')
                ->color('warning'),
            Stat::make(__('admin.widgets.real_inventory'), (string) $summary['inventory_available'])
                ->description(__('admin.widgets.low_stock_count', ['count' => $summary['low_stock_products_count']]))
                ->color($summary['low_stock_products_count'] > 0 ? 'danger' : 'success'),
        ];
    }
}
