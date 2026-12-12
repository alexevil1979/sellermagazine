<?php

namespace Database\Seeders;

use App\Enums\DeliveryMode;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Inventory\DigitalInventoryService;
use Illuminate\Database\Seeder;

class CatalogDemoSeeder extends Seeder
{
    public function run(DigitalInventoryService $inventoryService): void
    {
        $categoriesData = [
            [
                'slug' => 'playstation-store-gift-cards',
                'icon' => 'bi-credit-card-2-front',
                'sort_order' => 1,
                'name' => [
                    'en' => 'PlayStation Store Gift Cards',
                    'ru' => 'Карты пополнения PlayStation Store',
                    'zh' => 'PlayStation Store 礼品卡',
                    'tr' => 'PlayStation Store Hediye Kartları',
                    'fa' => 'گیفت کارت پلی‌استیشن استور',
                    'ar' => 'بطاقات هدايا متجر بلايستيشن',
                ],
                'description' => [
                    'en' => 'Digital voucher codes for regional PlayStation Network wallet top-ups.',
                    'ru' => 'Цифровые коды для пополнения баланса региональных аккаунтов PlayStation Network.',
                    'zh' => '用于 PlayStation Network 区域钱包充值的数字兑换码。',
                    'tr' => 'Bölgesel PlayStation Network cüzdan yüklemeleri için dijital kodlar.',
                    'fa' => 'کدهای دیجیتال برای شارژ کیف پول منطقه‌ای پلی‌استیشن نتورک.',
                    'ar' => 'أكواد رقمية لشحن رصيد محفظة PlayStation Network الإقليمية.',
                ],
            ],
            [
                'slug' => 'playstation-plus',
                'icon' => 'bi-controller',
                'sort_order' => 2,
                'name' => [
                    'en' => 'PlayStation Plus',
                    'ru' => 'Подписки PlayStation Plus',
                    'zh' => 'PlayStation Plus 会员',
                    'tr' => 'PlayStation Plus Üyelikleri',
                    'fa' => 'اشتراک پلی‌استیشن پلاس',
                    'ar' => 'اشتراكات بلايستيشن بلس',
                ],
                'description' => [
                    'en' => 'Official redeemable subscription vouchers for Essential, Extra, and Deluxe/Premium tiers.',
                    'ru' => 'Официальные ваучеры активации подписки PS Plus для вашего регионального аккаунта.',
                    'zh' => '适用于对应区域账号的官方 PlayStation Plus 会员兑换券。',
                    'tr' => 'Bölgesel hesabınız için resmi PlayStation Plus abonelik kodları.',
                    'fa' => 'کدهای رسمی فعال‌سازی اشتراک پلی‌استیشن پلاس برای حساب شخصی شما.',
                    'ar' => 'قسائم اشتراك رسمية لحسابك الشخصي في PlayStation Plus.',
                ],
            ],
            [
                'slug' => 'digital-game-codes',
                'icon' => 'bi-joystick',
                'sort_order' => 3,
                'name' => [
                    'en' => 'Digital Game Codes',
                    'ru' => 'Цифровые ключи игр',
                    'zh' => '数字游戏激活码',
                    'tr' => 'Dijital Oyun Kodları',
                    'fa' => 'کدهای دیجیتال بازی',
                    'ar' => 'أكواد الألعاب الرقمية',
                ],
                'description' => [
                    'en' => 'Licensed digital activation keys for PC and console storefronts.',
                    'ru' => 'Лицензионные ключи активации игр для ПК и консольных магазинов.',
                    'zh' => 'PC 与主机平台的正版数字游戏激活密钥。',
                    'tr' => 'PC ve konsol mağazaları için lisanslı dijital oyun anahtarları.',
                    'fa' => 'کلیدهای لایسنس اورجینال بازی برای کامپیوتر و کنسول.',
                    'ar' => 'مفاتيح تفعيل ألعاب مرخصة لمنصات الحاسوب والكونسول.',
                ],
            ],
            [
                'slug' => 'game-wallet-top-ups',
                'icon' => 'bi-wallet2',
                'sort_order' => 4,
                'name' => [
                    'en' => 'Game Wallet Top-ups',
                    'ru' => 'Пополнение игровых кошельков',
                    'zh' => '游戏钱包充值卡',
                    'tr' => 'Oyun Cüzdanı Yüklemeleri',
                    'fa' => 'شارژ کیف پول‌های بازی',
                    'ar' => 'شحن محافظ الألعاب',
                ],
                'description' => [
                    'en' => 'Steam, Xbox, Nintendo eShop, and Battlenet prepaid digital gift codes.',
                    'ru' => 'Предоплаченные цифровые карты Steam, Xbox, Nintendo eShop и Battle.net.',
                    'zh' => 'Steam、Xbox、Nintendo eShop 和 Battle.net 预付数字礼品卡。',
                    'tr' => 'Steam, Xbox, Nintendo eShop ve Battle.net ön ödemeli dijital kodları.',
                    'fa' => 'کدهای پیش‌پرداخت استیم، ایکس‌باکس، نینتندو و بتل‌نت.',
                    'ar' => 'بطاقات شحن رقمية لمتاجر Steam وXbox وNintendo eShop.',
                ],
            ],
            [
                'slug' => 'other-digital-products',
                'icon' => 'bi-box-seam',
                'sort_order' => 5,
                'name' => [
                    'en' => 'Other Digital Products',
                    'ru' => 'Прочие цифровые товары',
                    'zh' => '其他数字产品',
                    'tr' => 'Diğer Dijital Ürünler',
                    'fa' => 'سایر محصولات دیجیتال',
                    'ar' => 'منتجات رقمية أخرى',
                ],
                'description' => [
                    'en' => 'Software vouchers, entertainment gift cards, and digital utility licenses.',
                    'ru' => 'Цифровые лицензии ПО и подарочные карты развлекательных сервисов.',
                    'zh' => '软件许可和数字娱乐礼品卡。',
                    'tr' => 'Yazılım lisansları ve dijital eğlence hediye kartları.',
                    'fa' => 'لایسنس‌های نرم‌افزار و گیفت کارت‌های سرگرمی دیجیتال.',
                    'ar' => 'تراخيص برمجيات وبطاقات هدايا رقمية متنوعة.',
                ],
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'icon' => $cat['icon'],
                    'sort_order' => $cat['sort_order'],
                    'is_active' => true,
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                ]
            );
        }

