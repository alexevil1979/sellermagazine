<?php

namespace App\Services\Catalog;

use App\Enums\DeliveryMode;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Audit\AuditLogService;
use App\Services\FKWallet\FKWalletOnlineProductsClient;
use App\Services\Seo\CatalogLocalizationService;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class FKWalletCatalogSyncService
{
    public const PROVIDER = 'fkwallet';

    public function __construct(
        private readonly FKWalletOnlineProductsClient $client,
        private readonly SettingsService $settings,
        private readonly AuditLogService $auditLogService,
        private readonly CatalogLocalizationService $localizer,
    ) {
    }

    /**
     * Synchronize categories and digital products from FKWallet.io Online Products v1 API.
     *
     * @param  array<int, int>|null  $onlyRootIds
     * @return array{
     *     usd_course: float,
     *     categories_synced: int,
     *     leaf_categories_queried: int,
     *     products_created: int,
     *     products_updated: int,
     *     products_skipped: int,
     *     products_deactivated: int,
     *     errors: int
     * }
     */
    public function sync(?array $onlyRootIds = null, ?int $limitLeaves = null, ?callable $onProgress = null): array
    {
        @set_time_limit(300);

        $usdCourse = $this->resolveUsdCourse();
        $this->settings->set('catalog.fkwallet_usd_rate', (string) $usdCourse, 'catalog');

        $globalMarkup = (float) $this->settings->get('catalog.fkwallet_markup_percent', '10');
        $fixedMarkupUsd = (float) $this->settings->get('catalog.fkwallet_fixed_markup_usd', '0');
        $excludedRootIds = $onlyRootIds !== null
            ? []
            : $this->parseIntList((string) $this->settings->get('catalog.fkwallet_excluded_root_ids', '1,825,826'));

        $supplier = $this->ensureSupplier();
        $apiCategories = $this->client->getCategories();

        $byId = [];
        $hasChildren = [];
        foreach ($apiCategories as $cat) {
            if (! is_array($cat) || empty($cat['id'])) {
                continue;
            }
            $id = (int) $cat['id'];
            $byId[$id] = $cat;
            $parentId = $cat['parent_id'] ?? null;
            if ($parentId !== null) {
                $hasChildren[(int) $parentId] = true;
            }
        }

        // Determine root categories to include
        $rootModels = [];
        foreach ($byId as $id => $cat) {
            if (($cat['parent_id'] ?? null) !== null) {
                continue;
            }
            if ($onlyRootIds !== null && ! in_array($id, $onlyRootIds, true)) {
                continue;
            }
            if ($excludedRootIds !== [] && in_array($id, $excludedRootIds, true)) {
                continue;
            }

            $rootModels[$id] = $this->upsertRootCategory($cat);
        }

        // Collect all leaf categories belonging to included roots
        $leafToRootId = [];
        foreach ($byId as $id => $cat) {
            if (isset($hasChildren[$id])) {
                continue; // not a leaf
            }
            $root = $this->findRootCategory($id, $byId);
            if ($root === null) {
                continue;
            }
            $rootId = (int) $root['id'];
            if (! isset($rootModels[$rootId])) {
                continue;
            }
            $leafToRootId[$id] = $rootId;
        }

        $leafIds = array_keys($leafToRootId);
        if ($limitLeaves !== null && $limitLeaves > 0) {
            $leafIds = array_slice($leafIds, 0, $limitLeaves);
        }

        if ($onProgress !== null) {
            $onProgress(count($rootModels), count($leafIds));
        }

        $batchResult = $this->client->getCategoryProductsBatch($leafIds, 10);
        $productsByCategory = $batchResult['products_by_category'];
        $errors = $batchResult['errors'];

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $seenExternalIds = [];
        $featuredRootsAssigned = [];
        $featuredLimit = 12;
        $now = now();

        $priorityFeaturedSlugs = [1, 701, 11, 19, 85, 82, 15, 40, 12, 662, 398, 953, 2, 26];

        foreach ($productsByCategory as $leafId => $items) {
            $rootId = $leafToRootId[(int) $leafId] ?? null;
            if ($rootId === null || ! isset($rootModels[$rootId])) {
                continue;
            }

            $rootModel = $rootModels[$rootId];
            $leafCat = $byId[(int) $leafId] ?? [];
            $rootCat = $byId[$rootId] ?? $leafCat;

            foreach ($items as $item) {
                if (! is_array($item) || empty($item['id'])) {
                    continue;
                }

                $externalId = (string) $item['id'];
                $seenExternalIds[] = $externalId;

                $priceRaw = (float) ($item['price'] ?? 0);
                if ($priceRaw <= 0) {
                    $skipped++;
                    continue;
                }

                $currency = strtoupper($this->toScalarString($item['currency'] ?? 'RUB') ?: 'RUB');
                $costUsd = $this->convertToUsd($priceRaw, $currency, $usdCourse);
                $region = $this->detectRegion($item, $leafCat, $rootCat);

                $enName = $this->normalizeBrand($this->cleanText($this->toScalarString($item['name_en'] ?? $item['name_ru'] ?? "Product {$externalId}")));
                $ruName = $this->normalizeBrand($this->cleanText($this->toScalarString($item['name_ru'] ?? $enName)));
                $denomination = $this->extractDenomination($enName, $ruName);

                $rawEnDesc = $this->cleanText($this->toScalarString($item['description_en'] ?? $item['description_ru'] ?? ''));
                $rawRuDesc = $this->cleanText($this->toScalarString($item['description_ru'] ?? $rawEnDesc));
                $localizedProdNames = $this->localizer->localizeProductNames($enName, $ruName);
                $catNames = is_array($rootModel->name)
                    ? $rootModel->name
                    : $this->localizer->localizeCategoryNames($rootModel->t('name', 'en'), $rootModel->t('name', 'ru'));
                $localizedProdDescs = $this->localizer->buildProductDescriptions(
                    $localizedProdNames,
                    $catNames,
                    $region,
                    $rawEnDesc,
                    $rawRuDesc
                );

                $enHelp = $this->cleanText($this->toScalarString($item['help_description_en'] ?? $item['help_description_ru'] ?? ''));
                $ruHelp = $this->cleanText($this->toScalarString($item['help_description_ru'] ?? $enHelp));

                $regionRestrictions = $this->localizer->buildRegionRestrictions($region);

                $existing = Product::query()
                    ->withTrashed()
                    ->where('external_provider', self::PROVIDER)
                    ->where('external_id', $externalId)
                    ->first();

                $markup = $existing?->markup_percent_override !== null
                    ? (float) $existing->markup_percent_override
                    : $globalMarkup;

                $priceUsd = max(0.01, round($costUsd * (1 + ($markup / 100)) + $fixedMarkupUsd, 2));

                $isFeatured = $existing?->is_featured ?? false;
                if (
                    $existing === null
                    && count($featuredRootsAssigned) < $featuredLimit
                    && ! isset($featuredRootsAssigned[$rootId])
                    && (in_array($rootId, $priorityFeaturedSlugs, true) || count($featuredRootsAssigned) < 8)
                ) {
                    $isFeatured = true;
                    $featuredRootsAssigned[$rootId] = true;
                }

                $imageUrl = $item['logo'] ?? $leafCat['logo'] ?? $rootCat['logo'] ?? null;
                $fields = $this->normalizeFields($item['fields'] ?? []);

                $attributes = [
                    'category_id' => $rootModel->id,
                    'supplier_id' => $supplier->id,
                    'external_provider' => self::PROVIDER,
                    'external_id' => $externalId,
                    'external_category_id' => (string) $leafId,
                    'sku' => 'FKW-' . $externalId,
                    'slug' => $existing?->slug ?: $this->buildProductSlug($enName, $externalId),
                    'name' => $localizedProdNames,
                    'description' => $localizedProdDescs,
                    'activation_instructions' => ($enHelp !== '' || $ruHelp !== '')
                        ? $this->sixLocaleMap($enHelp ?: $ruHelp, $ruHelp ?: $enHelp)
                        : null,
                    'region' => $region,
                    'region_restrictions' => $regionRestrictions,
                    'denomination' => $denomination,
                    'price_usd' => number_format($priceUsd, 2, '.', ''),
                    'cost_usd' => number_format($costUsd, 2, '.', ''),
                    'external_price_currency' => $currency,
                    'external_price_raw' => number_format($priceRaw, 2, '.', ''),
                    'price_type' => strtoupper($this->toScalarString($item['price_type'] ?? 'FIXED') ?: 'FIXED'),
                    'min_amount' => isset($item['min_amount']) && is_numeric($item['min_amount']) ? (float) $item['min_amount'] : null,
                    'max_amount' => isset($item['max_amount']) && is_numeric($item['max_amount']) ? (float) $item['max_amount'] : null,
                    'required_fields' => $fields !== [] ? $fields : null,
                    'delivery_mode' => DeliveryMode::FkWalletApi,
                    'image_url' => is_string($imageUrl) && $imageUrl !== '' ? Str::limit($imageUrl, 500, '') : null,
                    'is_featured' => $isFeatured,
                    'is_active' => true,
                    'sort_order' => (int) ($item['sort'] ?? 100),
                    'is_demo' => false,
                    'last_synced_at' => $now,
                ];

                if ($existing) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }
                    $existing->update($attributes);
                    $updated++;
                } else {
                    Product::create($attributes);
                    $created++;
                }
            }
        }

        $deactivated = 0;
        if ($onlyRootIds === null && ($limitLeaves === null || $limitLeaves <= 0) && $seenExternalIds !== []) {
            $uniqueSeen = array_values(array_unique($seenExternalIds));
            $deactivated = Product::query()
                ->where('external_provider', self::PROVIDER)
                ->whereNotIn('external_id', $uniqueSeen)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // Deactivate FKWallet root categories that ended up with 0 active products
            Category::query()
                ->where('external_provider', self::PROVIDER)
                ->whereDoesntHave('products', fn ($q) => $q->where('is_active', true))
                ->update(['is_active' => false]);
        }

        $summary = [
            'usd_course' => $usdCourse,
            'categories_synced' => count($rootModels),
            'leaf_categories_queried' => count($leafIds),
            'products_created' => $created,
            'products_updated' => $updated,
            'products_skipped' => $skipped,
            'products_deactivated' => $deactivated,
            'errors' => $errors,
        ];

        $this->auditLogService->log(
            action: 'catalog.fkwallet_synced',
            newValues: $summary,
            actorType: auth()->check() ? 'user' : 'system',
            actor: auth()->user(),
        );

        $this->flushStorefrontCaches();

        return $summary;
    }

    private function resolveUsdCourse(): float
    {
        $currencies = $this->client->getCurrencies();

        foreach ($currencies as $row) {
            if (! is_array($row)) {
                continue;
            }
            $code = strtoupper((string) ($row['code'] ?? ''));
            $id = (int) ($row['id'] ?? 0);
            $course = (float) ($row['course'] ?? 0);

            if (($code === 'USD' || $id === 2) && $course > 0) {
                return $course;
            }
        }

        return 85.0;
    }

    private function convertToUsd(float $priceRaw, string $currency, float $usdCourse): float
    {
        $usd = match ($currency) {
            'USD', 'USDT' => $priceRaw,
            default => $priceRaw / max(1.0, $usdCourse),
        };

        return max(0.01, round($usd, 2));
    }

    private function ensureSupplier(): Supplier
    {
        $supplier = Supplier::query()
            ->withTrashed()
            ->where('name', 'FKWallet Online Products')
            ->first();

        if ($supplier) {
            if ($supplier->trashed()) {
                $supplier->restore();
            }
            if (! $supplier->is_active) {
                $supplier->update(['is_active' => true]);
            }

            return $supplier;
        }

        return Supplier::create([
            'name' => 'FKWallet Online Products',
            'contact_email' => 'support@fkwallet.io',
            'purchase_terms' => 'Automated wholesale fulfillment via FKWallet.io Online Products API v1.',
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $cat
     */
    private function upsertRootCategory(array $cat): Category
    {
        $externalId = $this->toScalarString($cat['id']);
        $enName = $this->normalizeBrand($this->cleanText($this->toScalarString($cat['name_en'] ?? $cat['name_ru'] ?? "Category {$externalId}")));
        $ruName = $this->normalizeBrand($this->cleanText($this->toScalarString($cat['name_ru'] ?? $enName)));
        $rawEnDesc = $this->cleanText($this->toScalarString($cat['description_en'] ?? $cat['description_ru'] ?? ''));
        $rawRuDesc = $this->cleanText($this->toScalarString($cat['description_ru'] ?? $rawEnDesc));
        $localizedCatNames = $this->localizer->localizeCategoryNames($enName, $ruName);
        $localizedCatDescs = $this->localizer->buildCategoryDescriptions($localizedCatNames, $rawEnDesc, $rawRuDesc);

        $existing = Category::query()
            ->where('external_provider', self::PROVIDER)
            ->where('external_id', $externalId)
            ->first();

        $slugBase = Str::slug($this->toScalarString($cat['slug'] ?? '') ?: $enName);
        if ($slugBase === '') {
            $slugBase = 'fk-cat';
        }
        $slug = $existing?->slug ?: (Str::limit($slugBase, 100, '') . '-' . $externalId);

        $payload = [
            'external_provider' => self::PROVIDER,
            'external_id' => $externalId,
            'slug' => $slug,
            'name' => $localizedCatNames,
            'description' => $localizedCatDescs,
            'icon' => $this->guessBootstrapIcon($enName, $slugBase),
            'logo_url' => is_string($cat['logo'] ?? null) && $cat['logo'] !== '' ? Str::limit($cat['logo'], 500, '') : null,
            'sort_order' => (int) ($cat['sort'] ?? 100),
            'is_active' => true,
        ];

        if ($existing) {
            $existing->update($payload);

            return $existing;
        }

        return Category::create($payload);
    }

    /**
     * @param  array<int, array<string, mixed>>  $byId
     * @return array<string, mixed>|null
     */
    private function findRootCategory(int $categoryId, array $byId): ?array
    {
        $visited = [];
        $current = $byId[$categoryId] ?? null;

        while (is_array($current)) {
            $cid = (int) $current['id'];
            if (isset($visited[$cid])) {
                return null;
            }
            $visited[$cid] = true;

            $parentId = $current['parent_id'] ?? null;
            if ($parentId === null) {
                return $current;
            }

            $current = $byId[(int) $parentId] ?? null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $leafCat
     * @param  array<string, mixed>  $rootCat
     */
    private function detectRegion(array $item, array $leafCat, array $rootCat): string
    {
        $haystacks = [
            $this->toScalarString($item['name_en'] ?? ''),
            $this->toScalarString($leafCat['name_en'] ?? ''),
            $this->toScalarString($item['name_ru'] ?? ''),
            $this->toScalarString($leafCat['name_ru'] ?? ''),
            $this->toScalarString($rootCat['name_en'] ?? ''),
        ];

        $knownCodes = [
            'TR', 'US', 'UK', 'GB', 'EU', 'RU', 'JP', 'DE', 'PL', 'KZ', 'AE', 'UAE', 'IN', 'BR',
            'FR', 'IT', 'ES', 'NL', 'CA', 'AU', 'HK', 'SG', 'ID', 'SA', 'UA', 'CN', 'MX', 'RO',
            'CZ', 'AT', 'BE', 'CH', 'PT', 'IE', 'LU', 'NZ', 'QA', 'SK', 'TH', 'MY', 'CL', 'CO', 'CIS',
        ];
        $codePattern = implode('|', $knownCodes);

        foreach ($haystacks as $text) {
            if ($text === '') {
                continue;
            }
            if (preg_match('/\b(Global|Worldwide|GL)\b/i', $text)) {
                return 'Global';
            }
            if (preg_match('/(?:^|[\s\|\(\)\/\-])(' . $codePattern . ')(?:$|[\s\|\(\)\/\-,])/u', $text, $m)) {
                $found = strtoupper($m[1]);
                if ($found === 'GB') {
                    return 'UK';
                }
                if ($found === 'UAE') {
                    return 'AE';
                }

                return $found;
            }
        }

        $joinedRu = implode(' ', $haystacks);
        $ruMap = [
            'СНГ' => 'CIS',
            'Россия' => 'RU',
            'Турция' => 'TR',
            'США' => 'US',
            'Великобритания' => 'UK',
            'Япония' => 'JP',
            'Европа' => 'EU',
            'Бразилия' => 'BR',
            'Индия' => 'IN',
            'Казахстан' => 'KZ',
        ];
        foreach ($ruMap as $needle => $code) {
            if (mb_stripos($joinedRu, $needle) !== false) {
                return $code;
            }
        }

        return 'Global';
    }

    private function extractDenomination(string $enName, string $ruName): ?string
    {
        $combined = $enName . ' ' . $ruName;

        if (preg_match('/(\$\s*\d+(?:[.,]\d+)?|\€\s*\d+(?:[.,]\d+)?|\£\s*\d+(?:[.,]\d+)?)/u', $combined, $m)) {
            return trim($m[1]);
        }

        if (preg_match('/\b(\d+(?:[.,]\d+)?\s*(?:USD|EUR|GBP|TRY|TL|RUB|PLN|JPY|CNY|KZT|AED|INR|BRL|AUD|CAD|SGD|HKD|NZD|CHF|MXN|SAR|IDR|MYR|THB|Stars|Star|V-Bucks|VP|RP|UC|Coins|Robux|Months?|Days?|GB|TB|MB|Звезд[а-я]*|мес\.?))\b/ui', $combined, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    /**
     * @param  mixed  $rawFields
     * @return array<int, array<string, mixed>>
     */
    private function normalizeFields(mixed $rawFields): array
    {
        if (! is_array($rawFields)) {
            return [];
        }

        $normalized = [];
        foreach ($rawFields as $field) {
            if (! is_array($field) || empty($field['key'])) {
                continue;
            }

            $rawInfo = $field['info'] ?? '';
            if (is_array($rawInfo)) {
                $infoText = '';
                foreach (['en', 'ru', 'text', 'description', 'hint', 'label'] as $infoKey) {
                    if (isset($rawInfo[$infoKey]) && is_scalar($rawInfo[$infoKey]) && trim((string) $rawInfo[$infoKey]) !== '') {
                        $infoText = trim((string) $rawInfo[$infoKey]);
                        break;
                    }
                }
            } else {
                $infoText = $this->toScalarString($rawInfo);
            }
            $infoText = (string) preg_replace('/\s*\^[^\s]*\$\s*\d*\s*$/u', '', $infoText);

            $normalized[] = [
                'key' => $this->toScalarString($field['key']),
                'label' => $this->cleanText($this->toScalarString($field['label'] ?? $field['placeholder'] ?? $field['key'])),
                'placeholder' => $this->cleanText($this->toScalarString($field['placeholder'] ?? '')),
                'info' => $this->cleanText($infoText),
                'regex' => is_string($field['regex'] ?? null) && trim($field['regex']) !== '' ? $field['regex'] : null,
                'type' => $this->toScalarString($field['type'] ?? 'TEXT') ?: 'TEXT',
                'required' => (bool) ($field['required'] ?? true),
                'values' => is_array($field['values'] ?? null) ? array_values($field['values']) : null,
            ];
        }

        return $normalized;
    }

    private function toScalarString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '';
        }

        if (is_array($value)) {
            foreach (['en', 'ru'] as $preferredKey) {
                if (isset($value[$preferredKey])) {
                    $resolved = trim($this->toScalarString($value[$preferredKey]));
                    if ($resolved !== '') {
                        return $resolved;
                    }
                }
            }

            $parts = [];
            foreach ($value as $item) {
                $str = trim($this->toScalarString($item));
                if ($str !== '') {
                    $parts[] = $str;
                }
            }

            return implode(' ', $parts);
        }

        return '';
    }

    private function buildProductSlug(string $enName, string $externalId): string
    {
        $base = Str::slug($enName);
        if ($base === '') {
            $base = 'product';
        }

        return Str::limit($base, 130, '') . '-' . $externalId;
    }

    private function cleanText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $spaced = preg_replace('/<\/?(?:br|p|div|li|tr|h[1-6])[^>]*>/i', ' ', $html) ?? $html;
        $stripped = strip_tags($spaced);
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collapsed = preg_replace('/\s+/u', ' ', $decoded) ?? $decoded;

        return trim($collapsed);
    }

    private function normalizeBrand(string $text): string
    {
        return trim((string) preg_replace('/\bwalet\b/i', 'Wallet', $text));
    }

    private function flushStorefrontCaches(): void
    {
        foreach (['seo:sitemap:full', 'seo:sitemap:index', 'seo:sitemap:static', 'seo:sitemap:categories', 'seo:sitemap:guides', 'store:home:data', 'store:footer:popular_categories:v1'] as $key) {
            Cache::forget($key);
        }
        $locales = array_keys(config('store.locales', ['en' => []]));
        foreach ($locales as $locale) {
            for ($p = 1; $p <= 10; $p++) {
                Cache::forget("seo:sitemap:products:{$locale}:{$p}");
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function sixLocaleMap(string $en, string $ru): array
    {
        return [
            'en' => $en,
            'ru' => $ru,
            'zh' => $en,
            'tr' => $en,
            'fa' => $en,
            'ar' => $en,
        ];
    }

    private function guessBootstrapIcon(string $name, string $slug): string
    {
        $haystack = strtolower($name . ' ' . $slug);

        return match (true) {
            str_contains($haystack, 'playstation'), str_contains($haystack, 'psn') => 'bi-playstation',
            str_contains($haystack, 'xbox') => 'bi-xbox',
            str_contains($haystack, 'steam') => 'bi-steam',
            str_contains($haystack, 'apple') => 'bi-apple',
            str_contains($haystack, 'telegram') => 'bi-telegram',
            str_contains($haystack, 'google') => 'bi-google-play',
            str_contains($haystack, 'twitch') => 'bi-twitch',
            str_contains($haystack, 'nintendo') => 'bi-nintendo-switch',
            str_contains($haystack, 'esim') => 'bi-sim',
            str_contains($haystack, 'chatgpt'), str_contains($haystack, 'openai') => 'bi-stars',
            str_contains($haystack, 'netflix'), str_contains($haystack, 'amazon') => 'bi-bag-check',
            default => 'bi-controller',
        };
    }

    /**
     * @return array<int, int>
     */
    private function parseIntList(string $csv): array
    {
        return array_values(array_filter(array_map(
            static fn (string $v): int => (int) trim($v),
            explode(',', $csv)
        ), static fn (int $v): bool => $v > 0));
    }
}
