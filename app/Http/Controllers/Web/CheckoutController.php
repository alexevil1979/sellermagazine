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
use Illuminate\Validation\Rule;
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
        $product = Product::query()->active()->find((int) $request->input('product_id'));

        $rules = [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'telegram' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'accept_terms' => ['accepted'],
            'customer_fields' => ['nullable', 'array'],
        ];

        $attributes = [];
        if ($product && is_array($product->required_fields) && $product->required_fields !== []) {
            foreach ($product->required_fields as $field) {
                $key = (string) ($field['key'] ?? '');
                if ($key === '') {
                    continue;
                }

                $fieldRule = ! empty($field['required'])
                    ? ['required', 'string', 'max:255']
                    : ['nullable', 'string', 'max:255'];

                if (! empty($field['values']) && is_array($field['values'])) {
                    $allowed = [];
                    foreach ($field['values'] as $opt) {
                        if (is_array($opt)) {
                            $allowed[] = (string) ($opt['value'] ?? $opt['id'] ?? $opt['key'] ?? '');
                        } else {
                            $allowed[] = (string) $opt;
                        }
                    }
                    $allowed = array_values(array_filter($allowed, fn (string $v) => $v !== ''));
                    if ($allowed !== []) {
                        $fieldRule[] = Rule::in($allowed);
                    }
                }

                if (! empty($field['regex']) && is_string($field['regex'])) {
                    $safeRegex = $this->normalizeSafeRegex($field['regex']);
                    if ($safeRegex !== null) {
                        $fieldRule[] = 'regex:' . $safeRegex;
                    }
                }

                $rules["customer_fields.{$key}"] = $fieldRule;
                $attributes["customer_fields.{$key}"] = (string) ($field['label'] ?? $field['placeholder'] ?? $key);
            }
        }

        $validated = $request->validate($rules, [], $attributes);

        $customerFields = [];
        foreach ((array) ($validated['customer_fields'] ?? []) as $k => $v) {
            if ($v !== null && trim((string) $v) !== '') {
                $customerFields[(string) $k] = trim((string) $v);
            }
        }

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
                        'customer_fields' => $customerFields !== [] ? $customerFields : null,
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

    private function normalizeSafeRegex(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '/') && preg_match('/^\/.+\/[imsxuADU]*$/', $trimmed)) {
            if (@preg_match($trimmed, '') !== false) {
                return $trimmed;
            }
        }

        $candidate = '/' . str_replace('/', '\/', $trimmed) . '/u';
        if (@preg_match($candidate, '') !== false) {
            return $candidate;
        }

        $fallback = '/' . str_replace('/', '\/', $trimmed) . '/';

        return @preg_match($fallback, '') !== false ? $fallback : null;
    }
}