        $supplier = Supplier::query()->firstOrCreate(
            ['name' => '[DEMO] Authorized EU/US Key Distributor'],
            [
                'contact_name' => 'Demo Supply Desk',
                'email' => 'demo-supply@example.invalid',
                'currency' => 'USD',
                'purchase_terms' => 'Demo wholesale terms — test records only.',
                'is_active' => true,
            ]
        );

        $psnInstructions = [
            'en' => '1. Sign in to your personal PlayStation account matching the card region. 2. Open PlayStation Store → Redeem Codes. 3. Enter the 12-digit code and confirm.',
            'ru' => '1. Войдите в личный аккаунт PlayStation, регион которого совпадает с регионом карты. 2. Откройте PlayStation Store → Погашение кодов. 3. Введите 12-значный код и подтвердите.',
            'zh' => '1. 登录与礼品卡区域一致的个人 PlayStation 账号。2. 打开 PlayStation Store → 兑换代码。3. 输入12位代码并确认。',
            'tr' => '1. Kart bölgesiyle eşleşen kişisel PlayStation hesabınıza giriş yapın. 2. PlayStation Store → Kod Kullan menüsünü açın. 3. 12 haneli kodu girip onaylayın.',
            'fa' => '۱. وارد حساب شخصی پلی‌استیشن خود با ریجن مطابق کارت شوید. ۲. به بخش Redeem Codes در استور بروید. ۳. کد ۱۲ رقمی را وارد و تایید کنید.',
            'ar' => '1. سجّل الدخول إلى حساب PlayStation الشخصي المطابق لمنطقة البطاقة. 2. افتح متجر PlayStation ثم استرداد الرموز. 3. أدخل الرمز المكون من 12 خانة وأكد.',
        ];

