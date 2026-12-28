<?php

namespace App\Http\Controllers\Web;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Inventory\DigitalInventoryService;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderLookupController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly DigitalInventoryService $inventoryService,
    ) {
    }

    public function index(string $locale): View
    {
        return view('store.order-lookup', [
            'emailMatchedOrder' => null,
        ]);
    }

    public function lookup(Request $request, string $locale): View|RedirectResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'token' => ['nullable', 'string', 'max:128'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $orderNumber = strtoupper(trim($validated['order_number']));
        $token = trim((string) ($validated['token'] ?? ''));

        if ($token !== '') {
            $order = $this->orderService->findByNumberAndToken($orderNumber, $token);
            if ($order) {
                return redirect()->route('store.order.show', [
                    'locale' => $locale,
                    'orderNumber' => $order->order_number,
                    'token' => $token,
                ]);
            }
        }

        if (! empty($validated['email'])) {
            $email = strtolower(trim($validated['email']));
            $order = Order::query()
                ->where('order_number', $orderNumber)
                ->whereRaw('LOWER(customer_email) = ?', [$email])
                ->with(['items', 'statusHistories'])
                ->first();

            if ($order) {
                return view('store.order-lookup', [
                    'emailMatchedOrder' => $order,
                ]);
            }
        }

        return back()->withInput()->withErrors([
            'order_number' => __('store.order.not_found'),
        ]);
    }

    public function show(Request $request, string $locale, string $orderNumber): View
    {
        $plainToken = trim((string) $request->query('token', ''));
        $customerId = auth('customer')->id();

        $order = Order::query()
            ->where('order_number', strtoupper(trim($orderNumber)))
            ->with(['items.product', 'items.digitalInventory', 'statusHistories', 'payments'])
            ->firstOrFail();

        $authorizedByToken = $plainToken !== ''
            && hash_equals((string) $order->public_access_token_hash, hash('sha256', $plainToken));
        $authorizedByOwner = $customerId !== null && (int) $order->customer_id === (int) $customerId;

        abort_unless($authorizedByToken || $authorizedByOwner, 403);

        $deliveredCodes = [];
        if ($order->status === OrderStatus::Delivered) {
            foreach ($order->items as $item) {
                foreach ($item->digitalInventory as $inventoryItem) {
                    $deliveredCodes[] = [
                        'product_name' => $item->t('product_name_snapshot', $locale),
                        'sku' => $item->sku_snapshot,
                        'region' => $item->region_snapshot,
                        'code' => $this->inventoryService->revealCode(
                            $inventoryItem,
                            null,
                            $authorizedByOwner ? 'customer_account_view' : 'customer_token_view'
                        ),
                        'instructions' => $item->product?->t('activation_instructions', $locale) ?? '',
                    ];
                }
            }
        }

        return view('store.order-show', [
            'order' => $order,
            'deliveredCodes' => $deliveredCodes,
            'accessToken' => $authorizedByToken ? $plainToken : null,
            'paymentOffers' => app(PaymentGatewayManager::class)->availableOffers((float) $order->total_usd, $locale),
        ]);
    }
}
