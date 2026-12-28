<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\OutOfStockException;
use App\Exceptions\PaymentGatewayException;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\TelegramUser;
use App\Services\Catalog\CatalogQueryService;
use App\Services\Telegram\TelegramAnalyticsService;
use App\Services\Telegram\TelegramCartService;
use App\Services\Telegram\TelegramCheckoutService;
use App\Services\Telegram\TelegramHelpService;
use App\Services\Telegram\TelegramOrderService;
use App\Services\Telegram\TelegramSupportService;
use App\Services\Telegram\TelegramUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class TelegramMiniAppController extends Controller
{
    public function __construct(
        private readonly CatalogQueryService $catalog,
        private readonly TelegramUserService $users,
        private readonly TelegramCartService $cart,
        private readonly TelegramCheckoutService $checkout,
        private readonly TelegramOrderService $orders,
        private readonly TelegramHelpService $help,
        private readonly TelegramSupportService $support,
        private readonly TelegramAnalyticsService $analytics,
    ) {
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';
        $localesMeta = (array) config('store.locales', []);

        $this->analytics->track('catalog_open', $user->telegram_id, 'miniapp', $locale);

        return response()->json([
            'ok' => true,
            'user' => [
                'telegram_id' => $user->telegram_id,
                'name' => $user->displayName(),
                'username' => $user->username,
                'email' => $user->contact_email,
                'telegram' => $user->displayContact(),
                'locale' => $locale,
                'dir' => $localesMeta[$locale]['dir'] ?? 'ltr',
            ],
            'locales' => collect($localesMeta)->map(fn (array $m, string $code) => [
                'code' => $code,
                'label' => $m['label'] ?? strtoupper($code),
                'native' => $m['native'] ?? strtoupper($code),
                'dir' => $m['dir'] ?? 'ltr',
            ])->values()->all(),
            'i18n' => trans('telegram.miniapp', [], $locale),
            'support_telegram' => (string) config('store.support_telegram', '@vaultkey_support'),
            'start_param' => $request->attributes->get('telegram_start_param'),
            'sections' => $this->catalog->thematicSections($locale),
            'popular' => $this->catalog->popular(10)
                ->map(fn (Product $p) => $this->catalog->formatProduct($p, $locale))
                ->values()
                ->all(),
            'cart_count' => $this->cart->countItems($user),
            'payment_offers' => collect($this->checkout->availablePaymentOffers(0.0, $locale))
                ->map(fn ($o) => $o->toArray())->values()->all(),
        ]);
    }

    public function setLocale(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $validated = $request->validate([
            'locale' => ['required', 'string', 'max:8'],
        ]);

        $updated = $this->users->setLocale($user, $validated['locale']);
        $locale = $updated->preferred_locale;
        $dir = (string) (config("store.locales.{$locale}.dir") ?? 'ltr');

        return response()->json([
            'ok' => true,
            'locale' => $locale,
            'dir' => $dir,
            'i18n' => trans('telegram.miniapp', [], $locale),
            'sections' => $this->catalog->thematicSections($locale),
        ]);
    }

    public function catalog(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';

        $filters = [
            'q' => $request->query('q'),
            'section' => $request->query('section'),
            'category' => $request->query('category'),
            'region' => $request->query('region'),
            'in_stock' => $request->boolean('in_stock'),
            'instant_only' => $request->boolean('instant_only'),
            'delivery_mode' => $request->query('delivery_mode'),
            'min_price' => $request->query('min_price'),
            'max_price' => $request->query('max_price'),
            'product_type' => $request->query('product_type'),
            'esim_data' => $request->query('esim_data'),
            'esim_days' => $request->query('esim_days'),
            'esim_plan' => $request->query('esim_plan'),
            'sort' => $request->query('sort', 'popular'),
        ];

        $perPage = max(1, min(40, (int) $request->integer('limit', 16)));
        $page = max(1, (int) $request->integer('page', 1));

        if (! empty($filters['q'])) {
            $this->analytics->track('search', $user->telegram_id, 'miniapp', $locale, [], ['query' => (string) $filters['q']]);
        }
        if (! empty($filters['category'])) {
            $this->analytics->track('category_view', $user->telegram_id, 'miniapp', $locale, [
                'category_id' => is_numeric($filters['category']) ? (int) $filters['category'] : null,
            ]);
        }

        $paginator = $this->catalog->search($filters, $locale, $perPage, $page);
        $section = is_string($filters['section']) ? $filters['section'] : null;
        $categoryId = is_numeric($filters['category']) ? (int) $filters['category'] : null;

        return response()->json([
            'ok' => true,
            'currency' => 'USD',
            'data' => collect($paginator->items())
                ->map(fn (Product $p) => $this->catalog->formatProduct($p, $locale))
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'facets' => [
                'categories' => $this->catalog->categories($section, $locale)->values()->all(),
                'regions' => $this->catalog->regions($section, $categoryId)->values()->all(),
                'esim' => $section === 'esim' ? $this->catalog->esimFacets($locale) : null,
            ],
        ]);
    }

    public function showProduct(Request $request, int $id): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';

        $product = Product::query()
            ->active()
            ->with('category')
            ->withCount('availableInventory')
            ->findOrFail($id);

        $this->analytics->track('product_view', $user->telegram_id, 'miniapp', $locale, [
            'product_id' => $product->id,
            'category_id' => $product->category_id,
        ]);

        return response()->json([
            'ok' => true,
            'data' => $this->catalog->formatProduct($product, $locale, detailed: true),
            'related' => $this->catalog->related($product, 6)
                ->map(fn (Product $p) => $this->catalog->formatProduct($p, $locale))
                ->values()
                ->all(),
        ]);
    }

    public function getCart(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);

        return response()->json([
            'ok' => true,
            'data' => $this->cart->getCart($user, $user->preferred_locale),
        ]);
    }

    public function addCartItem(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'customer_fields' => ['nullable', 'array'],
        ]);

        try {
            $cart = $this->cart->addItem(
                $user,
                (int) $validated['product_id'],
                (int) ($validated['quantity'] ?? 1),
                (array) ($validated['customer_fields'] ?? []),
            );
            $this->analytics->track('cart_add', $user->telegram_id, 'miniapp', $user->preferred_locale ?: 'en', [
                'product_id' => (int) $validated['product_id'],
            ]);

            return response()->json(['ok' => true, 'data' => $cart]);
        } catch (OutOfStockException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateCartItem(Request $request, int $productId): JsonResponse
    {
        $user = $this->tgUser($request);
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:0', 'max:20'],
            'customer_fields' => ['nullable', 'array'],
        ]);

        try {
            if (array_key_exists('customer_fields', $validated)) {
                $this->cart->updateItemFields($user, $productId, (array) $validated['customer_fields']);
            }
            $cart = array_key_exists('quantity', $validated)
                ? $this->cart->updateQuantity($user, $productId, (int) $validated['quantity'])
                : $this->cart->getCart($user, $user->preferred_locale);

            return response()->json(['ok' => true, 'data' => $cart]);
        } catch (OutOfStockException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function removeCartItem(Request $request, int $productId): JsonResponse
    {
        $user = $this->tgUser($request);

        return response()->json([
            'ok' => true,
            'data' => $this->cart->removeItem($user, $productId),
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';

        $this->analytics->track('checkout_start', $user->telegram_id, 'miniapp', $locale, [
            'product_id' => $request->filled('product_id') ? (int) $request->input('product_id') : null,
        ]);

        try {
            $result = $this->checkout->createOrder(
                tgUser: $user,
                payload: $request->all(),
                source: 'telegram_miniapp',
                clientIp: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Validation error.',
                'errors' => $e->errors(),
            ], 422);
        } catch (OutOfStockException|InvalidArgumentException|RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $order = $result['order'];
        $paymentUrl = null;
        $paymentError = null;

        try {
            $gatewayCode = $request->filled('gateway') ? (string) $request->input('gateway') : null;
            $init = $this->checkout->initiatePayment($user, $order, $request->ip(), 'miniapp', $gatewayCode);
            $paymentUrl = $init->paymentUrl;
        } catch (PaymentGatewayException $e) {
            $paymentError = $e->getMessage();
        }

        return response()->json([
            'ok' => true,
            'duplicate_prevented' => $result['duplicate_prevented'],
            'order' => $this->orders->formatOrderSummary($order, $locale, includeDetails: true),
            'payment_url' => $paymentUrl,
            'payment_error' => $paymentError,
        ], $result['duplicate_prevented'] ? 200 : 201);
    }

    public function listOrders(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';
        $group = (string) $request->query('status_group', 'all');
        $page = max(1, (int) $request->integer('page', 1));

        $paginator = $this->orders->listForUser($user, $group, $page, 15);

        return response()->json([
            'ok' => true,
            'data' => collect($paginator->items())
                ->map(fn ($order) => $this->orders->formatOrderSummary($order, $locale))
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function showOrder(Request $request, string $orderNumber): JsonResponse
    {
        $user = $this->tgUser($request);
        $order = $this->orders->findOwnedOrder($user, $orderNumber);

        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        $data = $this->orders->formatOrderSummary($order, $user->preferred_locale ?: 'en', includeDetails: true);
        $data['payment_offers'] = collect($this->checkout->availablePaymentOffers((float) $order->total_usd, $user->preferred_locale ?: 'en'))
            ->map(fn ($o) => $o->toArray())->values()->all();

        return response()->json([
            'ok' => true,
            'data' => $data,
        ]);
    }

    public function payOrder(Request $request, string $orderNumber): JsonResponse
    {
        $user = $this->tgUser($request);
        $order = $this->orders->findOwnedOrder($user, $orderNumber);

        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        try {
            $gatewayCode = $request->filled('gateway') ? (string) $request->input('gateway') : null;
            $init = $this->checkout->initiatePayment($user, $order, $request->ip(), 'miniapp', $gatewayCode);

            return response()->json([
                'ok' => true,
                'payment_url' => $init->paymentUrl,
                'provider' => $init->provider,
            ]);
        } catch (PaymentGatewayException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function revealOrderCodes(Request $request, string $orderNumber): JsonResponse
    {
        $user = $this->tgUser($request);
        $order = $this->orders->findOwnedOrder($user, $orderNumber);

        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        $codes = $this->orders->revealDeliveredCodes($user, $order, $user->preferred_locale ?: 'en');

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'codes' => $codes,
        ]);
    }

    public function lookupOrder(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'token' => ['nullable', 'string', 'max:128'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        if (! empty($validated['token'])) {
            $linked = $this->orders->lookupAndLinkByToken($user, $validated['order_number'], $validated['token']);
            if ($linked) {
                return response()->json([
                    'ok' => true,
                    'mode' => 'token_linked',
                    'order' => $this->orders->formatOrderSummary($linked, $locale, includeDetails: true),
                ]);
            }
        }

        if (! empty($validated['email'])) {
            $matched = $this->orders->lookupByEmail($validated['order_number'], $validated['email']);
            if ($matched) {
                return response()->json([
                    'ok' => true,
                    'mode' => 'email_status_only',
                    'order' => [
                        'order_number' => $matched->order_number,
                        'status' => $matched->status->value,
                        'status_label' => $matched->status->label(),
                        'payment_status_label' => $matched->payment_status->label(),
                        'delivery_status_label' => $matched->delivery_status->label(),
                        'total_usd' => number_format((float) $matched->total_usd, 2, '.', ''),
                        'currency' => $matched->currency,
                        'codes_locked' => true,
                    ],
                ]);
            }
        }

        return response()->json([
            'ok' => false,
            'message' => trans('telegram.account.lookup_not_found', [], $locale),
        ], 404);
    }

    public function help(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $locale = $user->preferred_locale ?: 'en';
        $q = trim((string) $request->query('q', ''));
        $topicKey = trim((string) $request->query('topic', ''));

        if ($topicKey !== '') {
            return response()->json([
                'ok' => true,
                'article' => $this->help->article($topicKey, $locale),
            ]);
        }

        $items = $q !== '' ? $this->help->search($q, $locale) : $this->help->topics($locale);

        return response()->json([
            'ok' => true,
            'data' => $items,
        ]);
    }

    public function listTickets(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $tickets = $this->support->listUserTickets($user, 15);

        return response()->json([
            'ok' => true,
            'data' => $tickets->map(fn ($t) => [
                'ticket_number' => $t->ticket_number,
                'subject' => $t->subject,
                'status' => $t->status->value,
                'status_label' => $t->status->label(),
                'order_number' => $t->order?->order_number,
                'created_at' => $t->created_at?->toIso8601String(),
                'messages' => $t->messages->map(fn ($m) => [
                    'sender_type' => $m->sender_type,
                    'body' => $m->body,
                    'created_at' => $m->created_at?->toIso8601String(),
                ])->values()->all(),
            ])->values()->all(),
        ]);
    }

    public function createTicket(Request $request): JsonResponse
    {
        $user = $this->tgUser($request);
        $validated = $request->validate([
            'topic' => ['nullable', 'string', 'max:32'],
            'subject' => ['required', 'string', 'min:3', 'max:180'],
            'order_number' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'attachment' => ['nullable', 'image', 'max:5120'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $attachmentPath = $file->storeAs(
                    'support_attachments',
                    now()->format('Ymd') . '_' . Str::random(16) . '.' . $ext,
                    'local'
                );
            }
        }

        $ticket = $this->support->createTicket($user, [
            'topic' => $validated['topic'] ?? 'other',
            'subject' => $validated['subject'],
            'order_number' => $validated['order_number'] ?? null,
            'email' => $validated['email'] ?? $user->contact_email,
            'message' => $validated['message'],
            'attachment_path' => $attachmentPath,
        ], 'miniapp');

        return response()->json([
            'ok' => true,
            'data' => [
                'ticket_number' => $ticket->ticket_number,
                'status' => $ticket->status->value,
                'status_label' => $ticket->status->label(),
            ],
        ], 201);
    }

    private function tgUser(Request $request): TelegramUser
    {
        /** @var TelegramUser $user */
        $user = $request->attributes->get('telegram_user');

        return $user;
    }
}