        $productsData = [
            [
                'category' => 'playstation-store-gift-cards',
                'sku' => 'DEMO-PSN-US-25',
                'slug' => 'demo-psn-gift-card-25-usd-us',
                'region' => 'US',
                'denomination' => '$25 USD',
                'price_usd' => '25.90',
                'cost_usd' => '22.50',
                'delivery_mode' => DeliveryMode::Auto,
                'is_featured' => true,
                'name' => [
                    'en' => '[DEMO] PlayStation Store Gift Card $25 (US)',
                    'ru' => '[DEMO] Карта PlayStation Store $25 (США)',
                    'zh' => '[DEMO] PlayStation Store $25 礼品卡 (美区)',
                    'tr' => '[DEMO] PlayStation Store $25 Hediye Kartı (ABD)',
                    'fa' => '[DEMO] گیفت کارت ۲۵ دلاری پلی‌استیشن (آمریکا)',
                    'ar' => '[DEMO] بطاقة متجر بلايستيشن 25$ (أمريكي)',
                ],
                'description' => [
                    'en' => 'Demo product for testing: Digital $25 PlayStation Store voucher code for United States PSN accounts. Sold independently.',
                    'ru' => 'Демо-товар: цифровой ваучер PlayStation Store номиналом $25 для аккаунтов региона США. Независимый магазин.',
                    'zh' => '测试用演示商品：适用于美区 PSN 账号的 $25 数字充值卡。独立经销商销售。',
                    'tr' => 'Test ürünü: ABD bölgesi PSN hesapları için $25 dijital PlayStation Store kodu. Bağımsız satıcı.',
                    'fa' => 'محصول آزمایشی: کد شارژ ۲۵ دلاری برای اکانت‌های پلی‌استیشن ریجن آمریکا.',
                    'ar' => 'منتج تجريبي: رمز شحن رقمي بقيمة 25 دولار لحسابات PSN الأمريكية.',
                ],
                'region_restrictions' => [
                    'en' => 'Valid ONLY for PlayStation Network accounts registered in the United States (USD). Cannot be redeemed on EU/TR/RU accounts.',
                    'ru' => 'Действует ТОЛЬКО для аккаунтов PSN региона США (USD). Не активируется на аккаунтах EU/TR/RU.',
                    'zh' => '仅限美国 (US) 地区 PSN 账号兑换，不支持其他区域。',
                    'tr' => 'YALNIZCA ABD (US) bölgesi PSN hesaplarında geçerlidir.',
                    'fa' => 'فقط برای حساب‌های PSN ریجن آمریکا (US) معتبر است.',
                    'ar' => 'صالح فقط لحسابات PSN المسجلة في الولايات المتحدة (US).',
                ],
                'activation_instructions' => $psnInstructions,
                'demo_codes' => ['DEMO-PSUS-1001-AAAA', 'DEMO-PSUS-1002-BBBB', 'DEMO-PSUS-1003-CCCC'],
            ],
            [
                'category' => 'playstation-store-gift-cards',
                'sku' => 'DEMO-PSN-US-50',
                'slug' => 'demo-psn-gift-card-50-usd-us',
                'region' => 'US',
                'denomination' => '$50 USD',
                'price_usd' => '51.50',
                'cost_usd' => '45.00',
                'delivery_mode' => DeliveryMode::Auto,
                'is_featured' => true,
                'name' => [
                    'en' => '[DEMO] PlayStation Store Gift Card $50 (US)',
                    'ru' => '[DEMO] Карта PlayStation Store $50 (США)',
                    'zh' => '[DEMO] PlayStation Store $50 礼品卡 (美区)',
                    'tr' => '[DEMO] PlayStation Store $50 Hediye Kartı (ABD)',
                    'fa' => '[DEMO] گیفت کارت ۵۰ دلاری پلی‌استیشن (آمریکا)',
                    'ar' => '[DEMO] بطاقة متجر بلايستيشن 50$ (أمريكي)',
                ],
                'description' => [
                    'en' => 'Demo product for testing: Digital $50 PlayStation Store voucher code for US PSN accounts.',
                    'ru' => 'Демо-товар: цифровой ваучер PlayStation Store $50 для аккаунтов региона США.',
                    'zh' => '测试用演示商品：美区 PSN $50 数字礼品卡。',
                    'tr' => 'Test ürünü: ABD bölgesi PSN hesapları için $50 dijital hediye kartı.',
                    'fa' => 'محصول آزمایشی: کد شارژ ۵۰ دلاری برای ریجن آمریکا.',
                    'ar' => 'منتج تجريبي: رمز شحن بقيمة 50 دولار لحسابات PSN الأمريكية.',
                ],
                'region_restrictions' => [
                    'en' => 'Valid ONLY for United States PSN accounts.',
                    'ru' => 'Только для аккаунтов PSN США.',
                    'zh' => '仅限美区 PSN 账号。',
                    'tr' => 'Yalnızca ABD PSN hesapları içindir.',
                    'fa' => 'فقط برای حساب‌های PSN آمریکا.',
                    'ar' => 'لحسابات PSN الأمريكية فقط.',
                ],
                'activation_instructions' => $psnInstructions,
                'demo_codes' => ['DEMO-PS50-2001-XXXX', 'DEMO-PS50-2002-YYYY'],
            ],
            [
                'category' => 'playstation-store-gift-cards',
                'sku' => 'DEMO-PSN-TR-1000',
                'slug' => 'demo-psn-gift-card-1000-try-tr',
                'region' => 'TR',
                'denomination' => '1000 TRY',
                'price_usd' => '32.90',
                'cost_usd' => '29.00',
                'delivery_mode' => DeliveryMode::Auto,
                'is_featured' => true,
                'name' => [
                    'en' => '[DEMO] PlayStation Store 1000 TRY Card (Turkey)',
                    'ru' => '[DEMO] Карта PlayStation Store 1000 TRY (Турция)',
                    'zh' => '[DEMO] PlayStation Store 1000 TRY 礼品卡 (土耳其区)',
                    'tr' => '[DEMO] PlayStation Store 1000 TRY Kart (Türkiye)',
                    'fa' => '[DEMO] گیفت کارت ۱۰۰۰ لیر پلی‌استیشن (ترکیه)',
                    'ar' => '[DEMO] بطاقة بلايستيشن 1000 ليرة (تركيا)',
                ],
                'description' => [
                    'en' => 'Demo product: Official 1000 TRY voucher code for Turkey PlayStation Network accounts.',
                    'ru' => 'Демо-товар: цифровой код 1000 TRY для турецких аккаунтов PSN.',
                    'zh' => '演示商品：土耳其区 PSN 1000 TRY 兑换码。',
                    'tr' => 'Demo ürün: Türkiye bölgesi PSN hesapları için 1000 TRY dijital kod.',
                    'fa' => 'محصول آزمایشی: کد ۱۰۰۰ لیر برای حساب‌های پلی‌استیشن ترکیه.',
                    'ar' => 'منتج تجريبي: كود 1000 ليرة تركية لحسابات PSN التركية.',
                ],
                'region_restrictions' => [
                    'en' => 'Valid ONLY for Turkey (TR) PSN accounts.',
                    'ru' => 'Действует ТОЛЬКО для аккаунтов PSN региона Турция (TR).',
                    'zh' => '仅限土耳其 (TR) 地区 PSN 账号。',
                    'tr' => 'YALNIZCA Türkiye (TR) bölgesi PSN hesaplarında geçerlidir.',
                    'fa' => 'فقط برای حساب‌های ریجن ترکیه (TR) معتبر است.',
                    'ar' => 'صالح فقط لحسابات PSN التركية (TR).',
                ],
                'activation_instructions' => $psnInstructions,
                'demo_codes' => ['DEMO-PSTR-3001-AAAA', 'DEMO-PSTR-3002-BBBB'],
            ],
            [
                'category' => 'playstation-plus',
                'sku' => 'DEMO-PSPLUS-US-12M',
                'slug' => 'demo-ps-plus-essential-12-months-us',
                'region' => 'US',
                'denomination' => '12 Months',
                'price_usd' => '79.99',
                'cost_usd' => '70.00',
                'delivery_mode' => DeliveryMode::Auto,
                'is_featured' => true,
                'name' => [
                    'en' => '[DEMO] PlayStation Plus Essential 12 Months (US)',
                    'ru' => '[DEMO] PlayStation Plus Essential 12 месяцев (США)',
                    'zh' => '[DEMO] PlayStation Plus Essential 12个月 (美区)',
                    'tr' => '[DEMO] PlayStation Plus Essential 12 Ay (ABD)',
                    'fa' => '[DEMO] اشتراک ۱۲ ماهه پلی‌استیشن پلاس اسنشال (آمریکا)',
                    'ar' => '[DEMO] اشتراك PlayStation Plus Essential 12 شهر (أمريكي)',
                ],
                'description' => [
                    'en' => 'Demo voucher: 12-month PlayStation Plus Essential subscription code for your own US PSN account.',
                    'ru' => 'Демо-ваучер: код подписки PS Plus Essential на 12 месяцев для вашего личного аккаунта США.',
                    'zh' => '演示兑换码：适用于个人美区 PSN 账号的12个月会员码。',
                    'tr' => 'Demo kod: Kişisel ABD PSN hesabınız için 12 aylık PS Plus Essential kodu.',
                    'fa' => 'کد آزمایشی اشتراک ۱۲ ماهه PS Plus Essential برای اکانت شخصی آمریکا.',
                    'ar' => 'رمز تجريبي لاشتراك PS Plus Essential لمدة 12 شهراً لحسابك الأمريكي.',
                ],
                'region_restrictions' => [
                    'en' => 'Redeemable on US PSN accounts only. Active subscription extends current Essential term.',
                    'ru' => 'Активируется только на аккаунтах США (US).',
                    'zh' => '仅限美区 PSN 账号激活。',
                    'tr' => 'Yalnızca ABD PSN hesaplarında kullanılabilir.',
                    'fa' => 'فقط قابل فعال‌سازی روی اکانت‌های آمریکا.',
                    'ar' => 'قابل للاسترداد على حسابات PSN الأمريكية فقط.',
                ],
                'activation_instructions' => $psnInstructions,
                'demo_codes' => ['DEMO-PLUS-4001-AAAA', 'DEMO-PLUS-4002-BBBB'],
            ],
            [
                'category' => 'digital-game-codes',
                'sku' => 'DEMO-STEAM-GAME-EU',
                'slug' => 'demo-pc-action-rpg-steam-key-eu',
                'region' => 'EU',
                'denomination' => 'Standard Edition',
                'price_usd' => '39.90',
                'cost_usd' => '31.00',
                'delivery_mode' => DeliveryMode::Auto,
                'is_featured' => true,
                'name' => [
                    'en' => '[DEMO] Action RPG Digital Key (Steam EU)',
                    'ru' => '[DEMO] Цифровой ключ Action RPG (Steam EU)',
                    'zh' => '[DEMO] 动作 RPG 数字激活码 (Steam 欧区)',
                    'tr' => '[DEMO] Aksiyon RPG Dijital Anahtar (Steam EU)',
                    'fa' => '[DEMO] کلید دیجیتال بازی اکشن RPG (استیم اروپا)',
                    'ar' => '[DEMO] مفتاح لعبة أكشن RPG رقمي (Steam أوروبا)',
                ],
                'description' => [
                    'en' => 'Demo licensed PC game activation code for Steam EU storefront.',
                    'ru' => 'Демо-ключ лицензионной ПК-игры для активации в Steam (EU).',
                    'zh' => '演示 Steam 欧区正版 PC 游戏激活密钥。',
                    'tr' => 'Steam EU mağazası için lisanslı demo PC oyun anahtarı.',
                    'fa' => 'کلید آزمایشی بازی اورجینال کامپیوتر برای استیم اروپا.',
                    'ar' => 'مفتاح تجريبي للعبة حاسوب مرخصة لمتجر Steam الأوروبي.',
                ],
                'region_restrictions' => [
                    'en' => 'Activates ONLY on Steam accounts with European Union / EEA store region.',
                    'ru' => 'Активируется только на аккаунтах Steam региона EU.',
                    'zh' => '仅限欧洲区 Steam 账号激活。',
                    'tr' => 'Yalnızca Avrupa (EU) bölgesi Steam hesaplarında etkinleştirilir.',
                    'fa' => 'فقط روی اکانت‌های استیم ریجن اروپا فعال می‌شود.',
                    'ar' => 'يُفعّل فقط على حسابات Steam الأوروبية.',
                ],
                'activation_instructions' => [
                    'en' => 'Open Steam → Games → Activate a Product on Steam → Paste your key.',
                    'ru' => 'Откройте Steam → Игры → Активировать в Steam → Введите ключ.',
                    'zh' => '打开 Steam → 游戏 → 在 Steam 上激活产品 → 输入密钥。',
                    'tr' => 'Steam → Oyunlar → Steam’de Ürün Etkinleştir → Anahtarı girin.',
                    'fa' => 'استیم را باز کنید ← Games ← Activate a Product on Steam ← کلید را وارد کنید.',
                    'ar' => 'افتح Steam ← الألعاب ← تفعيل منتج على Steam ← ألصق المفتاح.',
                ],
                'demo_codes' => ['DEMO-STEU-5001-AAAA', 'DEMO-STEU-5002-BBBB'],
            ],
            [
                'category' => 'game-wallet-top-ups',
                'sku' => 'DEMO-STEAM-USD-20',
                'slug' => 'demo-steam-wallet-20-usd-global',
                'region' => 'US',
                'denomination' => '$20 USD',
                'price_usd' => '21.00',
                'cost_usd' => '18.50',
                'delivery_mode' => DeliveryMode::Auto,
                'is_featured' => true,
                'name' => [
                    'en' => '[DEMO] Steam Wallet Gift Code $20 (USD)',
                    'ru' => '[DEMO] Код пополнения Steam Wallet $20 (USD)',
                    'zh' => '[DEMO] Steam 钱包礼品卡 $20 (USD)',
                    'tr' => '[DEMO] Steam Cüzdan Kodu $20 (USD)',
                    'fa' => '[DEMO] گیفت کارت ۲۰ دلاری استیم والت',
                    'ar' => '[DEMO] بطاقة محفظة Steam بقيمة 20$',
                ],
                'description' => [
                    'en' => 'Demo digital wallet code to add $20 USD funds to USD-denominated Steam accounts.',
                    'ru' => 'Демо-код для пополнения долларового кошелька Steam на $20.',
                    'zh' => '演示商品：为美元区 Steam 钱包充值 $20。',
                    'tr' => 'Demo ürün: USD para birimli Steam cüzdanına $20 bakiye ekler.',
                    'fa' => 'محصول آزمایشی: کد شارژ ۲۰ دلاری کیف پول استیم.',
                    'ar' => 'منتج تجريبي: رمز شحن محفظة Steam بقيمة 20 دولار.',
                ],
                'region_restrictions' => [
                    'en' => 'For Steam accounts whose store currency is USD.',
                    'ru' => 'Только для аккаунтов Steam с валютой кошелька USD.',
                    'zh' => '仅限钱包货币为美元 (USD) 的 Steam 账号。',
                    'tr' => 'Yalnızca cüzdan para birimi USD olan Steam hesapları içindir.',
                    'fa' => 'فقط برای حساب‌های استیم با واحد پول USD.',
                    'ar' => 'فقط لحسابات Steam بعملة USD.',
                ],
                'activation_instructions' => [
                    'en' => 'Go to store.steampowered.com/account/redeemwalletcode and enter the code.',
                    'ru' => 'Перейдите на store.steampowered.com/account/redeemwalletcode и введите код.',
                    'zh' => '访问 store.steampowered.com/account/redeemwalletcode 并输入代码。',
                    'tr' => 'store.steampowered.com/account/redeemwalletcode adresinden kodu kullanın.',
                    'fa' => 'به نشانی store.steampowered.com/account/redeemwalletcode بروید و کد را وارد کنید.',
                    'ar' => 'انتقل إلى store.steampowered.com/account/redeemwalletcode وأدخل الرمز.',
                ],
                'demo_codes' => ['DEMO-STWL-6001-AAAA', 'DEMO-STWL-6002-BBBB'],
            ],
            [
                'category' => 'other-digital-products',
                'sku' => 'DEMO-MANUAL-GIFT-GLOBAL',
                'slug' => 'demo-custom-digital-voucher-manual',
                'region' => 'Global',
                'denomination' => '$15 USD',
                'price_usd' => '15.90',
                'cost_usd' => '13.00',
                'delivery_mode' => DeliveryMode::Manual,
                'manual_in_stock' => true,
                'is_featured' => false,
                'name' => [
                    'en' => '[DEMO] Custom Digital Voucher $15 (Manual Delivery)',
                    'ru' => '[DEMO] Универсальный цифровой ваучер $15 (Ручная выдача)',
                    'zh' => '[DEMO] $15 通用数字代金券 (人工发货)',
                    'tr' => '[DEMO] $15 Özel Dijital Kupon (Manuel Teslimat)',
                    'fa' => '[DEMO] ووچر دیجیتال ۱۵ دلاری (تحویل دستی)',
                    'ar' => '[DEMO] قسيمة رقمية مخصصة 15$ (تسليم يدوي)',
                ],
                'description' => [
                    'en' => 'Demo product demonstrating Mode B (Manual Operator Verification & Delivery) workflow.',
                    'ru' => 'Демо-товар для проверки режима B (ручная проверка и выдача кода оператором).',
                    'zh' => '用于测试模式 B（人工审核与发货流程）的演示商品。',
                    'tr' => 'Mod B (Manuel doğrulama ve teslimat) akışını test etmek için demo ürün.',
                    'fa' => 'محصول آزمایشی برای تست حالت B (بررسی و تحویل دستی توسط اپراتور).',
                    'ar' => 'منتج تجريبي لاختبار وضع التسليم اليدوي ومراجعة المشرف.',
                ],
                'region_restrictions' => [
                    'en' => 'Global region; delivered manually by store operator after payment verification.',
                    'ru' => 'Регион Global; код выдаётся оператором после подтверждения оплаты.',
                    'zh' => '全球区；付款确认后由客服人工发货。',
                    'tr' => 'Global bölge; ödeme doğrulamasından sonra operatör tarafından teslim edilir.',
                    'fa' => 'ریجن گلوبال؛ پس از تایید پرداخت به صورت دستی ارسال می‌شود.',
                    'ar' => 'عالمي؛ يُسلّم يدوياً بعد التحقق من الدفع.',
                ],
                'activation_instructions' => [
                    'en' => 'Follow the redemption instructions sent with your verified digital code.',
                    'ru' => 'Следуйте инструкции активации, прикреплённой к выданному коду.',
                    'zh' => '请按照随附的兑换说明使用您的数字代码。',
                    'tr' => 'Teslim edilen dijital kodla birlikte gönderilen yönergeleri izleyin.',
                    'fa' => 'طبق راهنمای ارسالی همراه کد خود عمل کنید.',
                    'ar' => 'اتبع تعليمات التفعيل المرفقة مع الرمز المُسلّم.',
                ],
                'demo_codes' => [],
            ],
        ];

        foreach ($productsData as $index => $item) {
            $category = $categories[$item['category']];

            $product = Product::query()->updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $category->id,
                    'supplier_id' => $supplier->id,
                    'slug' => $item['slug'],
                    'name' => $item['name'],
                    'description' => $item['description'],
                    'activation_instructions' => $item['activation_instructions'],
                    'region' => $item['region'],
                    'region_restrictions' => $item['region_restrictions'],
                    'denomination' => $item['denomination'],
                    'price_usd' => $item['price_usd'],
                    'cost_usd' => $item['cost_usd'],
                    'delivery_mode' => $item['delivery_mode'],
                    'manual_in_stock' => $item['manual_in_stock'] ?? false,
                    'is_featured' => $item['is_featured'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'is_demo' => true,
                ]
            );

            if (! empty($item['demo_codes'])) {
                $inventoryService->importCodes(
                    product: $product,
                    codes: $item['demo_codes'],
                    isDemo: true,
                );
            }
        }
    }
}
