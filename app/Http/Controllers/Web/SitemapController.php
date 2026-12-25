<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Seo\GuideRepository;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SitemapController extends Controller
{
    private const PRODUCTS_PER_CHUNK = 2500;
    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(
        private readonly GuideRepository $guides,
    ) {
    }

    public function sitemap(): Response
    {
        $locales = array_keys(config('store.locales', ['en' => []]));
        $activeProductCount = Product::query()->active()->count();

        // Small catalog (< ~1,000 URLs): serve direct <urlset> (fast & test-compatible)
        if ($activeProductCount * count($locales) <= 1000) {
            return $this->xmlResponse($this->rememberXml('seo:sitemap:full', function () use ($locales): string {
                $urls = array_merge(
                    $this->buildStaticUrls($locales),
                    $this->buildCategoryUrls($locales),
                    $this->buildGuideUrls($locales),
                    $this->buildProductUrls($locales)
                );

                return view('seo.sitemap', ['urls' => $urls])->render();
            }));
        }

        // Large catalog (e.g., 7,150+ products): serve lightweight <sitemapindex>
        $xml = $this->rememberXml('seo:sitemap:index', function () use ($locales, $activeProductCount): string {
            $lastmod = now()->toAtomString();
            $sitemaps = [
                ['loc' => route('seo.sitemap.static'), 'lastmod' => $lastmod],
                ['loc' => route('seo.sitemap.categories'), 'lastmod' => $lastmod],
                ['loc' => route('seo.sitemap.guides'), 'lastmod' => $lastmod],
            ];

            $pages = max(1, (int) ceil($activeProductCount / self::PRODUCTS_PER_CHUNK));
            foreach ($locales as $locale) {
                for ($page = 1; $page <= $pages; $page++) {
                    $sitemaps[] = [
                        'loc' => route('seo.sitemap.products', ['locale' => $locale, 'page' => $page]),
                        'lastmod' => $lastmod,
                    ];
                }
            }

            return view('seo.sitemap-index', ['sitemaps' => $sitemaps])->render();
        });

        return $this->xmlResponse($xml);
    }

    public function staticSitemap(): Response
    {
        $locales = array_keys(config('store.locales', ['en' => []]));
        $xml = $this->rememberXml('seo:sitemap:static', function () use ($locales): string {
            return view('seo.sitemap', ['urls' => $this->buildStaticUrls($locales)])->render();
        });

        return $this->xmlResponse($xml);
    }

    public function categoriesSitemap(): Response
    {
        $locales = array_keys(config('store.locales', ['en' => []]));
        $xml = $this->rememberXml('seo:sitemap:categories', function () use ($locales): string {
            return view('seo.sitemap', ['urls' => $this->buildCategoryUrls($locales)])->render();
        });

        return $this->xmlResponse($xml);
    }

    public function guidesSitemap(): Response
    {
        $locales = array_keys(config('store.locales', ['en' => []]));
        $xml = $this->rememberXml('seo:sitemap:guides', function () use ($locales): string {
            return view('seo.sitemap', ['urls' => $this->buildGuideUrls($locales)])->render();
        });

        return $this->xmlResponse($xml);
    }

    public function productsSitemap(string $locale, int $page): Response
    {
        $locales = array_keys(config('store.locales', ['en' => []]));
        abort_unless(in_array($locale, $locales, true) && $page >= 1, 404);

        $xml = $this->rememberXml("seo:sitemap:products:{$locale}:{$page}", function () use ($locale, $page): string {
            $offset = ($page - 1) * self::PRODUCTS_PER_CHUNK;
            $products = Product::query()
                ->active()
                ->orderBy('id')
                ->offset($offset)
                ->limit(self::PRODUCTS_PER_CHUNK)
                ->get(['slug', 'updated_at']);

            $urls = [];
            foreach ($products as $product) {
                $urls[] = [
                    'loc' => route('store.product', ['locale' => $locale, 'slug' => $product->slug]),
                    'lastmod' => ($product->updated_at ?? now())->toAtomString(),
                ];
            }

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return $this->xmlResponse($xml);
    }

    public function robots(): Response
    {
        if (config('store.noindex_site', false)) {
            return response("User-agent: *\nDisallow: /\n", 200)
                ->header('Content-Type', 'text/plain; charset=UTF-8')
                ->header('Cache-Control', 'public, max-age=300');
        }

        $adminPath = trim((string) config('admin.path', 'admin'), '/');

        $lines = [
            'User-agent: *',
            "Disallow: /{$adminPath}/",
            'Disallow: /api/',
            'Disallow: /*/account',
            'Disallow: /*/orders/',
            'Disallow: /*/checkout/',
            'Disallow: /*/login',
            'Disallow: /*/register',
            'Disallow: /*/order-lookup',
            'Disallow: /*/payment/',
            'Disallow: /*?q=',
            'Disallow: /*?sort=',
            'Disallow: /*?in_stock=',
            'Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&yclid&gclid&fbclid',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    /**
     * @param  array<int, string>  $locales
     * @return array<int, array{loc: string, lastmod: string}>
     */
    private function buildStaticUrls(array $locales): array
    {
        $staticRoutes = [
            'store.home',
            'store.catalog',
            'store.how-to-buy',
            'store.faq',
            'store.contacts',
            'store.about',
            'store.security',
            'store.guides',
            'store.privacy',
            'store.terms',
            'store.refunds',
        ];

        $urls = [];
        $lastmod = now()->toAtomString();

        foreach ($locales as $locale) {
            foreach ($staticRoutes as $routeName) {
                $urls[] = [
                    'loc' => route($routeName, ['locale' => $locale]),
                    'lastmod' => $lastmod,
                ];
            }
        }

        return $urls;
    }

    /**
     * @param  array<int, string>  $locales
     * @return array<int, array{loc: string, lastmod: string}>
     */
    private function buildCategoryUrls(array $locales): array
    {
        $categories = Category::query()->active()->get(['id', 'slug', 'updated_at']);
        $regionPairs = Product::query()
            ->active()
            ->select('category_id', 'region', DB::raw('MAX(updated_at) as last_updated'))
            ->groupBy('category_id', 'region')
            ->get();

        $catById = $categories->keyBy('id');
        $urls = [];

        foreach ($locales as $locale) {
            foreach ($categories as $category) {
                $urls[] = [
                    'loc' => route('store.category', ['locale' => $locale, 'categorySlug' => $category->slug]),
                    'lastmod' => ($category->updated_at ?? now())->toAtomString(),
                ];
            }

            foreach ($regionPairs as $pair) {
                $cat = $catById->get($pair->category_id);
                if (! $cat || empty($pair->region)) {
                    continue;
                }
                $urls[] = [
                    'loc' => route('store.category.region', [
                        'locale' => $locale,
                        'categorySlug' => $cat->slug,
                        'region' => strtolower((string) $pair->region),
                    ]),
                    'lastmod' => $pair->last_updated
                        ? \Illuminate\Support\Carbon::parse($pair->last_updated)->toAtomString()
                        : now()->toAtomString(),
                ];
            }
        }

        return $urls;
    }

    /**
     * @param  array<int, string>  $locales
     * @return array<int, array{loc: string, lastmod: string}>
     */
    private function buildGuideUrls(array $locales): array
    {
        $urls = [];
        $slugs = $this->guides->slugs();
        $lastmod = now()->toAtomString();

        foreach ($locales as $locale) {
            foreach ($slugs as $slug) {
                $urls[] = [
                    'loc' => route('store.guides.show', ['locale' => $locale, 'slug' => $slug]),
                    'lastmod' => $lastmod,
                ];
            }
        }

        return $urls;
    }

    /**
     * @param  array<int, string>  $locales
     * @return array<int, array{loc: string, lastmod: string}>
     */
    private function buildProductUrls(array $locales): array
    {
        $products = Product::query()->active()->get(['slug', 'updated_at']);
        $urls = [];

        foreach ($locales as $locale) {
            foreach ($products as $product) {
                $urls[] = [
                    'loc' => route('store.product', ['locale' => $locale, 'slug' => $product->slug]),
                    'lastmod' => ($product->updated_at ?? now())->toAtomString(),
                ];
            }
        }

        return $urls;
    }

    private function rememberXml(string $cacheKey, callable $builder): string
    {
        if (app()->environment('testing')) {
            return $builder();
        }

        return (string) Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, $builder);
    }

    private function xmlResponse(string $xml): Response
    {
        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
