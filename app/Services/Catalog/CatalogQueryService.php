<?php

namespace App\Services\Catalog;

use App\Enums\DeliveryMode;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CatalogQueryService
{
    /**
     * Keyword mappings for thematic catalog sections.
     * Categories and counts are always loaded dynamically from the database.
     *
     * @var array<string, list<string>>
     */
    private const SECTION_KEYWORDS = [
        'games' => [
            'steam', 'playstation', 'psn', 'xbox', 'nintendo', 'roblox', 'minecraft',
            'battle', 'blizzard', 'valorant', 'fortnite', 'pubg', 'genshin', 'free-fire',
            'free fire', 'freefire', 'mobile-legends', 'mlbb', 'mla-', 'brawl', 'ea-play',
            'epic', 'riot', 'game', 'gaming', 'warcraft', 'call-of-duty', 'fifa', 'fc-',
            'fc 26', 'fc26', 'honkai', 'star rail', 'hsr-', 'stumble', 'counter-strike',
            'league of legends', 'lol-', 'arena breakout', 'abreak', 'marvel rivals', 'marv-',
            'punishing gray raven', 'pgr-', 'zenless', 'zzz-', 'wuthering', 'wuwa-', 'nikke',
            'delta force', 'deltaf-', 'afk journey', 'afkjourney', 'deepspace', 'loved-',
            'magic chess', 'mcgogo-', 'honor of kings', 'hok-',
        ],
        'gift_cards' => [
            'gift', 'apple', 'itunes', 'google-play', 'google', 'amazon', 'razer',
            'ea-gift', 'card', 'voucher', 'top-up', 'topup', 'prepaid', 'visa', 'mastercard',
            'paysafe', 'skrill', 'cash', 'wallet', 'binance',
        ],
        'subscriptions' => [
            'chatgpt', 'openai', 'netflix', 'spotify', 'youtube', 'discord', 'nitro',
            'exitlag', 'game-pass', 'gamepass', 'plus', 'subscription', 'adobe', 'canva',
            'microsoft', 'office', 'vpn', 'icloud', 'crunchyroll', 'twitch', 'duolingo', 'claude',
            'midjourney', 'notion', 'zoom', 'capcut',
        ],
        'telegram' => [
            'telegram', 'stars', 'tg-', 'ton',
        ],
        'esim' => [
            'esim', 'e-sim', 'sim', 'roaming', 'travel-data',
        ],
    ];

    /**
     * @return list<array{key: string, label: string, count: int, categories_count: int}>
     */
    public function thematicSections(string $locale = 'en'): array
    {
        $categories = Category::query()
            ->active()
            ->withCount(['products as active_products_count' => fn (Builder $q) => $q->where('is_active', true)])
            ->get()
            ->filter(fn (Category $c): bool => (int) $c->active_products_count > 0)
            ->values();

        $totalProducts = (int) $categories->sum('active_products_count');
        $sections = [];

        foreach (['games', 'gift_cards', 'subscriptions', 'telegram', 'esim'] as $sectionKey) {
            $matched = $categories->filter(fn (Category $c): bool => $this->categoryMatchesSection($c, $sectionKey));
            $sections[] = [
                'key' => $sectionKey,
                'label' => trans("telegram.sections.{$sectionKey}", [], $locale),
                'count' => (int) $matched->sum('active_products_count'),
                'categories_count' => $matched->count(),
            ];
        }

        $sections[] = [
            'key' => 'all',
            'label' => trans('telegram.sections.all', [], $locale),
            'count' => $totalProducts,
            'categories_count' => $categories->count(),
        ];

        return $sections;
    }

    /**
     * @return Collection<int, array{id: int, slug: string, name: string, count: int, logo_url: ?string}>
     */
    public function categories(?string $section = null, string $locale = 'en'): Collection
    {
        $all = Category::query()
            ->active()
            ->withCount(['products as active_products_count' => fn (Builder $q) => $q->where('is_active', true)])
            ->get()
            ->filter(fn (Category $c): bool => (int) $c->active_products_count > 0)
            ->values();

        if ($section !== null && $section !== '' && $section !== 'all' && isset(self::SECTION_KEYWORDS[$section])) {
            $all = $all->filter(fn (Category $c): bool => $this->categoryMatchesSection($c, $section))->values();
        }

        return $all->map(fn (Category $c): array => [
            'id' => (int) $c->id,
            'slug' => $c->slug,
            'name' => (string) $c->t('name', $locale),
            'count' => (int) $c->active_products_count,
            'logo_url' => $c->logo_url,
        ]);
    }

    /**
     * @return Collection<int, string>
     */
    public function regions(?string $section = null, ?int $categoryId = null): Collection
    {
        $query = Product::query()->active();

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        } elseif ($section !== null && $section !== '' && $section !== 'all' && isset(self::SECTION_KEYWORDS[$section])) {
            $catIds = $this->categoryIdsForSection($section);
            if ($catIds === []) {
                return collect();
            }
            $query->whereIn('category_id', $catIds);
        }

        return $query->distinct()->orderBy('region')->pluck('region')->filter()->values();
    }

    /**
     * @return array{regions: list<string>, data_tiers: list<string>, validity_days: list<int>, plan_types: list<array{key: string, label: string}>}
     */
    public function esimFacets(string $locale = 'en'): array
    {
        $esimCategoryIds = $this->categoryIdsForSection('esim');
        if ($esimCategoryIds === []) {
            return [
                'regions' => [],
                'data_tiers' => [],
                'validity_days' => [],
                'plan_types' => [
                    ['key' => 'data_only', 'label' => trans('telegram.catalog.esim_data_only', [], $locale)],
                    ['key' => 'data_voice_sms', 'label' => trans('telegram.catalog.esim_data_voice_sms', [], $locale)],
                ],
            ];
        }

        $rows = Product::query()
            ->active()
            ->whereIn('category_id', $esimCategoryIds)
            ->select(['region', 'name', 'denomination'])
            ->limit(2500)
            ->get();

        $regions = $rows->pluck('region')->filter()->unique()->sort()->values()->all();
        $foundData = [];
        $foundDays = [];
        $hasVoice = false;

        foreach ($rows as $row) {
            $text = strtolower((string) $row->t('name', 'en') . ' ' . ($row->denomination ?? ''));
            if (str_contains($text, 'unlimited')) {
                $foundData['unlimited'] = true;
            }
            if (preg_match('/(\d+)\s*gb/i', $text, $m)) {
                $gb = (int) $m[1];
                if ($gb <= 1) {
                    $foundData['1gb'] = true;
                } elseif ($gb <= 3) {
                    $foundData['3gb'] = true;
                } elseif ($gb <= 5) {
                    $foundData['5gb'] = true;
                } elseif ($gb <= 10) {
                    $foundData['10gb'] = true;
                } else {
                    $foundData['20gb+'] = true;
                }
            }
            if (preg_match('/(\d+)\s*(?:days?|d)\b/i', $text, $m)) {
                $days = (int) $m[1];
                if (in_array($days, [7, 15, 30, 60, 90], true)) {
                    $foundDays[$days] = $days;
                }
            }
            if (str_contains($text, 'voice') || str_contains($text, 'sms') || str_contains($text, 'call')) {
                $hasVoice = true;
            }
        }

        $dataOrder = ['1gb', '3gb', '5gb', '10gb', '20gb+', 'unlimited'];
        $dataTiers = array_values(array_filter($dataOrder, fn (string $k) => isset($foundData[$k])));
        sort($foundDays);

        $planTypes = [
            ['key' => 'data_only', 'label' => trans('telegram.catalog.esim_data_only', [], $locale)],
        ];
        if ($hasVoice) {
            $planTypes[] = ['key' => 'data_voice_sms', 'label' => trans('telegram.catalog.esim_data_voice_sms', [], $locale)];
        }

        return [
            'regions' => $regions,
            'data_tiers' => $dataTiers,
            'validity_days' => array_values($foundDays),
            'plan_types' => $planTypes,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function search(array $filters = [], string $locale = 'en', int $perPage = 12, int $page = 1): LengthAwarePaginator
    {
        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);

        $query = Product::query()
            ->active()
            ->with('category')
            ->withCount('availableInventory');

        $section = isset($filters['section']) ? trim((string) $filters['section']) : '';
        if ($section !== '' && $section !== 'all' && isset(self::SECTION_KEYWORDS[$section])) {
            $catIds = $this->categoryIdsForSection($section);
            if ($catIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('category_id', $catIds);
            }
        }

        if (! empty($filters['category'])) {
            $catValue = $filters['category'];
            if (is_numeric($catValue)) {
                $query->where('category_id', (int) $catValue);
            } else {
                $slug = trim((string) $catValue);
                $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug));
            }
        }

        if (! empty($filters['region'])) {
            $query->where('region', trim((string) $filters['region']));
        }

        if (! empty($filters['in_stock'])) {
            $query->where(function (Builder $sub) {
                $sub->where('delivery_mode', DeliveryMode::FkWalletApi->value)
                    ->orWhere(function (Builder $auto) {
                        $auto->where('delivery_mode', DeliveryMode::Auto->value)
                            ->whereHas('availableInventory');
                    })->orWhere(function (Builder $manual) {
                        $manual->where('delivery_mode', DeliveryMode::Manual->value)
                            ->where('manual_in_stock', true);
                    });
            });
        }

        if (! empty($filters['instant_only'])) {
            $query->whereIn('delivery_mode', [DeliveryMode::Auto->value, DeliveryMode::FkWalletApi->value]);
        }

        if (! empty($filters['delivery_mode'])) {
            $mode = trim((string) $filters['delivery_mode']);
            if ($mode === 'instant') {
                $query->whereIn('delivery_mode', [DeliveryMode::Auto->value, DeliveryMode::FkWalletApi->value]);
            } elseif (in_array($mode, [DeliveryMode::Auto->value, DeliveryMode::Manual->value, DeliveryMode::FkWalletApi->value], true)) {
                $query->where('delivery_mode', $mode);
            }
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $query->where('price_usd', '>=', max(0, (float) $filters['min_price']));
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $query->where('price_usd', '<=', max(0, (float) $filters['max_price']));
        }

        if (! empty($filters['product_type'])) {
            $type = mb_strtolower(trim((string) $filters['product_type']));
            $query->where(function (Builder $sub) use ($type) {
                $sub->whereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$type}%"])
                    ->orWhereHas('category', fn (Builder $cat) => $cat->whereRaw('LOWER(slug) LIKE ?', ["%{$type}%"]));
            });
        }

        if (! empty($filters['esim_data'])) {
            $dataFilter = strtolower(trim((string) $filters['esim_data']));
            if ($dataFilter === 'unlimited') {
                $query->whereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ['%unlimited%']);
            } elseif ($dataFilter === '20gb+') {
                $query->where(function (Builder $sub) {
                    foreach ([20, 25, 30, 50, 100] as $gb) {
                        $sub->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$gb}gb%"])
                            ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$gb} gb%"]);
                    }
                });
            } elseif (preg_match('/^(\d+)gb$/', $dataFilter, $m)) {
                $gb = $m[1];
                $query->where(function (Builder $sub) use ($gb) {
                    $sub->whereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$gb}gb%"])
                        ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$gb} gb%"])
                        ->orWhereRaw('LOWER(COALESCE(denomination, \'\')) LIKE ?', ["%{$gb}gb%"]);
                });
            }
        }

        if (! empty($filters['esim_days']) && is_numeric($filters['esim_days'])) {
            $days = (int) $filters['esim_days'];
            $query->where(function (Builder $sub) use ($days) {
                $sub->whereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$days} day%"])
                    ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$days}day%"])
                    ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ["%{$days}d%"]);
            });
        }

        if (! empty($filters['esim_plan'])) {
            $plan = strtolower(trim((string) $filters['esim_plan']));
            if ($plan === 'data_voice_sms') {
                $query->where(function (Builder $sub) {
                    $sub->whereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ['%voice%'])
                        ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ['%sms%'])
                        ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', ['%call%']);
                });
            } elseif ($plan === 'data_only') {
                $query->whereRaw('LOWER(CAST(name AS CHAR)) NOT LIKE ?', ['%voice%'])
                    ->whereRaw('LOWER(CAST(name AS CHAR)) NOT LIKE ?', ['%sms%']);
            }
        }

        $searchTerm = isset($filters['q']) ? mb_strtolower(trim((string) $filters['q'])) : '';
        if ($searchTerm !== '') {
            $like = '%' . $searchTerm . '%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->whereRaw('LOWER(sku) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(region) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(denomination, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', [$like])
                    ->orWhereHas('category', function (Builder $cat) use ($like) {
                        $cat->whereRaw('LOWER(slug) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(CAST(name AS CHAR)) LIKE ?', [$like]);
                    });
            });
        }

        $sort = strtolower(trim((string) ($filters['sort'] ?? 'popular')));
        match ($sort) {
            'price_asc' => $query->orderBy('price_usd', 'asc')->orderBy('id', 'asc'),
            'price_desc' => $query->orderBy('price_usd', 'desc')->orderBy('id', 'desc'),
            'relevance' => $searchTerm !== ''
                ? $query->orderByRaw('CASE WHEN LOWER(sku) = ? THEN 0 WHEN LOWER(sku) LIKE ? THEN 1 WHEN LOWER(CAST(name AS CHAR)) LIKE ? THEN 2 ELSE 3 END', [$searchTerm, $searchTerm . '%', '%' . $searchTerm . '%'])
                    ->orderByDesc('is_featured')
                    ->orderBy('sort_order')
                : $query->orderByDesc('is_featured')->orderBy('sort_order'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('id'),
        };

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * @return Collection<int, Product>
     */
    public function popular(int $limit = 10): Collection
    {
        return Product::query()
            ->active()
            ->with('category')
            ->withCount('availableInventory')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(max(1, min(30, $limit)))
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function related(Product $product, int $limit = 6): Collection
    {
        return Product::query()
            ->active()
            ->where('id', '!=', $product->id)
            ->where(function (Builder $sub) use ($product) {
                $sub->where('category_id', $product->category_id)
                    ->orWhere('region', $product->region);
            })
            ->with('category')
            ->withCount('availableInventory')
            ->orderByRaw('CASE WHEN category_id = ? AND region = ? THEN 0 WHEN category_id = ? THEN 1 ELSE 2 END', [
                $product->category_id,
                $product->region,
                $product->category_id,
            ])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(max(1, min(12, $limit)))
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function formatProduct(Product $product, string $locale = 'en', bool $detailed = false): array
    {
        $isInstant = in_array($product->delivery_mode, [DeliveryMode::Auto, DeliveryMode::FkWalletApi], true);
        $inStock = $product->isInStock();

        $payload = [
            'id' => (int) $product->id,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'name' => (string) $product->t('name', $locale),
            'category_id' => (int) $product->category_id,
            'category_slug' => $product->category?->slug,
            'category_name' => (string) ($product->category?->t('name', $locale) ?? ''),
            'region' => $product->region,
            'denomination' => $product->denomination,
            'price_usd' => number_format((float) $product->price_usd, 2, '.', ''),
            'image_url' => $product->displayImageUrl(),
            'delivery_mode' => $product->delivery_mode->value,
            'is_instant' => $isInstant,
            'delivery_badge' => $isInstant ? 'instant' : 'manual',
            'delivery_label' => trans(
                $isInstant ? 'telegram.product.delivery_instant' : 'telegram.product.delivery_manual',
                [],
                $locale
            ),
            'in_stock' => $inStock,
            'available_count' => $product->availableStockCount(),
            'required_fields' => is_array($product->required_fields) ? array_values($product->required_fields) : [],
        ];

        if ($detailed) {
            $payload['description'] = (string) $product->t('description', $locale);
            $payload['region_restrictions'] = (string) $product->t('region_restrictions', $locale);
            $payload['activation_instructions'] = (string) $product->t('activation_instructions', $locale);
            $payload['delivery_note'] = trans(
                $isInstant ? 'telegram.product.delivery_instant_note' : 'telegram.product.delivery_manual_note',
                [],
                $locale
            );
        }

        return $payload;
    }

    /**
     * @return list<int>
     */
    private function categoryIdsForSection(string $section): array
    {
        if (! isset(self::SECTION_KEYWORDS[$section])) {
            return [];
        }

        return Category::query()
            ->active()
            ->get()
            ->filter(fn (Category $c): bool => $this->categoryMatchesSection($c, $section))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    private function categoryMatchesSection(Category $category, string $section): bool
    {
        $keywords = self::SECTION_KEYWORDS[$section] ?? [];
        if ($keywords === []) {
            return false;
        }

        $haystack = strtolower(
            $category->slug . ' ' . $category->t('name', 'en') . ' ' . $category->t('name', 'ru')
        );

        foreach ($keywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
