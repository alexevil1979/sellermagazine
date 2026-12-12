<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $locales = array_keys(config('store.locales', ['en' => []]));
        $categories = Category::query()->active()->get(['slug', 'updated_at']);
        $products = Product::query()->active()->get(['slug', 'updated_at']);

        $staticRoutes = [
            'store.home',
            'store.catalog',
            'store.how-to-buy',
            'store.faq',
            'store.contacts',
            'store.privacy',
            'store.terms',
            'store.refunds',
        ];

        $urls = [];

        foreach ($locales as $locale) {
            foreach ($staticRoutes as $routeName) {
                $urls[] = [
                    'loc' => route($routeName, ['locale' => $locale]),
                    'lastmod' => now()->toAtomString(),
                ];
            }

            foreach ($categories as $category) {
                $urls[] = [
                    'loc' => route('store.category', ['locale' => $locale, 'categorySlug' => $category->slug]),
                    'lastmod' => ($category->updated_at ?? now())->toAtomString(),
                ];
            }

            foreach ($products as $product) {
                $urls[] = [
                    'loc' => route('store.product', ['locale' => $locale, 'slug' => $product->slug]),
                    'lastmod' => ($product->updated_at ?? now())->toAtomString(),
                ];
            }
        }

        $xml = view('seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $adminPath = trim((string) config('admin.path', 'admin'), '/');

        $lines = [
            'User-agent: *',
            "Disallow: /{$adminPath}/",
            'Disallow: /api/',
            'Disallow: /*/account',
            'Disallow: /*/orders/',
            'Disallow: /*/checkout/',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
