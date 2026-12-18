<?php

namespace App\Http\Controllers\Web;

use App\Enums\DeliveryMode;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request, string $locale): View|JsonResponse
    {
        return $this->renderCatalog($request, null);
    }

    public function category(Request $request, string $locale, string $categorySlug): View|JsonResponse
    {
        $category = Category::query()
            ->where('slug', $categorySlug)
            ->where('is_active', true)
            ->firstOrFail();

        return $this->renderCatalog($request, $category);
    }

    private function renderCatalog(Request $request, ?Category $activeCategory): View|JsonResponse
    {
        $allCategories = Category::query()
            ->active()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->get();

        $nonEmptyCategories = $allCategories->where('products_count', '>', 0)->values();
        $categories = $nonEmptyCategories->isNotEmpty() ? $nonEmptyCategories : $allCategories;

        if ($activeCategory && ! $categories->contains('id', $activeCategory->id)) {
            $categories->push($activeCategory);
        }

        if (! $activeCategory && $request->filled('category')) {
            $activeCategory = $allCategories->firstWhere('slug', (string) $request->string('category'));
        }

        $query = Product::query()
            ->active()
            ->with('category')
            ->withCount('availableInventory');

        if ($activeCategory) {
            $query->where('category_id', $activeCategory->id);
        }

        if ($request->filled('region')) {
            $query->where('region', (string) $request->string('region'));
        }

        if ($request->boolean('in_stock')) {
            $query->where(function ($sub) {
                $sub->where('delivery_mode', DeliveryMode::FkWalletApi->value)
                    ->orWhere(function ($auto) {
                        $auto->where('delivery_mode', DeliveryMode::Auto->value)
                            ->whereHas('availableInventory');
                    })->orWhere(function ($manual) {
                        $manual->where('delivery_mode', DeliveryMode::Manual->value)
                            ->where('manual_in_stock', true);
                    });
            });
        }

        if ($request->filled('q')) {
            $term = mb_strtolower(trim((string) $request->string('q')));
            $query->where(function ($sub) use ($term) {
                $sub->whereRaw('LOWER(sku) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(region) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$term}%"]);
            });
        }

        $sort = (string) $request->string('sort', 'featured');
        match ($sort) {
            'price_asc' => $query->orderBy('price_usd', 'asc'),
            'price_desc' => $query->orderBy('price_usd', 'desc'),
            'newest' => $query->orderByDesc('created_at'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        $products = $query->paginate(24)->withQueryString();
        $regions = Product::query()->active()->distinct()->orderBy('region')->pluck('region');

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('store.partials._catalog_grid', ['products' => $products])->render(),
                'total' => $products->total(),
            ]);
        }

        return view('store.catalog', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'products' => $products,
            'regions' => $regions,
            'filters' => [
                'q' => (string) $request->string('q'),
                'region' => (string) $request->string('region'),
                'in_stock' => $request->boolean('in_stock'),
                'sort' => $sort,
            ],
        ]);
    }
}
