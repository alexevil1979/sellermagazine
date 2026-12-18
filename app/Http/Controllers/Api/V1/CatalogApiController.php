<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = (string) $request->query('locale', 'en');
        if (! array_key_exists($locale, config('store.locales', []))) {
            $locale = 'en';
        }

        $query = Product::query()
            ->active()
            ->with('category')
            ->withCount('availableInventory')
            ->orderBy('sort_order');

        if ($request->filled('category')) {
            $slug = (string) $request->string('category');
            $query->whereHas('category', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('region')) {
            $query->where('region', (string) $request->string('region'));
        }

        $products = $query->paginate(20);

        return response()->json([
            'currency' => 'USD',
            'locale' => $locale,
            'data' => $products->getCollection()->map(fn (Product $p) => $this->transformProduct($p, $locale)),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $locale = (string) $request->query('locale', 'en');
        if (! array_key_exists($locale, config('store.locales', []))) {
            $locale = 'en';
        }

        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with('category')
            ->withCount('availableInventory')
            ->firstOrFail();

        return response()->json([
            'currency' => 'USD',
            'locale' => $locale,
            'data' => $this->transformProduct($product, $locale, includeDetails: true),
        ]);
    }

    private function transformProduct(Product $product, string $locale, bool $includeDetails = false): array
    {
        $payload = [
            'sku' => $product->sku,
            'slug' => $product->slug,
            'name' => $product->t('name', $locale),
            'category' => $product->category?->slug,
            'category_name' => $product->category?->t('name', $locale),
            'region' => $product->region,
            'denomination' => $product->denomination,
            'price_usd' => number_format((float) $product->price_usd, 2, '.', ''),
            'image_url' => $product->displayImageUrl(),
            'delivery_mode' => $product->delivery_mode->value,
            'in_stock' => $product->isInStock(),
            'available_count' => $product->availableStockCount(),
        ];

        if ($includeDetails) {
            $payload['description'] = $product->t('description', $locale);
            $payload['region_restrictions'] = $product->t('region_restrictions', $locale);
            $payload['activation_instructions'] = $product->t('activation_instructions', $locale);
        }

        return $payload;
    }
}
