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
        $categories = Category::query()
            ->active()
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->get();

        $featuredProducts = Product::query()
            ->active()
            ->featured()
            ->with('category')
            ->withCount('availableInventory')
            ->orderBy('sort_order')
            ->limit(8)
            ->get();

        return view('store.home', [
            'categories' => $categories,
            'featuredProducts' => $featuredProducts,
        ]);
    }
}
