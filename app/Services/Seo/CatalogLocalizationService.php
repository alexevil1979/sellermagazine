<?php

namespace App\Services\Seo;

class CatalogLocalizationService
{
    /**
     * Normalize brand typos and strip pipe noise for clean display & SEO.
     */
    public function cleanDisplayText(string $text): string
    {
        $text = preg_replace('/\bwalet\b/i', 'Wallet', $text) ?? $text;
        $text = preg_replace('/\s*\|\s*/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * Build 6-locale names for categories, translating generic descriptor phrases cleanly.
     *
     * @return array<string, string>
     */
    public function localizeCategoryNames(string $enName, string $ruName): array
    {
        $cleanEn = $this->cleanDisplayText($enName);
        $cleanRu = $this->cleanDisplayText($ruName);

        return [
            'en' => $cleanEn,
            'ru' => $cleanRu,
            'zh' => $this->translatePhrase($cleanEn, 'zh'),
            'tr' => $this->translatePhrase($cleanEn, 'tr'),
            'fa' => $this->translatePhrase($cleanEn, 'fa'),
            'ar' => $this->translatePhrase($cleanEn, 'ar'),
        ];
    }

    /**
     * Build 6-locale names for products, translating generic labels while preserving brand & denomination.
     *
     * @return array<string, string>
     */
    public function localizeProductNames(string $enName, string $ruName): array
    {
        $cleanEn = $this->cleanDisplayText($enName);
        $cleanRu = $this->cleanDisplayText($ruName);

        return [
            'en' => $cleanEn,
            'ru' => $cleanRu,
            'zh' => $this->translatePhrase($cleanEn, 'zh'),
            'tr' => $this->translatePhrase($cleanEn, 'tr'),
            'fa' => $this->translatePhrase($cleanEn, 'fa'),
            'ar' => $this->translatePhrase($cleanEn, 'ar'),
        ];
    }

    /**
     * Build 6-locale descriptions for a category.
     *
     * @param  array<string, string>  $localizedNames
     * @return array<string, string>
     */
    public function buildCategoryDescriptions(array $localizedNames, string $rawEnDesc = '', string $rawRuDesc = ''): array
    {
        $enName = $localizedNames['en'] ?? 'Digital Goods';
        $ruName = $localizedNames['ru'] ?? $enName;
        $zhName = $localizedNames['zh'] ?? $enName;
        $trName = $localizedNames['tr'] ?? $enName;
        $faName = $localizedNames['fa'] ?? $enName;
        $arName = $localizedNames['ar'] ?? $enName;

        $en = trim($rawEnDesc) !== ''
            ? $this->cleanDisplayText($rawEnDesc)
            : "Official digital gift cards, top-up codes, and instant vouchers for {$enName} with transparent USD pricing.";

        $ru = trim($rawRuDesc) !== ''
            ? $this->cleanDisplayText($rawRuDesc)
            : "Официальные цифровые карты, коды активации и мгновенное пополнение для {$ruName} с прозрачной ценой в USD.";

        return [
            'en' => $en,
            'ru' => $ru,
            'zh' => "{$zhName} 官方数字礼品卡、充值兑换码与即时交付套餐，支持美元 (USD) 透明结算与 AES-256 金库发货。",
            'tr' => "{$trName} için şeffaf USD fiyatlandırması, doğrulanmış bölge kuralları ve anında AES-256 kasa teslimatıyla resmi dijital kodlar ve yüklemeler.",
            'fa' => "کدهای دیجیتال رسمی، گیفت کارت‌ها و شارژ آنی {$faName} با قیمت شفاف به دلار (USD) و تحویل سریع از گاوصندوق رمزگذاری‌شده AES-256.",
            'ar' => "أكواد رقمية رسمية وبطاقات هدايا وشحن فوري لـ {$arName} بأسعار شفافة بالدولار USD وتسليم آمن عبر خزنة AES-256.",
        ];
    }

    /**
     * Build 6-locale descriptions for a product.
     *
     * @param  array<string, string>  $localizedNames
     * @param  array<string, string>  $categoryNames
     * @return array<string, string>
     */
    public function buildProductDescriptions(
        array $localizedNames,
        array $categoryNames,
        string $region,
        string $rawEnDesc = '',
        string $rawRuDesc = ''
    ): array {
        $enName = $localizedNames['en'] ?? 'Digital Product';
        $ruName = $localizedNames['ru'] ?? $enName;
        $zhName = $localizedNames['zh'] ?? $enName;
        $trName = $localizedNames['tr'] ?? $enName;
        $faName = $localizedNames['fa'] ?? $enName;
        $arName = $localizedNames['ar'] ?? $enName;

        $catEn = $categoryNames['en'] ?? 'Digital Goods';
        $catRu = $categoryNames['ru'] ?? $catEn;
        $catZh = $categoryNames['zh'] ?? $catEn;
        $catTr = $categoryNames['tr'] ?? $catEn;
        $catFa = $categoryNames['fa'] ?? $catEn;
        $catAr = $categoryNames['ar'] ?? $catEn;

        $isGlobal = strtoupper($region) === 'GLOBAL' || $region === '';
        $regTag = $isGlobal ? 'Global' : strtoupper($region);

        $en = trim($rawEnDesc) !== ''
            ? $this->cleanDisplayText($rawEnDesc)
            : "{$enName} — official digital voucher or direct top-up ({$regTag} region) delivered via {$catEn} in USD.";

        $ru = trim($rawRuDesc) !== ''
            ? $this->cleanDisplayText($rawRuDesc)
            : "{$ruName} — официальное пополнение или цифровой код активации (регион: {$regTag}) в категории «{$catRu}» с ценой в USD.";

        $zhReg = $isGlobal ? '全球通用 (Global)' : "适用地区：{$regTag}";
        $trReg = $isGlobal ? 'Global bölge uyumlu' : "{$regTag} bölgesi hesabı için geçerlidir";
        $faReg = $isGlobal ? 'نسخه جهانی (Global)' : "مخصوص اکانت ریجن {$regTag}";
        $arReg = $isGlobal ? 'متوافق عالمياً (Global)' : "مخصص لحسابات منطقة {$regTag}";

        return [
            'en' => $en,
            'ru' => $ru,
            'zh' => "{$zhName} —— 正版数字兑换码 / 直接充值服务（{$zhReg}），隶属 {$catZh} 分类，美元透明定价并支持 FKWallet 加密即时发货。",
            'tr' => "{$trName} — {$catTr} kategorisinde {$trReg} resmi dijital kod veya doğrudan yükleme; şeffaf USD fiyatı ve FKWallet ile hızlı teslimat.",
            'fa' => "{$faName} — کد دیجیتال رسمی یا شارژ مستقیم در دسته {$catFa} ({$faReg}) با قیمت شفاف USD و تحویل سریع پس از تایید FKWallet.",
            'ar' => "{$arName} — قسيمة رقمية رسمية أو شحن مباشر ضمن فئة {$catAr} ({$arReg}) بسعر واضح بالدولار USD وتسليم فوري عبر FKWallet.",
        ];
    }

    /**
     * Build 6-locale regional restriction warnings.
     *
     * @return array<string, string>|null
     */
    public function buildRegionRestrictions(string $region): ?array
    {
        $normalized = trim($region);
        if ($normalized === '' || strtoupper($normalized) === 'GLOBAL') {
            return null;
        }

        $code = strtoupper($normalized);

        return [
            'en' => "Valid only for {$code} region accounts. Verify your account country before ordering.",
            'ru' => "Код/пополнение действительно только для аккаунтов региона {$code}. Проверьте страну аккаунта перед покупкой.",
            'zh' => "仅限 {$code} 区域账号使用。下单前请务必确认您的账号所属国家或地区设置。",
            'tr' => "Yalnızca {$code} bölgesi hesapları için geçerlidir. Sipariş vermeden önce hesap ülkenizi doğrulayın.",
            'fa' => "این کد/شارژ تنها برای اکانت‌های ریجن {$code} معتبر است. پیش از خرید حتماً کشور اکانت خود را بررسی کنید.",
            'ar' => "صالح فقط لحسابات منطقة {$code}. يُرجى التحقق من بلد حسابك قبل إتمام الطلب.",
        ];
    }

    private function translatePhrase(string $enText, string $targetLocale): string
    {
        $maps = [
            'zh' => [
                'voucherCode' => '数字兑换码',
                'Gift Card' => '礼品卡',
                'Wallet Code' => '钱包充值码',
                'wallet code' => '钱包充值码',
                'Game Pass Core' => 'Game Pass Core 会员',
                'Mobile operators' => '全球手机话费充值',
                'Mobile communication' => '移动通信充值',
                'Steam games' => 'Steam 正版游戏',
                'PSN Wallet top-up' => 'PSN 钱包充值',
                'Top-up' => '充值',
                'Stars' => 'Stars 星星',
                'Russia, CIS, Belarus' => '俄罗斯、独联体与白俄罗斯',
                'USA' => '美国区',
                'Turkey' => '土耳其区',
                'Europe' => '欧洲区',
                'UK' => '英国区',
                'Kazakhstan' => '哈萨克斯坦区',
            ],
            'tr' => [
                'voucherCode' => 'Dijital Kupon Kodu',
                'Gift Card' => 'Hediye Kartı',
                'Wallet Code' => 'Cüzdan Kodu',
                'wallet code' => 'Cüzdan Kodu',
                'Mobile operators' => 'Mobil Operatör Yüklemeleri',
                'Mobile communication' => 'Mobil İletişim Yükleme',
                'Steam games' => 'Steam Oyunları',
                'PSN Wallet top-up' => 'PSN Cüzdan Yükleme',
                'Top-up' => 'Bakiye Yükleme',
                'Stars' => 'Yıldız (Stars)',
                'Russia, CIS, Belarus' => 'Rusya, BDT ve Belarus',
                'USA' => 'ABD',
                'Turkey' => 'Türkiye',
                'Europe' => 'Avrupa',
                'UK' => 'Birleşik Krallık',
                'Kazakhstan' => 'Kazakistan',
            ],
            'fa' => [
                'voucherCode' => 'کد دیجیتال',
                'Gift Card' => 'گیفت کارت',
                'Wallet Code' => 'کد شارژ کیف پول',
                'wallet code' => 'کد شارژ کیف پول',
                'Mobile operators' => 'شارژ اپراتورهای موبایل',
                'Mobile communication' => 'شارژ ارتباطات سیار',
                'Steam games' => 'بازی‌های استیم',
                'PSN Wallet top-up' => 'شارژ کیف پول PSN',
                'Top-up' => 'شارژ حساب',
                'Stars' => 'ستاره (Stars)',
                'Russia, CIS, Belarus' => 'روسیه، CIS و بلاروس',
                'USA' => 'آمریکا',
                'Turkey' => 'ترکیه',
                'Europe' => 'اروپا',
                'UK' => 'بریتانیا',
                'Kazakhstan' => 'قزاقستان',
            ],
            'ar' => [
                'voucherCode' => 'كود قسيمة رقمي',
                'Gift Card' => 'بطاقة هدايا',
                'Wallet Code' => 'كود شحن المحفظة',
                'wallet code' => 'كود شحن المحفظة',
                'Mobile operators' => 'شحن شبكات الجوال',
                'Mobile communication' => 'شحن الاتصالات المتنقلة',
                'Steam games' => 'ألعاب Steam',
                'PSN Wallet top-up' => 'شحن محفظة PSN',
                'Top-up' => 'شحن الرصيد',
                'Stars' => 'نجوم (Stars)',
                'Russia, CIS, Belarus' => 'روسيا ورابطة الدول المستقلة وبيلاروسيا',
                'USA' => 'الولايات المتحدة',
                'Turkey' => 'تركيا',
                'Europe' => 'أوروبا',
                'UK' => 'المملكة المتحدة',
                'Kazakhstan' => 'كازاخستان',
            ],
        ];

        $result = $enText;
        foreach ($maps[$targetLocale] ?? [] as $search => $replace) {
            $result = str_ireplace($search, $replace, $result);
        }

        return trim($result);
    }
}
