<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Seo\SeoService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly SeoService $seo,
    ) {
    }

    public function howToBuy(string $locale): View
    {
        return view('store.pages.how-to-buy', [
            'howToSchema' => $this->seo->howToSchema(
                (string) __('store.sections.how_to_buy_title'),
                (array) __('store.how_steps')
            ),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => __('store.nav.how_to_buy'), 'url' => route('store.how-to-buy', ['locale' => $locale])],
            ]),
        ]);
    }

    public function faq(string $locale): View
    {
        return view('store.pages.faq', [
            'faqSchema' => $this->seo->faqSchema((array) __('store.faq_items')),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => __('store.nav.faq'), 'url' => route('store.faq', ['locale' => $locale])],
            ]),
        ]);
    }

    public function about(string $locale): View
    {
        $stats = [
            'products' => Product::query()->active()->count(),
            'categories' => Category::query()->active()->whereHas('products', fn ($q) => $q->where('is_active', true))->count(),
            'regions' => max(1, Product::query()->active()->distinct('region')->count('region')),
        ];

        return view('store.pages.about', [
            'stats' => $stats,
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => __('store.nav.about'), 'url' => route('store.about', ['locale' => $locale])],
            ]),
        ]);
    }

    public function security(string $locale): View
    {
        return view('store.pages.security', [
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => __('store.nav.security'), 'url' => route('store.security', ['locale' => $locale])],
            ]),
        ]);
    }

    public function privacy(string $locale): View
    {
        return view('store.pages.legal', [
            'pageType' => 'privacy',
            'pageTitle' => __('store.legal.privacy_title'),
            'pageBody' => __('store.legal.privacy_body'),
            'sections' => (array) __('store.legal.privacy_sections'),
            'lastUpdated' => date('Y-m-d'),
        ]);
    }

    public function terms(string $locale): View
    {
        return view('store.pages.legal', [
            'pageType' => 'terms',
            'pageTitle' => __('store.legal.terms_title'),
            'pageBody' => __('store.legal.terms_body'),
            'sections' => (array) __('store.legal.terms_sections'),
            'lastUpdated' => date('Y-m-d'),
        ]);
    }

    public function refunds(string $locale): View
    {
        return view('store.pages.legal', [
            'pageType' => 'refunds',
            'pageTitle' => __('store.legal.refunds_title'),
            'pageBody' => __('store.legal.refunds_body'),
            'sections' => (array) __('store.legal.refunds_sections'),
            'lastUpdated' => date('Y-m-d'),
        ]);
    }
}
