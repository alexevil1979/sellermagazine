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
        $title = (string) __('legal.privacy_title');

        return view('store.pages.legal', [
            'pageType' => 'privacy',
            'pageTitle' => $title,
            'pageBody' => __('legal.privacy_intro', ['brand' => config('store.brand_name'), 'url' => url('/')]),
            'sections' => (array) __('legal.privacy_sections'),
            'lastUpdated' => (string) __('legal.effective_date'),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => $title, 'url' => route('store.privacy', ['locale' => $locale])],
            ]),
        ]);
    }

    public function terms(string $locale): View
    {
        $title = (string) __('legal.terms_title');

        return view('store.pages.legal', [
            'pageType' => 'terms',
            'pageTitle' => $title,
            'pageBody' => __('legal.terms_intro', ['brand' => config('store.brand_name'), 'url' => url('/')]),
            'sections' => (array) __('legal.terms_sections'),
            'lastUpdated' => (string) __('legal.effective_date'),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => $title, 'url' => route('store.terms', ['locale' => $locale])],
            ]),
        ]);
    }

    public function refunds(string $locale): View
    {
        $title = (string) __('legal.refunds_title');

        return view('store.pages.legal', [
            'pageType' => 'refunds',
            'pageTitle' => $title,
            'pageBody' => __('legal.refunds_intro', ['brand' => config('store.brand_name'), 'url' => url('/')]),
            'sections' => (array) __('legal.refunds_sections'),
            'lastUpdated' => (string) __('legal.effective_date'),
            'breadcrumbSchema' => $this->seo->breadcrumbSchema([
                ['name' => __('store.nav.home'), 'url' => route('store.home', ['locale' => $locale])],
                ['name' => $title, 'url' => route('store.refunds', ['locale' => $locale])],
            ]),
        ]);
    }
}
