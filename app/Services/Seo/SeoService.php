<?php

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Str;

class SeoService
{
    public function normalizeBrandLabel(string $label): string
    {
        $clean = preg_replace('/\bwalet\b/i', 'Wallet', $label) ?? $label;
        $clean = preg_replace('/\s*\|\s*/u', ' ', $clean) ?? $clean;

        return trim((string) (preg_replace('/\s+/u', ' ', $clean) ?? $clean));
    }

    public function wordSafeLimit(string $text, int $limit = 158): string
    {
        $text = trim((string) (preg_replace('/\s+/u', ' ', $text) ?? $text));
        if (mb_strlen($text, 'UTF-8') <= $limit) {
            return $text;
        }

        $slice = mb_substr($text, 0, $limit, 'UTF-8');
        $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace >= (int) floor($limit * 0.65)) {
            return rtrim(mb_substr($slice, 0, $lastSpace, 'UTF-8'), " ,.;:-");
        }

        return rtrim($slice, " ,.;:-");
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
        $hasRegionInTitle = (bool) preg_match('/(?:^|[\s(\[-])' . preg_quote($region, '/') . '(?:$|[\s)\]-])/i', $fullTitle);
        $titleWithRegion = $hasRegionInTitle ? $fullTitle : "{$fullTitle} ({$region})";

