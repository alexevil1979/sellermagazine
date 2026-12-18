<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(string $locale): View
    {
        $allCategories = Category::query()
            ->active()
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->get();

        $withProducts = $allCategories->where('products_count', '>', 0)->values();
        $categories = $withProducts->isNotEmpty() ? $withProducts : $allCategories;

        $featuredProducts = Product::query()
            ->active()
            ->featured()
            ->with('category')
            ->withCount('availableInventory')
            ->orderBy('sort_order')
            ->limit(12)
            ->get();

        if ($featuredProducts->count() < 4) {
            $extra = Product::query()
                ->active()
                ->whereNotIn('id', $featuredProducts->pluck('id'))
                ->with('category')
                ->withCount('availableInventory')
                ->orderBy('sort_order')
                ->limit(12 - $featuredProducts->count())
                ->get();

            $featuredProducts = $featuredProducts->concat($extra);
        }

        $vaultStats = [
            'total_products' => Product::query()->active()->count(),
            'total_categories' => $categories->count(),
            'total_regions' => max(1, Product::query()->active()->distinct('region')->count('region')),
        ];

        return view('store.home', [
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
            'vaultStats' => $vaultStats,
        ]);
    }
}
