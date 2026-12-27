<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Analytics\DashboardMetricsService;
use Carbon\Carbon;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?int $navigationSort = 3;
    protected static string $view = 'filament.pages.reports-page';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.pages.reports.nav');
    }

    public function getTitle(): string
    {
        return __('admin.pages.reports.title');
    }

    public string $dateFrom = '';
    public string $dateTo = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasPermission('reports.view') ?? false;
    }

    public function mount(): void
    {
        $this->dateFrom = now()->subDays(30)->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function getMetrics(): array
    {
        $from = $this->dateFrom !== '' ? Carbon::parse($this->dateFrom) : null;
        $to = $this->dateTo !== '' ? Carbon::parse($this->dateTo) : null;

        return app(DashboardMetricsService::class)->summary($from, $to);
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $from = $this->dateFrom !== '' ? Carbon::parse($this->dateFrom)->startOfDay() : now()->subDays(30)->startOfDay();
        $to = $this->dateTo !== '' ? Carbon::parse($this->dateTo)->endOfDay() : now()->endOfDay();

        $paidStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Delivered->value,
            OrderStatus::ManualReview->value,
            OrderStatus::RefundPending->value,
        ];

        $orders = Order::query()
            ->real()
            ->whereIn('status', $paidStatuses)
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('id')
            ->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order Number', 'Customer Email', 'Status', 'Total USD', 'Currency', 'FKWallet ID', 'Paid At', 'Created At']);
            foreach ($orders as $order) {
                fputcsv($out, [
                    $order->order_number,
                    $order->customer_email,
                    $order->status->value,
                    $order->total_usd,
                    $order->currency,
                    $order->fkwallet_payment_id,
                    $order->paid_at?->toIso8601String(),
                    $order->created_at?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'real-orders-report-' . now()->format('Ymd-His') . '.csv');
    }
}
