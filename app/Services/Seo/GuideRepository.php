<?php

namespace App\Services\Seo;

use App\Models\Category;

class GuideRepository
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $translationCache = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(string $locale = 'en'): array
    {
        $loc = $this->normalizeLocale($locale);
        $translations = $this->loadTranslations($loc);
        $fallback = $loc === 'en' ? $translations : $this->loadTranslations('en');

        return array_map(
            fn (array $meta): array => $this->hydrate($meta, $translations, $fallback),
            $this->catalogMeta()
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug, string $locale = 'en'): ?array
    {
        $loc = $this->normalizeLocale($locale);
        $translations = $this->loadTranslations($loc);
        $fallback = $loc === 'en' ? $translations : $this->loadTranslations('en');

        foreach ($this->catalogMeta() as $meta) {
            if ($meta['slug'] === $slug) {
                return $this->hydrate($meta, $translations, $fallback);
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function slugs(): array
    {
        return array_column($this->catalogMeta(), 'slug');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function related(string $currentSlug, string $locale = 'en', int $limit = 3): array
    {
        $all = $this->all($locale);
        $current = null;
        foreach ($all as $item) {
            if ($item['slug'] === $currentSlug) {
                $current = $item;
                break;
            }
        }

        $candidates = array_values(array_filter(
            $all,
            fn (array $item): bool => $item['slug'] !== $currentSlug
        ));

        if ($current !== null) {
            $currentKeywords = $current['category_keywords'] ?? [];
            usort($candidates, function (array $a, array $b) use ($current, $currentKeywords): int {
                $scoreA = ($a['badge'] === $current['badge'] ? 2 : 0)
                    + (count(array_intersect($a['category_keywords'] ?? [], $currentKeywords)) > 0 ? 1 : 0);
                $scoreB = ($b['badge'] === $current['badge'] ? 2 : 0)
                    + (count(array_intersect($b['category_keywords'] ?? [], $currentKeywords)) > 0 ? 1 : 0);

                return $scoreB <=> $scoreA;
            });
        }

        return array_slice($candidates, 0, max(1, $limit));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forCategory(Category $category, string $locale = 'en', int $limit = 3): array
    {
        $haystack = strtolower($category->slug . ' ' . $category->t('name', 'en') . ' ' . $category->t('name', 'ru'));
        $matched = [];

        foreach ($this->all($locale) as $guide) {
            foreach ($guide['category_keywords'] as $kw) {
                if (str_contains($haystack, strtolower((string) $kw))) {
                    $matched[] = $guide;
                    break;
                }
            }
        }

        if ($matched === []) {
            $matched = array_values(array_filter(
                $this->all($locale),
                fn (array $guide): bool => $guide['slug'] === 'zero-trust-aes-256-digital-key-security'
            ));
        }

        return array_slice($matched, 0, max(1, $limit));
    }

    private function normalizeLocale(string $locale): string
    {
        $supported = array_keys(config('store.locales', ['en' => []]));

        return in_array($locale, $supported, true) ? $locale : 'en';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function loadTranslations(string $locale): array
    {
        if (isset($this->translationCache[$locale])) {
            return $this->translationCache[$locale];
        }

        $path = lang_path($locale . '/guides.php');
        if (! is_file($path)) {
            return $this->translationCache[$locale] = [];
        }

        $loaded = require $path;

        return $this->translationCache[$locale] = is_array($loaded) ? $loaded : [];
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, array<string, mixed>>  $translations
     * @param  array<string, array<string, mixed>>  $fallback
     * @return array<string, mixed>
     */
    private function hydrate(array $meta, array $translations, array $fallback): array
    {
        $slug = $meta['slug'];
        $copy = $translations[$slug] ?? $fallback[$slug] ?? [];

        return [
            'slug' => $slug,
            'badge' => $meta['badge'],
            'category_keywords' => $meta['category_keywords'],
            'updated_at' => $meta['updated_at'],
            'read_minutes' => $meta['read_minutes'],
            'title' => (string) ($copy['title'] ?? ''),
            'meta_description' => (string) ($copy['meta_description'] ?? ''),
            'excerpt' => (string) ($copy['excerpt'] ?? ''),
            'sections' => is_array($copy['sections'] ?? null) ? $copy['sections'] : [],
            'faqs' => is_array($copy['faqs'] ?? null) ? $copy['faqs'] : [],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function catalogMeta(): array
    {
        return [
            ['slug' => 'how-to-check-psn-account-region', 'badge' => 'PlayStation', 'category_keywords' => ['psn', 'playstation'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'psn-turkey-vs-us-vs-eu-comparison', 'badge' => 'PlayStation', 'category_keywords' => ['psn'], 'updated_at' => '2026-12-18', 'read_minutes' => 4],
            ['slug' => 'how-to-redeem-playstation-gift-card', 'badge' => 'PlayStation', 'category_keywords' => ['psn'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'steam-gifts-region-rules-guide', 'badge' => 'Steam', 'category_keywords' => ['steam'], 'updated_at' => '2026-12-18', 'read_minutes' => 4],
            ['slug' => 'best-travel-esim-turkey-2026-2027', 'badge' => 'eSIM', 'category_keywords' => ['esim'], 'updated_at' => '2026-12-18', 'read_minutes' => 4],
            ['slug' => 'best-travel-esim-europe-guide', 'badge' => 'eSIM', 'category_keywords' => ['esim'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'how-to-install-activate-esim-iphone-android', 'badge' => 'eSIM', 'category_keywords' => ['esim'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'how-to-buy-telegram-stars-safely', 'badge' => 'Telegram', 'category_keywords' => ['telegram'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'apple-gift-card-turkey-us-redemption-guide', 'badge' => 'Apple', 'category_keywords' => ['apple'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'roblox-gift-card-regions-robux-guide', 'badge' => 'Roblox', 'category_keywords' => ['roblox'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'valorant-points-vp-redeem-without-region-error', 'badge' => 'Valorant', 'category_keywords' => ['valorant'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'xbox-game-pass-core-digital-code-guide', 'badge' => 'Xbox', 'category_keywords' => ['xbox', 'gamepass'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'razer-gold-global-vs-regional-pin-guide', 'badge' => 'Razer Gold', 'category_keywords' => ['razer'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'google-play-gift-card-country-lock-guide', 'badge' => 'Google Play', 'category_keywords' => ['google'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'nintendo-eshop-region-free-vs-store-region', 'badge' => 'Nintendo', 'category_keywords' => ['nintendo'], 'updated_at' => '2026-12-18', 'read_minutes' => 3],
            ['slug' => 'zero-trust-aes-256-digital-key-security', 'badge' => 'Security', 'category_keywords' => ['psn', 'steam', 'apple'], 'updated_at' => '2026-12-18', 'read_minutes' => 4],
        ];
    }
}
