<?php

namespace App\Services\Telegram;

use App\Enums\DeliveryMode;
use App\Exceptions\OutOfStockException;
use App\Models\Product;
use App\Models\TelegramCartItem;
use App\Models\TelegramUser;
use App\Services\Catalog\CatalogQueryService;

class TelegramCartService
{
    public function __construct(
        private readonly CatalogQueryService $catalog,
    ) {
    }

    /**
     * @return array{
     *     items: list<array<string, mixed>>,
     *     item_count: int,
     *     subtotal_usd: string,
     *     has_manual_items: bool,
     *     all_regions_confirmed: bool,
     *     has_out_of_stock: bool
     * }
     */
    public function getCart(TelegramUser $user, ?string $locale = null): array
    {
        $loc = $locale ?: $user->preferred_locale ?: 'en';

        $rows = TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->with(['product' => fn ($q) => $q->with('category')->withCount('availableInventory')])
            ->orderBy('id')
            ->get();

        $items = [];
        $subtotal = '0.00';
        $totalQty = 0;
        $hasManual = false;
        $allConfirmed = $rows->isNotEmpty();
        $hasOutOfStock = false;

        foreach ($rows as $row) {
            $product = $row->product;
            if (! $product || ! $product->is_active) {
                continue;
            }

            $available = $product->availableStockCount();
            $inStock = $product->isInStock() && ($product->delivery_mode === DeliveryMode::FkWalletApi || $available >= $row->quantity);
            if (! $inStock) {
                $hasOutOfStock = true;
            }

            if ($product->delivery_mode === DeliveryMode::Manual) {
                $hasManual = true;
            }

            if (! $row->region_confirmed) {
                $allConfirmed = false;
            }

            $unitPrice = number_format((float) $product->price_usd, 2, '.', '');
            $lineTotal = bcmul($unitPrice, (string) $row->quantity, 2);
            $subtotal = bcadd($subtotal, $lineTotal, 2);
            $totalQty += (int) $row->quantity;

            $formatted = $this->catalog->formatProduct($product, $loc);
            $items[] = [
                'cart_item_id' => (int) $row->id,
                'product_id' => (int) $product->id,
                'quantity' => (int) $row->quantity,
                'max_quantity' => $this->maxAllowedQuantity($product),
                'region_confirmed' => (bool) $row->region_confirmed,
                'customer_fields' => is_array($row->customer_fields) ? $row->customer_fields : [],
                'line_total_usd' => $lineTotal,
                'in_stock_for_qty' => $inStock,
                'product' => $formatted,
            ];
        }

        return [
            'items' => $items,
            'item_count' => $totalQty,
            'subtotal_usd' => $subtotal,
            'has_manual_items' => $hasManual,
            'all_regions_confirmed' => $allConfirmed,
            'has_out_of_stock' => $hasOutOfStock,
        ];
    }

    /**
     * @param  array<string, mixed>  $customerFields
     */
    public function addItem(TelegramUser $user, int $productId, int $quantity = 1, array $customerFields = []): array
    {
        $product = Product::query()->active()->withCount('availableInventory')->findOrFail($productId);

        if (! $product->isInStock()) {
            throw new OutOfStockException("Product [{$product->sku}] is out of stock.");
        }

        $maxQty = $this->maxAllowedQuantity($product);

        $existing = TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->where('product_id', $product->id)
            ->first();

        $targetQty = $existing ? ($existing->quantity + max(1, $quantity)) : max(1, $quantity);
        if ($targetQty > $maxQty) {
            throw new OutOfStockException("Maximum available quantity for [{$product->sku}] is {$maxQty}.");
        }

        TelegramCartItem::updateOrCreate(
            [
                'telegram_user_id' => $user->id,
                'product_id' => $product->id,
            ],
            [
                'quantity' => $targetQty,
                'customer_fields' => $customerFields !== [] ? $customerFields : ($existing?->customer_fields),
            ]
        );

        return $this->getCart($user);
    }

    public function updateQuantity(TelegramUser $user, int $productId, int $quantity): array
    {
        $row = TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->where('product_id', $productId)
            ->with('product')
            ->firstOrFail();

        if ($quantity <= 0) {
            $row->delete();

            return $this->getCart($user);
        }

        $product = $row->product;
        if (! $product || ! $product->is_active) {
            $row->delete();

            return $this->getCart($user);
        }

        $maxQty = $this->maxAllowedQuantity($product);
        if ($quantity > $maxQty) {
            throw new OutOfStockException("Maximum available quantity for [{$product->sku}] is {$maxQty}.");
        }

        $row->update(['quantity' => $quantity]);

        return $this->getCart($user);
    }

    /**
     * @param  array<string, mixed>  $customerFields
     */
    public function updateItemFields(TelegramUser $user, int $productId, array $customerFields): array
    {
        TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->where('product_id', $productId)
            ->update(['customer_fields' => $customerFields !== [] ? $customerFields : null]);

        return $this->getCart($user);
    }

    public function removeItem(TelegramUser $user, int $productId): array
    {
        TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->where('product_id', $productId)
            ->delete();

        return $this->getCart($user);
    }

    public function confirmRegions(TelegramUser $user, bool $confirmed = true): void
    {
        TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->update(['region_confirmed' => $confirmed]);
    }

    public function clear(TelegramUser $user): void
    {
        TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->delete();
    }

    public function countItems(TelegramUser $user): int
    {
        return (int) TelegramCartItem::query()
            ->where('telegram_user_id', $user->id)
            ->sum('quantity');
    }

    public function maxAllowedQuantity(Product $product): int
    {
        $hasDynamicFields = is_array($product->required_fields) && count($product->required_fields) > 0;

        return match ($product->delivery_mode) {
            DeliveryMode::Auto => max(0, min(20, $product->availableStockCount())),
            DeliveryMode::FkWalletApi => $product->is_active ? ($hasDynamicFields ? 1 : 10) : 0,
            DeliveryMode::Manual => $product->manual_in_stock ? 20 : 0,
        };
    }
}
