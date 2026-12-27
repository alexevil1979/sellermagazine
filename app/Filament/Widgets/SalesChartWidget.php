<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\DashboardMetricsService;
use Filament\Widgets\ChartWidget;

class SalesChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    public function getHeading(): ?string
    {
        return __('admin.widgets.sales_chart_heading');
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasPermission('reports.view') || $user->hasPermission('orders.view'));
    }

    protected function getData(): array
    {
        $series = app(DashboardMetricsService::class)->salesByPeriod(14);

        return [
            'datasets' => [
                [
                    'label' => __('admin.widgets.revenue_series'),
                    'data' => $series['revenue'],
                    'borderColor' => '#06b6d4',
                    'backgroundColor' => 'rgba(6, 182, 212, 0.2)',
                    'fill' => true,
                ],
                [
                    'label' => __('admin.widgets.paid_orders_series'),
                    'data' => $series['orders'],
                    'borderColor' => '#6366f1',
                ],
            ],
            'labels' => $series['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
