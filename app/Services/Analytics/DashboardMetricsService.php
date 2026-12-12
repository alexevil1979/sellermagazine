<?php

namespace App\Services\Analytics;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Models\DigitalInventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use Carbon\Carbon;

class DashboardMetricsService
{
    /**
     * @return array{
     *     revenue_usd: float,
     *     orders_total: int,
     *     orders_paid: int,
     *     orders_unpaid: int,
     *     average_check_usd: float,
     *     refunds_count: int,
     *     refunds_total_usd: float,
     *     inventory_available: int,
     *     low_stock_products_count: int
     * }
     */
    public function summary(?Carbon $from = null, ?Carbon $to = null): array
    {
        $paidStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Delivered->value,
            OrderStatus::ManualReview->value,
            OrderStatus::RefundPending->value,
        ];

        $unpaidStatuses = [
            OrderStatus::New->value,
            OrderStatus::PendingPayment->value,
            OrderStatus::PaymentFailed->value,
        ];

        $ordersQuery = Order::query()->real();
        if ($from) {
            $ordersQuery->where('created_at', '>=', $from->copy()->startOfDay());
        }
        if ($to) {
            $ordersQuery->where('created_at', '<=', $to->copy()->endOfDay());
        }

        $ordersTotal = (clone $ordersQuery)->count();

        $paidAgg = (clone $ordersQuery)
            ->whereIn('status', $paidStatuses)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_usd), 0) as total')
            ->first();

        $ordersPaid = (int) ($paidAgg->cnt ?? 0);
        $revenueUsd = round((float) ($paidAgg->total ?? 0), 2);
        $averageCheck = $ordersPaid > 0 ? round($revenueUsd / $ordersPaid, 2) : 0.00;

        $ordersUnpaid = (clone $ordersQuery)
            ->whereIn('status', $unpaidStatuses)
            ->count();

        $refundsQuery = Refund::query()
            ->real()
            ->where('status', RefundStatus::Completed->value);
        if ($from) {
            $refundsQuery->where('created_at', '>=', $from->copy()->startOfDay());
        }
        if ($to) {
            $refundsQuery->where('created_at', '<=', $to->copy()->endOfDay());
        }

        $refundAgg = $refundsQuery
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount_usd), 0) as total')
            ->first();

        $inventoryAvailable = DigitalInventory::query()
            ->real()
            ->where('status', InventoryStatus::Available->value)
            ->count();

        $lowStockCount = Product::query()
            ->where('is_active', true)
            ->where('is_demo', false)
            ->where('delivery_mode', DeliveryMode::Auto->value)
            ->withCount('availableInventory')
            ->get()
            ->filter(fn (Product $p): bool => (int) $p->available_inventory_count < 5)
            ->count();

        return [
            'revenue_usd' => $revenueUsd,
            'orders_total' => $ordersTotal,
            'orders_paid' => $ordersPaid,
            'orders_unpaid' => $ordersUnpaid,
            'average_check_usd' => $averageCheck,
            'refunds_count' => (int) ($refundAgg->cnt ?? 0),
            'refunds_total_usd' => round((float) ($refundAgg->total ?? 0), 2),
            'inventory_available' => $inventoryAvailable,
            'low_stock_products_count' => $lowStockCount,
        ];
    }

    /**
     * @return array{labels: list<string>, revenue: list<float>, orders: list<int>}
     */
    public function salesByPeriod(int $days = 14): array
    {
        $days = max(1, min(90, $days));
        $start = now()->subDays($days - 1)->startOfDay();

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
            ->where('paid_at', '>=', $start)
            ->get(['paid_at', 'total_usd']);

        $buckets = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $buckets[$date] = ['revenue' => 0.0, 'orders' => 0];
        }

        foreach ($orders as $order) {
            if (! $order->paid_at) {
                continue;
            }
            $day = $order->paid_at->format('Y-m-d');
            if (isset($buckets[$day])) {
                $buckets[$day]['revenue'] = round($buckets[$day]['revenue'] + (float) $order->total_usd, 2);
                $buckets[$day]['orders']++;
            }
        }

        return [
            'labels' => array_keys($buckets),
            'revenue' => array_column($buckets, 'revenue'),
            'orders' => array_column($buckets, 'orders'),
        ];
    }

    /**
     * @return array{
     *     paid_count: int,
     *     paid_amount_usd: float,
     *     pending_count: int,
     *     failed_count: int,
     *     refunded_count: int,
     *     total_fees_usd: float
     * }
     */
    public function paymentStats(): array
    {
        $rows = Payment::query()
            ->real()
            ->selectRaw('status, COUNT(*) as cnt, COALESCE(SUM(amount_usd), 0) as amount, COALESCE(SUM(fee_usd), 0) as fees')
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($r) => $r->status instanceof PaymentStatus ? $r->status->value : (string) $r->status);

        $paid = $rows->get(PaymentStatus::Paid->value);
        $pending = $rows->get(PaymentStatus::Pending->value);
        $failed = $rows->get(PaymentStatus::Failed->value);
        $refunded = $rows->get(PaymentStatus::Refunded->value);

        return [
            'paid_count' => (int) ($paid->cnt ?? 0),
            'paid_amount_usd' => round((float) ($paid->amount ?? 0), 2),
            'pending_count' => (int) ($pending->cnt ?? 0),
            'failed_count' => (int) ($failed->cnt ?? 0),
            'refunded_count' => (int) ($refunded->cnt ?? 0),
            'total_fees_usd' => round((float) (($paid->fees ?? 0) + ($refunded->fees ?? 0)), 2),
        ];
    }
}
