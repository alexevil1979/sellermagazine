<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\DashboardMetricsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PaymentStatsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasPermission('payments.view');
    }

    protected function getStats(): array
    {
        $stats = app(DashboardMetricsService::class)->paymentStats();

        return [
            Stat::make(__('admin.widgets.paid_transactions'), "{$stats['paid_count']} ($" . number_format($stats['paid_amount_usd'], 2) . ')')
                ->color('success'),
            Stat::make(__('admin.widgets.pending_failed'), "{$stats['pending_count']} / {$stats['failed_count']}")
                ->color('warning'),
            Stat::make(__('admin.widgets.refunded_transactions'), (string) $stats['refunded_count'])
                ->color('danger'),
            Stat::make(__('admin.widgets.gateway_fees'), '$' . number_format($stats['total_fees_usd'], 2))
                ->color('gray'),
        ];
    }
}
