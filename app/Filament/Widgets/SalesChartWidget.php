<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\DashboardMetricsService;
use Filament\Widgets\ChartWidget;

class SalesChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Real Sales (Last 14 Days, USD)';
    protected static ?int $sort = 2;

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
                    'label' => 'Revenue (USD)',
                    'data' => $series['revenue'],
                    'borderColor' => '#06b6d4',
                    'backgroundColor' => 'rgba(6, 182, 212, 0.2)',
                    'fill' => true,
                ],
                [
                    'label' => 'Paid Orders',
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
