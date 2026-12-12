<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Enums\RefundStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Refund;
use App\Services\Audit\AuditLogService;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly AuditLogService $auditLogService,
        private readonly NotificationService $notifications,
    ) {
    }

    public function index(string $locale): View
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $orders = $customer->orders()
            ->with(['items', 'refunds'])
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'orders_page');

        $tickets = $customer->supportTickets()
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('store.account.dashboard', [
            'customer' => $customer,
            'orders' => $orders,
            'tickets' => $tickets,
        ]);
    }

    public function requestRefund(Request $request, string $locale, string $orderNumber): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        if (! $order->status->isPaidState() || $order->status === OrderStatus::RefundPending) {
            return back()->withErrors(['reason' => 'Refund cannot be requested for this order status.']);
        }

        $hasOpenRefund = $order->refunds()
            ->whereNotIn('status', [RefundStatus::Rejected->value])
            ->exists();

        if ($hasOpenRefund) {
            return back()->withErrors(['reason' => 'A refund request already exists for this order.']);
        }

        $payment = $order->payments()->latest('id')->first();

        $refund = Refund::create([
            'order_id' => $order->id,
            'payment_id' => $payment?->id,
            'customer_id' => $customer->id,
            'amount_usd' => $order->total_usd,
            'currency' => $order->currency,
            'reason' => trim($validated['reason']),
            'status' => RefundStatus::Requested,
            'requested_by_type' => 'customer',
            'is_demo' => $order->is_demo,
            'history' => [
                [
                    'status' => RefundStatus::Requested->value,
                    'actor' => 'customer',
                    'at' => now()->toIso8601String(),
                    'note' => trim($validated['reason']),
                ],
            ],
        ]);

        $this->orderService->transitionStatus(
            order: $order,
            toStatus: OrderStatus::RefundPending,
            comment: 'Customer requested refund #' . $refund->id,
            actorType: 'customer',
        );

        $this->auditLogService->log(
            action: 'refund.requested',
            auditable: $refund,
            newValues: ['order_number' => $order->order_number, 'amount_usd' => $refund->amount_usd],
            actorType: 'customer',
        );

        $this->notifications->notifyRefundUpdated($refund);

        return back()->with('status', __('store.account.refund_submitted'));
    }
}
