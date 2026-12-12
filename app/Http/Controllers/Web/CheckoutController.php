<?php

namespace App\Http\Controllers\Web;

use App\Enums\CustomerStatus;
use App\Exceptions\OutOfStockException;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Notifications\NotificationService;
use App\Services\Orders\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly NotificationService $notifications,
    ) {
    }

    public function show(string $locale, string $slug): View
    {
        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with('category')
            ->withCount('availableInventory')
            ->firstOrFail();

        return view('store.checkout', [
            'product' => $product,
            'customer' => auth('customer')->user(),
        ]);
    }

    public function store(Request $request, string $locale): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'accept_terms' => ['accepted'],
        ]);

        /** @var Customer|null $authenticatedCustomer */
        $authenticatedCustomer = auth('customer')->user();

        if ($authenticatedCustomer) {
            $customer = $authenticatedCustomer;
            if (! empty($validated['telegram']) && empty($customer->telegram)) {
                $customer->update(['telegram' => $validated['telegram']]);
            }
        } else {
            $customer = Customer::query()->firstOrCreate(
                ['email' => strtolower(trim($validated['email']))],
                [
                    'name' => trim($validated['name']),
                    'telegram' => ($validated['telegram'] ?? null) ?: null,
                    'preferred_locale' => $locale,
                    'status' => CustomerStatus::Active,
                ]
            );
        }

        try {
            $created = $this->orderService->createOrder(
                customer: $customer,
                items: [
                    [
                        'product_id' => (int) $validated['product_id'],
                        'quantity' => (int) $validated['quantity'],
                    ],
                ],
                locale: $locale,
                clientIp: $request->ip(),
                userAgent: $request->userAgent(),
                customerNotes: $validated['notes'] ?? null,
            );
        } catch (OutOfStockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        $this->notifications->notifyOrderCreated($created['order'], $created['public_token']);

        return redirect()->route('store.order.show', [
            'locale' => $locale,
            'orderNumber' => $created['order']->order_number,
            'token' => $created['public_token'],
        ]);
    }
}
