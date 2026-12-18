<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Seo\GuideRepository;
use App\Services\Seo\SeoService;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly SeoService $seo,
        private readonly GuideRepository $guides,
        private readonly SettingsService $settings,
    ) {
    }

    public function index(string $locale): View
    {
        $loader = function (): array {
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

            return compact('categories', 'featuredProducts', 'vaultStats');
        };

        $data = app()->environment('testing')
            ? $loader()
            : Cache::remember('store:home:data', 300, $loader);

        $brandName = $this->settings->brandName();

        return view('store.home', [
            'categories' => $data['categories'],
            'featuredProducts' => $data['featuredProducts'],
            'vaultStats' => $data['vaultStats'],
            'websiteSchema' => $this->seo->websiteSchema($locale, $brandName),
            'faqSchema' => $this->seo->faqSchema((array) __('store.faq_items')),
            'featuredGuides' => array_slice($this->guides->all($locale), 0, 4),
        ]);
    }
}