        return match ($locale) {
            'ru' => "Купить {$titleWithRegion} за \${$price} USD — автовыдача | {$brandName}",
            'zh' => "购买 {$titleWithRegion} (\${$price} USD) — 自动发货 | {$brandName}",
            'tr' => "{$titleWithRegion} Satın Al — \${$price} USD Anında Teslimat | {$brandName}",
            'fa' => "خرید {$titleWithRegion} به قیمت \${$price} دلار — تحویل آنی | {$brandName}",
            'ar' => "شراء {$titleWithRegion} بسعر \${$price} دولار — تسليم فوري | {$brandName}",
            default => "Buy {$titleWithRegion} for \${$price} USD — Instant Delivery | {$brandName}",
        };
    }

    public function productMetaDescription(Product $product, string $locale, string $brandName): string
    {
        if (! empty($product->meta_description[$locale])) {
            return $this->wordSafeLimit((string) $product->meta_description[$locale], 158);
        }

        $fullTitle = $this->fullProductTitle($product, $locale);
        $price = number_format((float) $product->price_usd, 2, '.', '');
        $region = $product->region ?: 'Global';

        $text = match ($locale) {
            'ru' => "Купить официальный код {$fullTitle} (регион {$region}) за \${$price} USD. Мгновенная выдача 24/7 из хранилища AES-256 и поддержка {$brandName}.",
            'zh' => "以 \${$price} USD 购买正版 {$fullTitle}（适用区域：{$region}）。AES-256 加密金库即时自动发货，透明美元计价，24/7 客服支持。",
            'tr' => "{$region} bölgesi için resmi {$fullTitle} kodunu \${$price} USD fiyatla satın alın. AES-256 şifreli kasadan anında teslimat, net bölge kuralları ve 7/24 destek.",
            'fa' => "خرید کد رسمی {$fullTitle} برای ریجن {$region} با قیمت \${$price} دلار (USD). تحویل آنی ۲۴ ساعته از گاوصندوق رمزنگاری‌شده AES-256 و پشتیبانی کامل.",
            'ar' => "اشترِ كود {$fullTitle} الرسمي لمنطقة {$region} بسعر \${$price} دولار أمريكي. تسليم فوري من خزينة AES-256 المشفرة وقواعد منطقة واضحة.",
            default => "Buy official {$fullTitle} ({$region} region) for \${$price} USD. Instant AES-256 vault delivery, verified region compatibility & 24/7 support.",
        };

        return $this->wordSafeLimit($text, 158);
    }

    public function categoryMetaTitle(Category $category, ?string $region, string $locale, string $brandName): string
    {
        if ($region === null && ! empty($category->meta_title[$locale])) {
            return (string) $category->meta_title[$locale];
        }

        $catName = $this->normalizeBrandLabel((string) $category->t('name', $locale));
        $regionTag = $region ? " ({$region})" : '';

        return match ($locale) {
            'ru' => "Купить {$catName}{$regionTag} в USD — мгновенная выдача | {$brandName}",
            'zh' => "购买 {$catName}{$regionTag} — 美元低价即时发货 | {$brandName}",
            'tr' => "{$catName}{$regionTag} Satın Al — USD & Anında Teslimat | {$brandName}",
            'fa' => "خرید {$catName}{$regionTag} با قیمت دلاری و تحویل آنی | {$brandName}",
            'ar' => "شراء {$catName}{$regionTag} بالدولار — تسليم فوري وآمن | {$brandName}",
            default => "Buy {$catName}{$regionTag} in USD — Instant Delivery | {$brandName}",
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
            return $this->wordSafeLimit((string) $category->meta_description[$locale], 158);
        }

        $catName = $this->normalizeBrandLabel((string) $category->t('name', $locale));
        $regionName = $region ?: match ($locale) {
            'ru' => 'всех регионов',
            'zh' => '全球及各区',
            'tr' => 'Global ve Bölgesel',
            'fa' => 'همه ریجن‌ها',
            'ar' => 'جميع المناطق',
            default => 'Global & Regional',
        };
        $minFormatted = number_format(max(0.01, $minPrice), 2, '.', '');

        $text = match ($locale) {
            'ru' => "{$count} предложений {$catName} ({$regionName}) от \${$minFormatted} USD. Официальные цифровые коды, автовыдача 24/7 и шифрование AES-256.",
            'zh' => "{$count} 款 {$catName}（{$regionName}）正版数字产品，低至 \${$minFormatted} USD。全自动加密金库即时交付。",
            'tr' => "{$regionName} için {$count} adet {$catName} dijital ürünü \${$minFormatted} USD'den başlayan fiyatlarla. Resmi kodlar ve anında teslimat.",
            'fa' => "{$count} محصول رسمی {$catName} ({$regionName}) با قیمت از \${$minFormatted} دلار. تحویل خودکار آنی و امنیت رمزنگاری‌شده AES-256.",
            'ar' => "{$count} منتجاً رقمياً رسمياً من {$catName} ({$regionName}) بأسعار تبدأ من \${$minFormatted} دولار. تسليم فوري وتشفير AES-256.",
            default => "Browse {$count} verified {$catName} codes ({$regionName}) starting from \${$minFormatted} USD. Official vouchers, instant AES-256 vault delivery & support.",
        };

        return $this->wordSafeLimit($text, 158);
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

        $schemaCountry = $this->resolveSchemaCountry($product->region);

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
                'shippingDetails' => [
                    '@type' => 'OfferShippingDetails',
                    'shippingRate' => [
                        '@type' => 'MonetaryAmount',
                        'value' => '0.00',
                        'currency' => 'USD',
                    ],
                    'shippingDestination' => [
                        '@type' => 'DefinedRegion',
                        'addressCountry' => $schemaCountry,
                    ],
                    'deliveryTime' => [
                        '@type' => 'ShippingDeliveryTime',
                        'handlingTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 0,
                            'maxValue' => 0,
                            'unitCode' => 'DAY',
                        ],
                        'transitTime' => [
                            '@type' => 'QuantitativeValue',
                            'minValue' => 0,
                            'maxValue' => 0,
                            'unitCode' => 'DAY',
                        ],
                    ],
                ],
                'hasMerchantReturnPolicy' => [
                    '@type' => 'MerchantReturnPolicy',
                    'applicableCountry' => $schemaCountry,
                    'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                    'merchantReturnDays' => 3,
                    'returnMethod' => 'https://schema.org/ReturnByMail',
                    'returnFees' => 'https://schema.org/FreeReturn',
                    'url' => route('store.refunds', ['locale' => $locale]),
                ],
            ],
        ];
    }

    /**
     * @return string|array<int, string>
     */
    private function resolveSchemaCountry(?string $region): string|array
    {
        $code = strtoupper(trim((string) $region));
        if ($code === 'UK') {
            return 'GB';
        }
        if ($code === 'UAE') {
            return 'AE';
        }

        $isoCountries = [
            'US', 'GB', 'DE', 'TR', 'RU', 'JP', 'PL', 'KZ', 'AE', 'IN', 'BR', 'FR', 'IT',
            'ES', 'NL', 'CA', 'AU', 'HK', 'SG', 'ID', 'SA', 'UA', 'CN', 'MX', 'RO', 'CZ',
            'AT', 'BE', 'CH', 'PT', 'IE', 'LU', 'NZ', 'QA', 'SK', 'TH', 'MY', 'CL', 'CO',
        ];

        if (in_array($code, $isoCountries, true)) {
            return $code;
        }

        return ['US', 'GB', 'DE', 'TR', 'RU', 'AE'];
    }

    /**
     * Tailored SEO FAQ items for a category or category+region landing page.
     *
     * @return array<int, array{q: string, a: string}>
     */
    public function categoryFaqItems(
        Category $category,
        ?string $region,
        string $locale,
        float $minPrice,
        string $brandName,
    ): array {
        $catName = $this->normalizeBrandLabel((string) $category->t('name', $locale));
        $price = number_format(max(0.01, $minPrice), 2, '.', '');

        return match ($locale) {
            'ru' => [
                [
                    'q' => "Как выбрать правильный регион для {$catName}" . ($region ? " ({$region})" : '') . '?',
                    'a' => $region
                        ? "Товары на этой странице предназначены только для аккаунтов региона {$region}. Проверьте страну в настройках профиля перед оплатой."
                        : "Проверьте страну регистрации вашего аккаунта в настройках профиля и выберите карточку товара с совпадающим региональным значком.",
                ],
                [
                    'q' => "Как быстро выдаются коды {$catName} в {$brandName}?",
                    'a' => 'Автоматические позиции и пополнение по API поступают сразу после серверного подтверждения платежа от FKWallet.io — без передачи пароля от вашего аккаунта.',
                ],
                [
                    'q' => "Сколько стоит {$catName} и какая политика возврата?",
                    'a' => "Цены зафиксированы в USD (от \${$price}). Неиспользованные и ошибочные позиции рассматриваются в рамках нашей 3-дневной политики возврата.",
                ],
            ],
            'zh' => [
                [
                    'q' => "如何确认 {$catName}" . ($region ? " ({$region})" : '') . ' 的适用地区？',
                    'a' => $region
                        ? "本页商品仅适用于 {$region} 地区账号。请在下单前核对您账号设置中的国家/地区。"
                        : "请在账户设置中确认您的注册国家与货币，选择带有相同区域标签的数字商品。",
                ],
                [
                    'q' => "在 {$brandName} 购买 {$catName} 多久发货？",
                    'a' => 'FKWallet.io 服务端确认付款后，AES-256 金库或 API 自动商品会在数秒内交付，全程无需提供账号密码。',
                ],
                [
                    'q' => "{$catName} 的美元定价与退款规则是什么？",
                    'a' => "所有商品均以美元透明标价（低至 \${$price} USD），未兑换的问题凭证符合我们 3 天退换审核政策。",
                ],
            ],
            'tr' => [
                [
                    'q' => "{$catName}" . ($region ? " ({$region})" : '') . ' için doğru bölge nasıl seçilir?',
                    'a' => $region
                        ? "Bu sayfadaki ürünler yalnızca {$region} bölgesi hesaplarıyla uyumludur. Ödeme öncesinde hesap ülkenizi kontrol edin."
                        : "Hesap ayarlarınızdan kayıtlı ülkeyi kontrol edin ve profilinizle birebir eşleşen bölge etiketli ürünü seçin.",
                ],
                [
                    'q' => "{$brandName} üzerinden {$catName} teslimatı ne kadar sürer?",
                    'a' => 'FKWallet.io sunucu ödemesi onaylanır onaylanmaz AES-256 şifreli kasadan veya API üzerinden saniyeler içinde teslim edilir; hesap şifresi istenmez.',
                ],
                [
                    'q' => "{$catName} fiyatları ve iade politikası nasıldır?",
                    'a' => "Tüm fiyatlar şeffaf biçimde USD cinsindendir (\${$price} USD'den başlar). Kullanılmamış hatalı kodlar 3 günlük iade politikamız kapsamındadır.",
                ],
            ],
            'fa' => [
                [
                    'q' => "چگونه ریجن درست {$catName}" . ($region ? " ({$region})" : '') . ' را انتخاب کنم؟',
                    'a' => $region
                        ? "محصولات این صفحه منحصراً برای اکانت‌های ریجن {$region} معتبر هستند. پیش از پرداخت کشور اکانت خود را بررسی کنید."
                        : "کشور ثبت‌شده در تنظیمات اکانت خود را بررسی کرده و محصولی با برچسب ریجن مطابق انتخاب نمایید.",
                ],
                [
                    'q' => "تحویل {$catName} در {$brandName} چقدر زمان می‌برد؟",
                    'a' => 'بلافاصله پس از تایید سرور پرداخت FKWallet.io، کد به‌صورت خودکار از گاوصندوق AES-256 یا API تحویل داده می‌شود و نیازی به رمز عبور اکانت نیست.',
                ],
                [
                    'q' => "قیمت دلاری و شرایط بازگشت وجه {$catName} چیست؟",
                    'a' => "قیمت‌ها به‌صورت شفاف به دلار (شروع از \${$price} USD) ثبت شده‌اند و کدهای استفاده‌نشده مشمول سیاست بازگشت ۳ روزه هستند.",
                ],
            ],
            'ar' => [
                [
                    'q' => "كيف أختار المنطقة الصحيحة لـ {$catName}" . ($region ? " ({$region})" : '') . '؟',
                    'a' => $region
                        ? "المنتجات في هذه الصفحة صالحة فقط لحسابات منطقة {$region}. يرجى التحقق من بلد حسابك قبل إتمام الطلب."
                        : "تحقق من بلد حسابك في إعدادات الملف الشخصي واختر المنتج الذي يحمل شارة المنطقة المطابقة.",
                ],
                [
                    'q' => "ما سرعة تسليم أكواد {$catName} في {$brandName}؟",
                    'a' => 'فور تأكيد الدفع خادمياً عبر FKWallet.io يتم التسليم تلقائياً خلال ثوانٍ من خزينة AES-256 المشفرة دون طلب كلمة مرور حسابك.',
                ],
                [
                    'q' => "ما هي أسعار {$catName} بالدولار وسياسة الاسترجاع؟",
                    'a' => "تُعرض الأسعار بشفافية بالدولار (تبدأ من \${$price} USD)، وتخضع القسائم غير المستخدمة لسياسة استرجاع مدتها 3 أيام.",
                ],
            ],
            default => [
                [
                    'q' => "How do I match the right account region for {$catName}" . ($region ? " ({$region})" : '') . '?',
                    'a' => $region
                        ? "Products on this page are locked strictly to {$region} region accounts. Confirm your registered account country before checkout."
                        : "Check the country registered on your personal account settings and choose a product badge matching that exact region.",
                ],
                [
                    'q' => "How fast are {$catName} codes delivered by {$brandName}?",
                    'a' => 'Automated vault items and API top-ups dispatch within seconds after server-side FKWallet.io payment verification — no account passwords required.',
                ],
                [
                    'q' => "How are {$catName} prices and refunds handled?",
                    'a' => "All prices are shown transparently in USD (starting from \${$price} USD), backed by our 3-day review window for unredeemed eligible orders.",
                ],
            ],
        };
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
