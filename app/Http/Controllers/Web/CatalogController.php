<?php

namespace App\Http\Controllers\Web;

use App\Enums\DeliveryMode;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Seo\GuideRepository;
use App\Services\Seo\SeoService;
use App\Services\Settings\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private readonly SeoService $seo,
        private readonly SettingsService $settings,
        private readonly GuideRepository $guides,
    ) {
    }

    public function index(Request $request, string $locale): View|JsonResponse
    {
        return $this->renderCatalog($request, $locale, null, null);
    }

    public function category(Request $request, string $locale, string $categorySlug): View|JsonResponse
    {
        $category = Category::query()
            ->where('slug', $categorySlug)
            ->where('is_active', true)
            ->firstOrFail();

        return $this->renderCatalog($request, $locale, $category, null);
    }

    public function categoryRegion(Request $request, string $locale, string $categorySlug, string $region): View|JsonResponse|RedirectResponse
    {
        $category = Category::query()
            ->where('slug', $categorySlug)
            ->where('is_active', true)
            ->firstOrFail();

        $normalizedRegion = strtoupper($region) === 'GLOBAL' ? 'Global' : strtoupper($region);

        $hasProducts = Product::query()
            ->active()
            ->where('category_id', $category->id)
            ->where('region', $normalizedRegion)
            ->exists();

        abort_unless($hasProducts, 404);

        $canonicalRegion = strtolower($normalizedRegion);
        if ($region !== $canonicalRegion && ! $request->boolean('json') && ! $request->wantsJson()) {
            return redirect()->route('store.category.region', [
                'locale' => $locale,
                'categorySlug' => $category->slug,
                'region' => $canonicalRegion,
            ], 301);
        }

        return $this->renderCatalog($request, $locale, $category, $normalizedRegion);
    }

    private function renderCatalog(
        Request $request,
        string $locale,
        ?Category $activeCategory,
        ?string $lockedRegion,
    ): View|JsonResponse {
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

        $selectedRegion = $lockedRegion ?: ($request->filled('region') ? (string) $request->string('region') : '');
        if ($selectedRegion !== '') {
            $query->where('region', $selectedRegion);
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

        $priceStats = (clone $query)
            ->setEagerLoads([])
            ->select(DB::raw('MIN(price_usd) as min_p, MAX(price_usd) as max_p, COUNT(*) as total_p'))
            ->toBase()
            ->first();
        $minPrice = (float) ($priceStats->min_p ?? 1.00);
        $maxPrice = (float) ($priceStats->max_p ?? $minPrice);
        $totalCount = (int) ($priceStats->total_p ?? 0);

        $sort = (string) $request->string('sort', 'featured');
        match ($sort) {
            'price_asc' => $query->orderBy('price_usd', 'asc'),
            'price_desc' => $query->orderBy('price_usd', 'desc'),
            'newest' => $query->orderByDesc('created_at'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        $products = $query->paginate(24)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'html' => view('store.partials._catalog_grid', ['products' => $products])->render(),
                'total' => $products->total(),
            ]);
        }

        $regions = Product::query()->active()->distinct()->orderBy('region')->pluck('region');
        $categoryRegions = $activeCategory
            ? Product::query()
                ->active()
                ->where('category_id', $activeCategory->id)
                ->distinct()
                ->orderBy('region')
                ->pluck('region')
            : collect();

        $brandName = $this->settings->brandName();
        $hasDynamicFilters = $request->filled('q')
            || ($lockedRegion === null && $request->filled('region'))
            || ($request->filled('sort') && $sort !== 'featured')
            || $request->boolean('in_stock');

        $baseUrl = match (true) {
            $activeCategory !== null && $lockedRegion !== null => route('store.category.region', [
                'locale' => $locale,
                'categorySlug' => $activeCategory->slug,
                'region' => strtolower($lockedRegion),
            ]),
            $activeCategory !== null => route('store.category', [
                'locale' => $locale,
                'categorySlug' => $activeCategory->slug,
            ]),
            default => route('store.catalog', ['locale' => $locale]),
        };

        $currentPage = $products->currentPage();
        $isPaginatedClean = ! $hasDynamicFilters && $currentPage > 1;
        $hreflangQuery = $isPaginatedClean ? '?page=' . $currentPage : '';

        $canonicalUrl = $isPaginatedClean
            ? $baseUrl . $hreflangQuery
            : $baseUrl;

        $robotsMeta = $hasDynamicFilters ? 'noindex, follow' : null;

        if ($activeCategory) {
            $seoTitle = $this->seo->categoryMetaTitle($activeCategory, $lockedRegion, $locale, $brandName);
            $seoDescription = $this->seo->categoryMetaDescription($activeCategory, $lockedRegion, $locale, $minPrice, $totalCount);
            $h1Title = $this->seo->categoryHeading($activeCategory, $lockedRegion, $locale);
        } else {
            $seoTitle = __('store.catalog.title') . ' — ' . $brandName;
            $seoDescription = __('store.catalog.subtitle');
            $h1Title = __('store.catalog.title');
        }

        if ($isPaginatedClean) {
            $pageLabel = match ($locale) {
                'ru' => "Стр. {$currentPage}",
                'zh' => "第 {$currentPage} 页",
                'tr' => "Sayfa {$currentPage}",
                'fa' => "صفحه {$currentPage}",
                'ar' => "صفحة {$currentPage}",
                default => "Page {$currentPage}",
            };
            $seoTitle = "{$seoTitle} — {$pageLabel}";
        }

        $breadcrumbs = [
            ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
            ['name' => __('store.nav.catalog'), 'url' => route('store.catalog', ['locale' => $locale])],
        ];
        if ($activeCategory) {
            $breadcrumbs[] = [
                'name' => $this->seo->normalizeBrandLabel((string) $activeCategory->t('name', $locale)),
                'url' => route('store.category', ['locale' => $locale, 'categorySlug' => $activeCategory->slug]),
            ];
        }
        if ($activeCategory && $lockedRegion) {
            $breadcrumbs[] = [
                'name' => $lockedRegion,
                'url' => $baseUrl,
            ];
        }

        $collectionSchema = $this->seo->collectionSchema(
            name: $h1Title,
            description: $seoDescription,
            url: $baseUrl,
            lowPrice: $minPrice,
            highPrice: $maxPrice,
            offerCount: $totalCount,
        );
        $breadcrumbSchema = $this->seo->breadcrumbSchema($breadcrumbs);

        $categoryFaqs = $activeCategory
            ? $this->seo->categoryFaqItems($activeCategory, $lockedRegion, $locale, $minPrice, $brandName)
            : [];
        $faqSchema = $categoryFaqs !== [] ? $this->seo->faqSchema($categoryFaqs) : [];
        $categoryGuides = $activeCategory
            ? $this->guides->forCategory($activeCategory, $locale, 3)
            : [];

        return view('store.catalog', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'lockedRegion' => $lockedRegion,
            'categoryRegions' => $categoryRegions,
            'products' => $products,
            'regions' => $regions,
            'seoTitle' => $seoTitle,
            'seoDescription' => $seoDescription,
            'h1Title' => $h1Title,
            'canonicalUrl' => $canonicalUrl,
            'hreflangQuery' => $hreflangQuery,
            'robotsMeta' => $robotsMeta,
            'breadcrumbs' => $breadcrumbs,
            'collectionSchema' => $collectionSchema,
            'breadcrumbSchema' => $breadcrumbSchema,
            'categoryFaqs' => $categoryFaqs,
            'faqSchema' => $faqSchema,
            'categoryGuides' => $categoryGuides,
            'filters' => [
                'q' => (string) $request->string('q'),
                'region' => $selectedRegion,
                'in_stock' => $request->boolean('in_stock'),
                'sort' => $sort,
            ],
        ]);
    }
}
