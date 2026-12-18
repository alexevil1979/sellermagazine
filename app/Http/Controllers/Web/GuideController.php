<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Seo\GuideRepository;
use App\Services\Seo\SeoService;
use App\Services\Settings\SettingsService;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function __construct(
        private readonly GuideRepository $guides,
        private readonly SeoService $seo,
        private readonly SettingsService $settings,
    ) {
    }

    public function index(string $locale): View
    {
        $allGuides = $this->guides->all($locale);
        $breadcrumbSchema = $this->seo->breadcrumbSchema([
            ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
            ['name' => __('store.nav.guides'), 'url' => route('store.guides', ['locale' => $locale])],
        ]);

        return view('store.guides.index', [
            'guides' => $allGuides,
            'breadcrumbSchema' => $breadcrumbSchema,
        ]);
    }

    public function show(string $locale, string $slug): View
    {
        $guide = $this->guides->findBySlug($slug, $locale);
        abort_unless($guide !== null, 404);

        $keywords = $guide['category_keywords'] ?? [];
        $matchedCategory = Category::query()
            ->active()
            ->get()
            ->first(function (Category $cat) use ($keywords): bool {
                $haystack = strtolower($cat->slug . ' ' . $cat->t('name', 'en'));
                foreach ($keywords as $kw) {
                    if (str_contains($haystack, strtolower((string) $kw))) {
                        return true;
                    }
                }

                return false;
            });

        $recommendedProducts = collect();
        if ($matchedCategory) {
            $recommendedProducts = Product::query()
                ->active()
                ->where('category_id', $matchedCategory->id)
                ->with('category')
                ->withCount('availableInventory')
                ->orderByDesc('is_featured')
                ->orderBy('price_usd')
                ->limit(4)
                ->get();
        }

        $url = route('store.guides.show', ['locale' => $locale, 'slug' => $slug]);
        $brandName = $this->settings->brandName();

        return view('store.guides.show', [
            'guide' => $guide,
            'matchedCategory' => $matchedCategory,
            'recommendedProducts' => $recommendedProducts,
            'relatedGuides' => $this->guides->related($slug, $locale, 3),
            'articleSchema' => $this->seo->articleSchema($guide, $locale, $brandName, $url),
            'faqSchema' => $this->seo->faqSchema($guide['faqs'] ?? []),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => __('store.nav.guides'), 'url' => route('store.guides', ['locale' => $locale])],
                ['name' => $guide['title'], 'url' => $url],
            ]),
        ]);
    }
}
