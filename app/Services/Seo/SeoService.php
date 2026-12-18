<?php

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

class SeoService
{
    public function normalizeBrandLabel(string $label): string
    {
        return trim((string) preg_replace('/\bwalet\b/i', 'Wallet', $label));
    }

    public function fullProductTitle(Product $product, string $locale): string
    {
        $rawName = $this->normalizeBrandLabel((string) $product->t('name', $locale));
        $catName = $product->category
            ? $this->normalizeBrandLabel((string) $product->category->t('name', $locale))
            : '';

        if ($catName === '') {
            return $rawName;
        }

        // Extract core brand keyword (first token >= 3 chars, or full category name if short)
        $parts = preg_split('/[\s\|\/:]+/u', $catName) ?: [];
        $brandToken = trim((string) ($parts[0] ?? ''));

        if ($brandToken !== '' && mb_strlen($brandToken) >= 2 && mb_stripos($rawName, $brandToken) !== false) {
            return $rawName;
        }

        return "{$catName} — {$rawName}";
    }

    public function productMetaTitle(Product $product, string $locale, string $brandName): string
    {
        if (! empty($product->meta_title[$locale])) {
            return (string) $product->meta_title[$locale];
        }

        $fullTitle = $this->fullProductTitle($product, $locale);
        $price = number_format((float) $product->price_usd, 2, '.', '');
        $region = $product->region ?: 'Global';

        return match ($locale) {
            'ru' => "Купить {$fullTitle} ({$region}) — \${$price} USD | Автовыдача | {$brandName}",
            'zh' => "购买 {$fullTitle} ({$region}) — \${$price} USD | 即时自动发货 | {$brandName}",
            'tr' => "{$fullTitle} ({$region}) Satın Al — \${$price} USD | Anında Teslimat | {$brandName}",
            'fa' => "خرید {$fullTitle} ({$region}) — \${$price} دلار | تحویل آنی | {$brandName}",
            'ar' => "شراء {$fullTitle} ({$region}) — \${$price} دولار | تسليم فوري | {$brandName}",
            default => "Buy {$fullTitle} ({$region}) — \${$price} USD | Instant Delivery | {$brandName}",
        };
    }

    public function productMetaDescription(Product $product, string $locale, string $brandName): string
    {
        if (! empty($product->meta_description[$locale])) {
            return (string) $product->meta_description[$locale];
        }

        $fullTitle = $this->fullProductTitle($product, $locale);
        $price = number_format((float) $product->price_usd, 2, '.', '');
        $region = $product->region ?: 'Global';

        $text = match ($locale) {
            'ru' => "Купить официальный код {$fullTitle} (регион {$region}) за \${$price} USD. Мгновенная выдача 24/7 из зашифрованного хранилища AES-256, честные регионы и поддержка {$brandName}.",
            'zh' => "以 \${$price} USD 购买正版 {$fullTitle}（适用区域：{$region}）。AES-256 加密金库即时自动发货，透明美元计价，24/7 客服支持。",
            'tr' => "{$region} bölgesi için resmi {$fullTitle} kodunu \${$price} USD fiyatla satın alın. AES-256 şifreli kasadan anında teslimat, net bölge kuralları ve 7/24 destek.",
            'fa' => "خرید کد رسمی {$fullTitle} برای ریجن {$region} با قیمت \${$price} دلار (USD). تحویل آنی ۲۴ ساعته از گاوصندوق رمزنگاری‌شده AES-256 و پشتیبانی کامل.",
            'ar' => "اشترِ كود {$fullTitle} الرسمي لمنطقة {$region} بسعر \${$price} دولار أمريكي. تسليم فوري من خزينة AES-256 المشفرة وقواعد منطقة واضحة.",
            default => "Buy official {$fullTitle} for {$region} region at \${$price} USD. Instant automated delivery in AES-256 vault, verified region compatibility & 24/7 support.",
        };

        return Str::limit($text, 160, '');
    }

    public function categoryMetaTitle(Category $category, ?string $region, string $locale, string $brandName): string
    {
        if ($region === null && ! empty($category->meta_title[$locale])) {
            return (string) $category->meta_title[$locale];
        }

        $catName = $this->normalizeBrandLabel((string) $category->t('name', $locale));
        $regionTag = $region ? " ({$region})" : '';

        return match ($locale) {
            'ru' => "Купить {$catName}{$regionTag} в USD — выгодно и мгновенно | {$brandName}",
            'zh' => "购买 {$catName}{$regionTag} — 美元低价即时发货 | {$brandName}",
            'tr' => "{$catName}{$regionTag} Satın Al — Uygun Fiyat USD & Anında Teslimat | {$brandName}",
            'fa' => "خرید {$catName}{$regionTag} با قیمت دلاری و تحویل آنی | {$brandName}",
            'ar' => "شراء {$catName}{$regionTag} بالدولار — تسليم فوري وآمن | {$brandName}",
            default => "Buy {$catName}{$regionTag} — Cheap USD & Instant Delivery 2026–2027 | {$brandName}",
        };
    }

