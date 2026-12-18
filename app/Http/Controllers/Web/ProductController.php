<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Seo\GuideRepository;
use App\Services\Seo\SeoService;
use App\Services\Settings\SettingsService;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly SeoService $seo,
        private readonly GuideRepository $guides,
        private readonly SettingsService $settings,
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

        $sameRegionProducts = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->where('region', $product->region)
            ->where('id', '!=', $product->id)
            ->with('category')
            ->withCount('availableInventory')
            ->orderBy('price_usd')
            ->limit(6)
            ->get();

        $relatedProducts = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with('category')
            ->withCount('availableInventory')
            ->limit(4)
            ->get();

        $brandRegions = $product->category_id
            ? Product::query()
                ->active()
                ->where('category_id', $product->category_id)
                ->distinct()
                ->orderBy('region')
                ->pluck('region')
            : collect();

        $brandName = $this->settings->brandName();
        $seoTitle = $this->seo->productMetaTitle($product, $locale, $brandName);
        $seoDescription = $this->seo->productMetaDescription($product, $locale, $brandName);
        $fullTitle = $this->seo->fullProductTitle($product, $locale);

        $breadcrumbs = [
            ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
            ['name' => __('store.nav.catalog'), 'url' => route('store.catalog', ['locale' => $locale])],
        ];
        if ($product->category) {
            $breadcrumbs[] = [
                'name' => $this->seo->normalizeBrandLabel((string) $product->category->t('name', $locale)),
                'url' => route('store.category', ['locale' => $locale, 'categorySlug' => $product->category->slug]),
            ];
            $breadcrumbs[] = [
                'name' => $product->region,
                'url' => route('store.category.region', [
                    'locale' => $locale,
                    'categorySlug' => $product->category->slug,
                    'region' => strtolower($product->region),
                ]),
            ];
        }
        $breadcrumbs[] = [
            'name' => $fullTitle,
            'url' => route('store.product', ['locale' => $locale, 'slug' => $product->slug]),
        ];

        $catSlugLower = strtolower((string) ($product->category?->slug ?? '') . ' ' . ($product->category?->t('name', 'en') ?? ''));
        $relatedGuide = collect($this->guides->all($locale))->first(function (array $g) use ($catSlugLower): bool {
            foreach ($g['category_keywords'] as $kw) {
                if (str_contains($catSlugLower, strtolower($kw))) {
                    return true;
                }
            }

            return false;
        });

        return view('store.product', [
            'product' => $product,
            'fullTitle' => $fullTitle,
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'sameRegionProducts' => $sameRegionProducts,
            'relatedProducts' => $relatedProducts,
            'brandRegions' => $brandRegions,
            'relatedGuide' => $relatedGuide,
            'schemaProduct' => $this->seo->productSchema($product, $locale, $brandName),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema($breadcrumbs),
        ]);
    }
}