    public function categoryMetaDescription(
        Category $category,
        ?string $region,
        string $locale,
        float $minPrice,
        int $count,
    ): string {
        if ($region === null && ! empty($category->meta_description[$locale])) {
            return (string) $category->meta_description[$locale];
        }

        $catName = $this->normalizeBrandLabel((string) $category->t('name', $locale));
        $regionName = $region ?: ($locale === 'ru' ? 'всех регионов' : 'Global & Regional');
        $minFormatted = number_format(max(0.01, $minPrice), 2, '.', '');

        $text = match ($locale) {
            'ru' => "{$count} предложений {$catName} ({$regionName}) от \${$minFormatted} USD. Официальные цифровые коды для вашего аккаунта, автовыдача 24/7 и шифрование AES-256.",
            'zh' => "{$count} 款 {$catName}（{$regionName}）正版数字产品，低至 \${$minFormatted} USD。全自动加密金库即时交付。",
            'tr' => "{$regionName} için {$count} adet {$catName} dijital ürünü \${$minFormatted} USD'den başlayan fiyatlarla. Resmi kodlar ve anında teslimat.",
            'fa' => "{$count} محصول رسمی {$catName} ({$regionName}) با قیمت از \${$minFormatted} دلار. تحویل خودکار آنی و امنیت رمزنگاری‌شده AES-256.",
            'ar' => "{$count} منتجاً رقمياً رسمياً من {$catName} ({$regionName}) بأسعار تبدأ من \${$minFormatted} دولار. تسليم فوري وتشفير AES-256.",
            default => "Browse {$count} verified {$catName} digital codes ({$regionName}) starting from \${$minFormatted} USD. Official redeemable vouchers, instant AES-256 vault delivery & 24/7 support.",
        };

        return Str::limit($text, 160, '');
    }

    public function categoryHeading(Category $category, ?string $region, string $locale): string
    {
        $catName = $this->normalizeBrandLabel((string) $category->t('name', $locale));
        if (! $region) {
            return $catName;
        }

        return match ($locale) {
            'ru' => "{$catName} — регион {$region}",
            'tr' => "{$catName} — {$region} Bölgesi",
            'zh' => "{$catName}（{$region} 区域）",
            'fa' => "{$catName} — ریجن {$region}",
            'ar' => "{$catName} — منطقة {$region}",
            default => "{$catName} — {$region} Region Digital Codes",
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function organizationSchema(string $brandName, string $email, string $telegram): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $brandName,
            'url' => url('/'),
            'logo' => asset('android-chrome-512x512.png'),
            'sameAs' => $telegram !== '' ? ['https://t.me/' . ltrim($telegram, '@')] : [],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'email' => $email,
                'availableLanguage' => ['English', 'Russian', 'Chinese', 'Turkish', 'Persian', 'Arabic'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function websiteSchema(string $locale, string $brandName): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $brandName,
            'url' => route('store.home', ['locale' => $locale]),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('store.catalog', ['locale' => $locale]) . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbSchema(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $index => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function collectionSchema(
        string $name,
        string $description,
        string $url,
        float $lowPrice,
        float $highPrice,
        int $offerCount,
    ): array {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            'mainEntity' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'USD',
                'lowPrice' => number_format(max(0.01, $lowPrice), 2, '.', ''),
                'highPrice' => number_format(max($lowPrice, $highPrice), 2, '.', ''),
                'offerCount' => max(0, $offerCount),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productSchema(Product $product, string $locale, string $brandName): array
    {
        $fullTitle = $this->fullProductTitle($product, $locale);
        $categoryName = $product->category
            ? $this->normalizeBrandLabel((string) $product->category->t('name', $locale))
            : null;
        $productUrl = route('store.product', ['locale' => $locale, 'slug' => $product->slug]);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $fullTitle,
            'description' => $this->productMetaDescription($product, $locale, $brandName),
            'sku' => $product->sku,
            'image' => $product->displayImageUrl() ?: asset('og-image.png'),
            'category' => $categoryName,
            'brand' => [
                '@type' => 'Brand',
                'name' => $categoryName ?: $brandName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $productUrl,
                'priceCurrency' => 'USD',
                'price' => number_format((float) $product->price_usd, 2, '.', ''),
                'priceValidUntil' => now()->addDays(30)->toDateString(),
                'itemCondition' => 'https://schema.org/NewCondition',
                'availability' => $product->isInStock()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => $brandName,
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays' => 3,
                    'url' => route('store.refunds', ['locale' => $locale]),
                ],
            ],
        ];
    }

    /**
     * @param  array<int, array{q: string, a: string}>  $faqItems
     * @return array<string, mixed>
     */
    public function faqSchema(array $faqItems): array
    {
        $entities = [];
        foreach ($faqItems as $item) {
            if (empty($item['q']) || empty($item['a'])) {
                continue;
            }
            $entities[] = [
                '@type' => 'Question',
                'name' => (string) $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => (string) $item['a'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * @param  array<int, array{title: string, text: string}>  $steps
     * @return array<string, mixed>
     */
    public function howToSchema(string $name, array $steps): array
    {
        $stepItems = [];
        foreach (array_values($steps) as $idx => $step) {
            $stepItems[] = [
                '@type' => 'HowToStep',
                'position' => $idx + 1,
                'name' => (string) ($step['title'] ?? ''),
                'text' => (string) ($step['text'] ?? ''),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => $name,
            'step' => $stepItems,
        ];
    }

    /**
     * @param  array<string, mixed>  $guide
     * @return array<string, mixed>
     */
    public function articleSchema(array $guide, string $locale, string $brandName, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => (string) ($guide['title'] ?? ''),
            'description' => (string) ($guide['meta_description'] ?? ''),
            'datePublished' => (string) ($guide['updated_at'] ?? '2026-12-18'),
            'dateModified' => (string) ($guide['updated_at'] ?? '2026-12-18'),
            'inLanguage' => $locale,
            'mainEntityOfPage' => $url,
            'image' => asset('og-image.png'),
            'author' => [
                '@type' => 'Organization',
                'name' => "{$brandName} Security & Editorial Team",
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $brandName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('android-chrome-512x512.png'),
                ],
            ],
        ];
    }
}
