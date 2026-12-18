<?php

namespace App\Services\Seo;

class GuideRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(string $locale = 'en'): array
    {
        $lang = $locale === 'ru' ? 'ru' : 'en';

        return array_map(
            fn (array $raw): array => $this->formatGuide($raw, $lang),
            $this->rawGuides()
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug, string $locale = 'en'): ?array
    {
        $lang = $locale === 'ru' ? 'ru' : 'en';

        foreach ($this->rawGuides() as $raw) {
            if ($raw['slug'] === $slug) {
                return $this->formatGuide($raw, $lang);
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function slugs(): array
    {
        return array_column($this->rawGuides(), 'slug');
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function formatGuide(array $raw, string $lang): array
    {
        return [
            'slug' => $raw['slug'],
            'badge' => $raw['badge'],
            'category_keywords' => $raw['category_keywords'],
            'updated_at' => $raw['updated_at'],
            'read_minutes' => $raw['read_minutes'],
            'title' => $raw['title'][$lang] ?? $raw['title']['en'],
            'meta_description' => $raw['meta_description'][$lang] ?? $raw['meta_description']['en'],
            'excerpt' => $raw['excerpt'][$lang] ?? $raw['excerpt']['en'],
            'sections' => $raw['sections'][$lang] ?? $raw['sections']['en'],
            'faqs' => $raw['faqs'][$lang] ?? $raw['faqs']['en'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rawGuides(): array
    {
        return [
            [
                'slug' => 'how-to-check-psn-account-region',
                'badge' => 'PlayStation',
                'category_keywords' => ['psn', 'playstation'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'How to Check Your PlayStation (PSN) Account Region in 30 Seconds',
                    'ru' => 'Как проверить регион аккаунта PlayStation (PSN) за 30 секунд',
                ],
                'meta_description' => [
                    'en' => 'Step-by-step guide to checking your PSN account country on PS5, PS4, and Web before buying PlayStation Store gift cards.',
                    'ru' => 'Пошаговая инструкция: как узнать страну и регион аккаунта PSN на PS5, PS4 и сайте перед покупкой карты пополнения.',
                ],
                'excerpt' => [
                    'en' => 'PlayStation Store codes are strictly region-locked. Confirm your account country before choosing a US, Turkey (TR), EU, or UK voucher.',
                    'ru' => 'Коды PlayStation Store строго привязаны к стране аккаунта. Убедитесь в совпадении региона перед покупкой карты US, Турции (TR), ЕС или UK.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Why PSN Region Verification Matters', 'body' => 'Every PlayStation Store gift card must match the exact country set on your PSN profile when it was created. Attempting to redeem a US USD code on a European or Turkish account will trigger a regional mismatch error.'],
                        ['heading' => 'Check Region on PS5 Console', 'body' => 'Open Settings → Users and Accounts → Account → Address. The country displayed at the bottom (and the currency shown inside the PlayStation Store) determines which PSN Wallet card you need.'],
                        ['heading' => 'Check Region on Web Browser', 'body' => 'Sign in at store.playstation.com and inspect the two-letter country code in the URL (for example /en-us for USA, /en-tr for Turkey, /en-gb for UK, or /pl-pl for Poland).'],
                    ],
                    'ru' => [
                        ['heading' => 'Почему важно проверить регион PSN до оплаты', 'body' => 'Каждая карта пополнения PlayStation Store работает исключительно с аккаунтами той же страны, которая выбрана при регистрации профиля.'],
                        ['heading' => 'Проверка на консоли PS5 и PS4', 'body' => 'Откройте Настройки → Пользователи и учётные записи → Учётная запись → Адрес. Указанная страна и валюта цен в PS Store показывают нужный регион карты.'],
                        ['heading' => 'Проверка в браузере', 'body' => 'Войдите на store.playstation.com и посмотрите код страны в адресной строке браузера (/en-us — США, /en-tr — Турция, /en-gb — Великобритания, /de-de — Германия).'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can I change my existing PSN account country later?', 'a' => 'Sony does not allow changing the country of an existing PSN account. To use another region such as Turkey or USA, players create an additional profile set to that country.'],
                        ['q' => 'Do VaultKey PSN codes work on personal accounts?', 'a' => 'Yes. All codes delivered by VaultKey Digital are official redeemable vouchers meant strictly for your own personal account.'],
                    ],
                    'ru' => [
                        ['q' => 'Можно ли сменить страну уже созданного PSN-аккаунта?', 'a' => 'Sony не позволяет менять регион существующей учётной записи. Для другого стора (например, Турции или США) регистрируется отдельный личный профиль нужной страны.'],
                        ['q' => 'Безопасно ли пополнять свой аккаунт кодами?', 'a' => 'Да, вы активируете официальный одноразовый ваучер в своём личном аккаунте без передачи логина и пароля третьим лицам.'],
                    ],
                ],
            ],
            [
                'slug' => 'psn-turkey-vs-us-vs-eu-comparison',
                'badge' => 'PlayStation',
                'category_keywords' => ['psn'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 4,
                'title' => [
                    'en' => 'PSN Turkey vs PSN US vs PSN EU: Which Region Saves More in 2026–2027?',
                    'ru' => 'PSN Турция, США или Европа: какой регион выгоднее в 2026–2027 году?',
                ],
                'meta_description' => [
                    'en' => 'Objective comparison of PlayStation Store Turkey (TRY), USA (USD), UK (GBP), and Europe (EUR) gift cards, language packs, and game pricing.',
                    'ru' => 'Сравнение регионов PlayStation Store: Турция (TRY), США (USD), Польша (PLN) и Европа (EUR) — цены на игры, языки и пополнение ваучерами.',
                ],
                'excerpt' => [
                    'en' => 'Compare game pricing, localized audio tracks, and gift card denominations across the most popular PlayStation regions.',
                    'ru' => 'Разбираем плюсы и минусы турецкого, американского и европейских регионов PlayStation Store при пополнении картами в USD.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'PSN Turkey (TR) — Lowest Entry Pricing', 'body' => 'Turkish PlayStation Store accounts frequently offer attractive seasonal discounts in TRY, and instant PSN TR gift cards eliminate the hassle of foreign bank cards.'],
                        ['heading' => 'PSN USA (US) — Full Catalog & English Releases', 'body' => 'US accounts receive early pre-orders, clean USD gift card denominations ($10–$100), and broad compatibility across North American DLCs.'],
                        ['heading' => 'PSN EU / UK / Poland — European Language Support', 'body' => 'European stores match EU physical discs for DLC compatibility and often carry broader localized language packs.'],
                    ],
                    'ru' => [
                        ['heading' => 'PSN Турция (TR) — максимальная выгода на скидках', 'body' => 'Турецкий регион остаётся лидером по стоимости подписок PS Plus и сезонных распродаж. Пополнение ваучерами TRY через VaultKey не требует турецких карт.'],
                        ['heading' => 'PSN США (US) — удобные номиналы и ранние релизы', 'body' => 'Американский PS Store идеально подходит при покупке кодов в USD ($10, $25, $50, $100) с широкой библиотекой инди и AAA-игр.'],
                        ['heading' => 'Европа и Польша (PL/DE/UK) — локализации и DLC', 'body' => 'Европейские сторы удобно совмещать с дисковыми изданиями 2-го региона (CUSA/PPSA EU), чтобы дополнения гарантированно подходили.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can I share games from a US or TR account to my main profile?', 'a' => 'Yes, enabling Console Sharing and Offline Play on PS5 allows all profiles on the same console to play installed games.'],
                    ],
                    'ru' => [
                        ['q' => 'Можно ли играть в игры с турецкого или американского аккаунта на основном профиле?', 'a' => 'Да, включите «Общий доступ к консоли и автономная игра» в настройках PS5 — купленные игры будут доступны для всех профилей на вашей консоли.'],
                    ],
                ],
            ],
            [
                'slug' => 'how-to-redeem-playstation-gift-card',
                'badge' => 'PlayStation',
                'category_keywords' => ['psn'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'How to Redeem a PlayStation Store Gift Card on PS5, PS4 & Web',
                    'ru' => 'Как активировать карту пополнения PlayStation Store на PS5, PS4 и ПК',
                ],
                'meta_description' => [
                    'en' => 'Redeem your 12-digit PSN wallet code quickly on PS5, PS4, PlayStation App, or web browser without errors.',
                    'ru' => 'Подробная инструкция по активации 12-значного кода PSN на консоли PS5, PS4 и через сайт PlayStation.',
                ],
                'excerpt' => [
                    'en' => 'Follow these exact steps to redeem your 12-character PSN code immediately after automatic vault delivery.',
                    'ru' => 'Пошаговый алгоритм активации 12-значного ваучера PSN сразу после мгновенной выдачи в личном кабинете.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Step 1: Open Redeem Codes Menu', 'body' => 'On PS5 go to PlayStation Store → More (...) → Redeem Code. On desktop visit store.playstation.com, click your avatar, and pick Redeem Code.'],
                        ['heading' => 'Step 2: Enter the 12-Character Code', 'body' => 'Copy the decrypted code directly from your VaultKey order page using the Copy button to avoid typos, then confirm wallet funding.'],
                    ],
                    'ru' => [
                        ['heading' => 'Шаг 1. Откройте раздел «Погашение кодов»', 'body' => 'На PS5 откройте PlayStation Store → значок «...» → Погашение кодов. На ПК откройте store.playstation.com, нажмите на аватар и выберите «Погашение кодов».'],
                        ['heading' => 'Шаг 2. Вставьте 12-значный код без пробелов', 'body' => 'Скопируйте расшифрованный ключ со страницы заказа VaultKey кнопкой «Копировать» и подтвердите зачисление средств на баланс.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'What if PSN shows "Prepaid card cannot be redeemed in your region"?', 'a' => 'Check that the country of the voucher (e.g. US, TR, UK) matches the country registered on the PSN account you are logged into.'],
                    ],
                    'ru' => [
                        ['q' => 'Что делать при ошибке «Карту нельзя погасить в вашем регионе»?', 'a' => 'Вы вошли в аккаунт другой страны. Проверьте совпадение страны профиля со страной приобретённой карты.'],
                    ],
                ],
            ],
            [
                'slug' => 'steam-gifts-region-rules-guide',
                'badge' => 'Steam',
                'category_keywords' => ['steam'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 4,
                'title' => [
                    'en' => 'Steam Gifts & Digital Keys Region Rules Explained (2026–2027)',
                    'ru' => 'Региональные правила подарков и ключей Steam в 2026–2027 году',
                ],
                'meta_description' => [
                    'en' => 'Understand Steam Gift regional locks across Russia, Kazakhstan, CIS, EU, and Global before ordering official digital PC games.',
                    'ru' => 'Разбираем ограничения подарков (гифтов) Steam по регионам: Россия, Казахстан, СНГ, Европа и Global — как купить без возврата.',
                ],
                'excerpt' => [
                    'en' => 'Avoid Steam region errors by matching your Steam Store country before purchasing automated Steam Gifts in USD.',
                    'ru' => 'Как проверить валюту и страну магазина Steam перед покупкой гифта с мгновенной отправкой.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'How Steam Gift Region Locks Work', 'body' => 'Steam enforces price-parity region rules on cross-border gifts. Before checkout on VaultKey Digital, verify your Steam Account Details → Store Country matches the gift region badge (RU, CIS, IN, CN, EU, Global).'],
                        ['heading' => 'Gift Delivery Directly to Your Account', 'body' => 'For automated Steam Gifts, enter your accurate Steam profile link or friend code on checkout so delivery completes seamlessly after FKWallet payment confirmation.'],
                    ],
                    'ru' => [
                        ['heading' => 'Почему важна страна аккаунта Steam', 'body' => 'Valve ограничивает межрегиональную отправку гифтов при большой разнице цен. Перед заказом убедитесь в настройках «Об аккаунте → Страна магазина», что она совпадает с бейджем товара (RU, CIS, Global и др.).'],
                        ['heading' => 'Мгновенная отправка на ваш профиль', 'body' => 'Укажите корректную ссылку на профиль Steam при оформлении заказа — система автоматически инициирует доставку после подтверждения оплаты.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Is my Steam password ever needed?', 'a' => 'Never. VaultKey Digital delivers official gifts and activation keys without ever asking for account passwords.'],
                    ],
                    'ru' => [
                        ['q' => 'Нужно ли передавать пароль от Steam?', 'a' => 'Никогда. Для отправки гифта или выдачи ключа пароль от вашего аккаунта не требуется.'],
                    ],
                ],
            ],
            [
                'slug' => 'best-travel-esim-turkey-2026-2027',
                'badge' => 'eSIM',
                'category_keywords' => ['esim'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 4,
                'title' => [
                    'en' => 'Best Travel eSIM for Turkey in 2026–2027: Instant Data Plans in USD',
                    'ru' => 'Туристическая eSIM для Турции 2026–2027: тарифы, цены в USD и активация',
                ],
                'meta_description' => [
                    'en' => 'Compare affordable Turkey travel eSIM data packages from 1 GB to 50 GB in USD with instant digital QR delivery.',
                    'ru' => 'Обзор мобильного интернета eSIM в Турции от 1 ГБ до безлимита в USD: моментальный QR-код без роуминга и покупки местной SIM.',
                ],
                'excerpt' => [
                    'en' => 'Skip airport SIM queues in Istanbul or Antalya—install a verified Turkey 4G/5G eSIM data plan in 2 minutes.',
                    'ru' => 'Подключайте скоростной 4G/5G интернет в Стамбуле и Анталье за 2 минуты без очередей в аэропорту и переплат за роуминг.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Why Travelers Choose eSIM for Turkey', 'body' => 'Airport tourist SIM kiosks often charge inflated prices with passport registration delays. A digital eSIM installs before departure and connects immediately upon landing.'],
                        ['heading' => 'Choosing the Right Data Tier', 'body' => 'Short 3–5 day city trips usually require 3–5 GB, while 10–20 GB plans cover maps, messaging, video calls, and remote work comfortably.'],
                    ],
                    'ru' => [
                        ['heading' => 'Почему eSIM выгоднее местной сим-карты в аэропорту', 'body' => 'Физические сим-карты в аэропортах Турции часто продаются с крупной наценкой и требуют регистрации паспорта. Цифровая eSIM устанавливается ещё дома до вылета.'],
                        ['heading' => 'Как выбрать объём трафика', 'body' => 'Для уикенда достаточно 3–5 ГБ, а для отпуска на 7–14 дней с навигацией и мессенджерами оптимальны пакеты на 10–20 ГБ.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can I keep my home WhatsApp number with a travel eSIM?', 'a' => 'Yes. Set the travel eSIM for Mobile Data only while keeping your primary SIM active for calls/SMS and WhatsApp.'],
                    ],
                    'ru' => [
                        ['q' => 'Сохранится ли мой номер в WhatsApp и Telegram?', 'a' => 'Да. eSIM используется только для мобильного интернета, а основной номер и мессенджеры работают без изменений.'],
                    ],
                ],
            ],
            [
                'slug' => 'best-travel-esim-europe-guide',
                'badge' => 'eSIM',
                'category_keywords' => ['esim'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Europe Multi-Country Travel eSIM Guide: 30+ Destinations One Plan',
                    'ru' => 'Единая eSIM для Европы: мобильный интернет в 30+ странах без роуминга',
                ],
                'meta_description' => [
                    'en' => 'Stay connected across France, Germany, Italy, Spain, and the EU with one regional Europe eSIM paid in USD.',
                    'ru' => 'Как выбрать единую региональную eSIM для путешествий по странам Шенгена и ЕС с оплатой в USD и мгновенным получением.',
                ],
                'excerpt' => [
                    'en' => 'Crossing borders in Europe? Learn how regional EU eSIM profiles switch local carrier towers automatically.',
                    'ru' => 'Путешествуете по нескольким странам Европы? Региональная eSIM автоматически переключается между лучшими сетями без доплат.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Single-Country vs Regional Europe eSIM', 'body' => 'If your itinerary spans 2 or more Schengen countries, a regional Europe eSIM saves you from swapping profiles at every border.'],
                    ],
                    'ru' => [
                        ['heading' => 'Страновая или региональная eSIM для ЕС?', 'body' => 'Если маршрут охватывает 2 и более страны (например, Италия + Франция + Германия), выбирайте мультистрановой пакет Europe eSIM.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Does data start counting down immediately after purchase?', 'a' => 'Most eSIM plans begin their validity period only after connecting to a supported mobile tower in the destination region.'],
                    ],
                    'ru' => [
                        ['q' => 'Когда начинается срок действия пакета eSIM?', 'a' => 'Большинство тарифов активируют отсчёт дней только при первом подключении к сети в стране пребывания.'],
                    ],
                ],
            ],
            [
                'slug' => 'how-to-install-activate-esim-iphone-android',
                'badge' => 'eSIM',
                'category_keywords' => ['esim'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'How to Install and Activate an eSIM on iPhone & Android Before Flying',
                    'ru' => 'Как установить и включить eSIM на iPhone и Android перед поездкой',
                ],
                'meta_description' => [
                    'en' => 'Complete checklist for checking carrier-unlock compatibility, scanning your eSIM QR code, and enabling data roaming on arrival.',
                    'ru' => 'Инструкция по установке eSIM на iOS и Android: проверка поддержки устройства, сканирование QR-кода и настройка роуминга данных.',
                ],
                'excerpt' => [
                    'en' => 'Avoid connectivity surprises at the airport by pre-installing your eSIM profile over reliable home Wi-Fi.',
                    'ru' => 'Установите профиль eSIM дома по Wi-Fi за 2 минуты и включите передачу данных сразу после прилёта.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => '1. Verify Phone Compatibility', 'body' => 'Dial *#06# to confirm an EID number appears, and ensure your smartphone is carrier-unlocked.'],
                        ['heading' => '2. Add eSIM on iOS / Android', 'body' => 'Go to Settings → Cellular/Mobile Data → Add eSIM, scan the QR code or paste the SM-DP+ activation code manually, and turn on Data Roaming for that line upon arrival.'],
                    ],
                    'ru' => [
                        ['heading' => '1. Проверьте наличие EID в телефоне', 'body' => 'Наберите *#06# — если в списке есть строка EID и смартфон не заблокирован оператором, устройство поддерживает eSIM.'],
                        ['heading' => '2. Добавьте профиль по QR-коду', 'body' => 'Откройте Настройки → Сотовая связь → Добавить eSIM (на Android: Диспетчер SIM-карт), отсканируйте QR-код и включите «Роуминг данных» на новой линии по прилёту.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can I scan the same eSIM QR code on two phones?', 'a' => 'No. Each eSIM QR profile can only be bound to one device hardware EID.'],
                    ],
                    'ru' => [
                        ['q' => 'Можно ли перенести активированную eSIM на другой телефон?', 'a' => 'Нет, профиль eSIM однократно привязывается к устройству в момент активации.'],
                    ],
                ],
            ],
            [
                'slug' => 'how-to-buy-telegram-stars-safely',
                'badge' => 'Telegram',
                'category_keywords' => ['telegram'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'How to Buy Telegram Stars & Telegram Premium Safely in USD (2026–2027)',
                    'ru' => 'Как выгодно и безопасно купить Telegram Stars и Premium в 2026–2027 году',
                ],
                'meta_description' => [
                    'en' => 'Top up Telegram Stars or gift Telegram Premium in USD using just your @username with automated API delivery.',
                    'ru' => 'Мгновенная покупка Telegram Звёзд и подписки Telegram Premium по @username без наценки App Store и Google Play.',
                ],
                'excerpt' => [
                    'en' => 'Order Telegram Stars in seconds by entering your @username—no app store markups and zero account login required.',
                    'ru' => 'Пополняйте баланс Telegram Stars напрямую по @username без входа в аккаунт и без 30% комиссии мобильных магазинов.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Username-Only Automated Top-Up', 'body' => 'Select the Star bundle, enter your public @username carefully on checkout, and complete FKWallet payment—delivery dispatches automatically via API.'],
                    ],
                    'ru' => [
                        ['heading' => 'Зачисление напрямую по @username', 'body' => 'Выберите пакет звёзд или срок Premium, укажите публичный @username при оформлении заказа — система автоматически отправит пополнение сразу после подтверждения оплаты.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can I send Telegram Stars to a friend?', 'a' => 'Yes! Simply enter the recipient\'s @username during checkout.'],
                    ],
                    'ru' => [
                        ['q' => 'Можно ли купить звёзды или Premium в подарок другу?', 'a' => 'Да, достаточно указать @username получателя в поле заказа.'],
                    ],
                ],
            ],
            [
                'slug' => 'apple-gift-card-turkey-us-redemption-guide',
                'badge' => 'Apple',
                'category_keywords' => ['apple'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Apple Wallet Gift Cards (US, Turkey, RU, 20 Countries): How to Redeem',
                    'ru' => 'Apple Gift Card (Турция, США, РФ, 20 стран): как выбрать и активировать',
                ],
                'meta_description' => [
                    'en' => 'Official App Store & Apple Account gift card guide covering Turkey, USA, Russia, India, UAE, and Europe denominations in USD.',
                    'ru' => 'Пополнение Apple ID и App Store подарочными картами для 20 стран (TR, US, RU, KZ, AE и др.) — инструкция по активации.',
                ],
                'excerpt' => [
                    'en' => 'Fund iCloud+, Apple Music, and App Store purchases with country-matched Apple Wallet voucher codes.',
                    'ru' => 'Оплачивайте iCloud+, Apple Music и подписки в App Store официальными ваучерами Apple для нужной страны.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Match Your Apple Account Country', 'body' => 'Open App Store → Profile → Account Settings → Country/Region. Always pick the Apple Wallet code corresponding to that exact country.'],
                    ],
                    'ru' => [
                        ['heading' => 'Совпадение страны Apple ID', 'body' => 'Откройте App Store → Профиль → Страна или регион. Покупайте подарочную карту строго под страну вашего Apple ID (например, RU, TR или US).'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can Apple Gift Cards pay for iCloud+ storage?', 'a' => 'Yes, redeemed Apple Account balance automatically covers iCloud+, Apple Music, and in-app subscriptions.'],
                    ],
                    'ru' => [
                        ['q' => 'Можно ли оплатить балансом Apple ID хранилище iCloud+?', 'a' => 'Да, после погашения карты средства с баланса Apple ID списываются автоматически за iCloud+ и подписки App Store.'],
                    ],
                ],
            ],
            [
                'slug' => 'roblox-gift-card-regions-robux-guide',
                'badge' => 'Roblox',
                'category_keywords' => ['roblox'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Roblox Gift Cards & Robux Digital Codes: Global vs Regional Guide',
                    'ru' => 'Подарочные карты Roblox и коды Robux: как активировать по регионам',
                ],
                'meta_description' => [
                    'en' => 'Compare Global, US, ID, TR, and EU Roblox wallet gift cards and redeem Robux securely on roblox.com/redeem.',
                    'ru' => 'Официальные коды пополнения Roblox (Global, США, Турция, Европа, Индонезия) и пошаговая активация на roblox.com/redeem.',
                ],
                'excerpt' => [
                    'en' => 'Unlock Robux balances safely on your personal Roblox profile with region-checked digital PIN codes.',
                    'ru' => 'Получайте Робуксы безопасно на личный аккаунт Roblox через проверенные цифровые PIN-коды.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'How to Redeem Roblox PIN Codes', 'body' => 'Log into your personal account at roblox.com/redeem, paste the delivered PIN, and convert the wallet credit into Robux inside your account.'],
                    ],
                    'ru' => [
                        ['heading' => 'Активация кода Roblox', 'body' => 'Авторизуйтесь в своём аккаунте на roblox.com/redeem, введите полученный код и обменяйте зачисленный баланс на Robux.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Are Global Roblox codes supported everywhere?', 'a' => 'Global-badged vouchers support broad activation, whereas country-specific cards (such as TR or ID) require matching account currency/region.'],
                    ],
                    'ru' => [
                        ['q' => 'В чём разница между Global и региональными кодами Roblox?', 'a' => 'Карты с пометкой Global подходят для большинства стран, а региональные (TR, US, ID) требуют совпадения валюты/региона аккаунта.'],
                    ],
                ],
            ],
            [
                'slug' => 'valorant-points-vp-redeem-without-region-error',
                'badge' => 'Valorant',
                'category_keywords' => ['valorant'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'How to Redeem Valorant Points (VP) Digital Codes Without Shard Errors',
                    'ru' => 'Как активировать коды Valorant Points (VP) без ошибки региона',
                ],
                'meta_description' => [
                    'en' => 'Redeem Riot Games Valorant Points cards across EU, NA, TR, BR, and LATAM accounts with instant digital delivery in USD.',
                    'ru' => 'Активация карт Valorant Points (VP) для EU, TR, NA и других серверов Riot Games без блокировок и задержек.',
                ],
                'excerpt' => [
                    'en' => 'Match your Riot shard before buying VP gift cards and unlock weapon skins within seconds.',
                    'ru' => 'Проверьте шард вашего аккаунта Riot Games и пополняйте VP за пару кликов.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Riot Account Shard Verification', 'body' => 'Check your Riot Account region in client Settings → About before selecting an EU, TR, or NA Valorant PIN code.'],
                    ],
                    'ru' => [
                        ['heading' => 'Проверка региона Riot Games', 'body' => 'Уточните сервер аккаунта (EU, TR, NA) в настройках клиента Valorant перед выбором номинала карты VP.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Where do I enter my Valorant VP code?', 'a' => 'Launch Valorant, click the VP icon top-right, select Prepaid Cards & Codes, and submit your code.'],
                    ],
                    'ru' => [
                        ['q' => 'Куда вводить код Valorant Points?', 'a' => 'В клиенте игры нажмите на иконку VP в правом верхнем углу и выберите «Карты предоплаты и коды».'],
                    ],
                ],
            ],
            [
                'slug' => 'xbox-game-pass-core-digital-code-guide',
                'badge' => 'Xbox',
                'category_keywords' => ['xbox', 'gamepass'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Xbox Wallet Codes & Game Pass Core: Region & Redemption Guide',
                    'ru' => 'Коды пополнения Xbox и подписка Game Pass Core: гид по регионам',
                ],
                'meta_description' => [
                    'en' => 'Buy official 25-character Microsoft Xbox gift cards and Game Pass Core vouchers in USD with transparent region rules.',
                    'ru' => 'Покупка и активация 25-значных кодов Xbox Gift Card и Game Pass Core на redeem.microsoft.com.',
                ],
                'excerpt' => [
                    'en' => 'Learn how to redeem 25-character Xbox wallet vouchers and subscription keys safely on your Microsoft account.',
                    'ru' => 'Инструкция по безопасной активации 25-значных ключей Xbox и Game Pass на личной учётной записи Microsoft.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Redeeming Your 25-Character Key', 'body' => 'Sign in at redeem.microsoft.com with your personal Microsoft account matching the card region (US, UK, TR, EU) and confirm activation.'],
                    ],
                    'ru' => [
                        ['heading' => 'Активация 25-значного ключа Microsoft', 'body' => 'Войдите в свой аккаунт на redeem.microsoft.com (регион профиля должен совпадать с картой) и введите полученный 25-значный код.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Do Xbox wallet codes expire quickly?', 'a' => 'Once redeemed onto your Microsoft account, wallet balances generally follow regional Microsoft terms. Redeem promptly after purchase.'],
                    ],
                    'ru' => [
                        ['q' => 'Можно ли активировать ключ Xbox прямо с консоли?', 'a' => 'Да, откройте приложение Microsoft Store на консоли Xbox и выберите в левом меню пункт «Использовать код».'],
                    ],
                ],
            ],
            [
                'slug' => 'razer-gold-global-vs-regional-pin-guide',
                'badge' => 'Razer Gold',
                'category_keywords' => ['razer'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Razer Gold PINs Explained: Global USD vs Regional Wallets (2026–2027)',
                    'ru' => 'Razer Gold PIN: в чём разница между Global (USD) и региональными кодами',
                ],
                'meta_description' => [
                    'en' => 'Top up Razer Gold wallet safely with Global, US, EU, TR, and Asia PINs paid in USD with instant delivery.',
                    'ru' => 'Пополнение кошелька Razer Gold кодами Global, US, EU, TR и Азии с мгновенной выдачей в USD.',
                ],
                'excerpt' => [
                    'en' => 'Make sure your Razer Gold wallet currency matches the PIN region before purchasing top-up vouchers.',
                    'ru' => 'Убедитесь, что валюта вашего кошелька gold.razer.com совпадает с регионом выбранного PIN-кода.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Checking Wallet Currency Compatibility', 'body' => 'Global Razer Gold PINs fund USD Global wallets, whereas regional codes (TR, MY, IN, BR) require a wallet registered in that country.'],
                    ],
                    'ru' => [
                        ['heading' => 'Совместимость валюты кошелька', 'body' => 'Global-ваучеры пополняют долларовый Razer Gold Global кошелёк, а национальные карты (TR, IN, MY) предназначены для локальных кошельков.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'What games support Razer Gold?', 'a' => 'Razer Gold supports thousands of PC and mobile titles including PUBG Mobile, Mobile Legends, Genshin Impact, and Riot titles.'],
                    ],
                    'ru' => [
                        ['q' => 'Где можно тратить баланс Razer Gold?', 'a' => 'Razer Gold принимается в тысячах игр (PUBG Mobile, Mobile Legends, Genshin Impact и др.) с бонусами Razer Silver.'],
                    ],
                ],
            ],
            [
                'slug' => 'google-play-gift-card-country-lock-guide',
                'badge' => 'Google Play',
                'category_keywords' => ['google'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Google Play Gift Cards Country Lock: How to Avoid Activation Errors',
                    'ru' => 'Подарочные карты Google Play: как избежать ошибки страны при активации',
                ],
                'meta_description' => [
                    'en' => 'Official guidance on matching your Google Play country profile with US, TR, DE, JP, UK, and IN Google Play gift codes.',
                    'ru' => 'Как проверить страну платёжного профиля Google Play перед покупкой кодов США, Турции, Германии, Японии и других стран.',
                ],
                'excerpt' => [
                    'en' => 'Google enforces strict country checks on Play Store codes. Read these quick steps before redeeming.',
                    'ru' => 'Google жёстко проверяет совпадение страны аккаунта и IP при погашении карт — проверьте профиль заранее.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Payment Profile & IP Rules', 'body' => 'Your Google Play Country & Profiles setting must match the code country, and redemption should occur from that same country environment.'],
                    ],
                    'ru' => [
                        ['heading' => 'Платёжный профиль Google', 'body' => 'Страна в Google Pay / Play Маркете и регион сети при погашении должны полностью соответствовать стране выбранного ваучера.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can a Google Play code change my account country?', 'a' => 'No. Google Play country is configured in your Google Payments profile once per 12 months.'],
                    ],
                    'ru' => [
                        ['q' => 'Меняет ли код страну Google-аккаунта автоматически?', 'a' => 'Нет, регион настраивается отдельно в настройках платёжного профиля Google.'],
                    ],
                ],
            ],
            [
                'slug' => 'nintendo-eshop-region-free-vs-store-region',
                'badge' => 'Nintendo',
                'category_keywords' => ['nintendo'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 3,
                'title' => [
                    'en' => 'Nintendo eShop Gift Cards (US, UK, EU, JP): Store Region Explained',
                    'ru' => 'Карты Nintendo eShop (US, UK, EU, JP): как работает регион на Switch',
                ],
                'meta_description' => [
                    'en' => 'Understand why Nintendo Switch hardware is region-free while eShop gift cards require matching account country.',
                    'ru' => 'Почему консоль Nintendo Switch не имеет региональных ограничений, но карты оплаты eShop привязаны к стране аккаунта.',
                ],
                'excerpt' => [
                    'en' => 'Switch consoles play games globally, while eShop balances are tied to your Nintendo Account country.',
                    'ru' => 'Игры работают на любой консоли Switch, но валюта баланса eShop привязана к региону вашего Nintendo Account.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'Account Country vs Console Region', 'body' => 'Note that Nintendo does not allow changing an Account country while unspent eShop funds remain on your balance. Spend remaining balance or use dedicated regional cards.'],
                    ],
                    'ru' => [
                        ['heading' => 'Баланс и смена страны в Nintendo Account', 'body' => 'Nintendo не даёт сменить страну профиля при ненулевом остатке средств, поэтому проще использовать карту пополнения под текущий регион или отдельный профиль.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Can I buy USD eShop codes on VaultKey?', 'a' => 'Yes, US, UK (GBP), EU (EUR), and Japan (JPY) eShop codes are priced transparently in USD.'],
                    ],
                    'ru' => [
                        ['q' => 'Какие регионы eShop поддерживаются?', 'a' => 'Доступны карты США, Великобритании (GBP), Еврозоны (EUR), Японии и др. с удобной оплатой в USD.'],
                    ],
                ],
            ],
            [
                'slug' => 'zero-trust-aes-256-digital-key-security',
                'badge' => 'Security',
                'category_keywords' => ['psn', 'steam', 'apple'],
                'updated_at' => '2026-12-18',
                'read_minutes' => 4,
                'title' => [
                    'en' => 'Zero-Trust Digital Commerce: How AES-256 Vault Encryption Protects Buyers',
                    'ru' => 'Безопасная покупка цифровых ключей в 2026–2027: шифрование AES-256 и Zero-Trust',
                ],
                'meta_description' => [
                    'en' => 'Inside VaultKey Digital security architecture: AES-256 key vaulting, cryptographic webhook verification, and private order tokens.',
                    'ru' => 'Архитектура защиты VaultKey Digital: шифрование ключей AES-256, серверная проверка подписей FKWallet и приватные токены доступа.',
                ],
                'excerpt' => [
                    'en' => 'Learn why cryptographic payment verification and encrypted key storage eliminate common marketplace risks.',
                    'ru' => 'Как криптографическая проверка платежей и шифрование базы данных защищают покупателей от утечек и подмены кодов.',
                ],
                'sections' => [
                    'en' => [
                        ['heading' => 'AES-256 At-Rest Encryption & Masked Logs', 'body' => 'Every digital voucher is encrypted using AES-256 before hitting disk and deduplicated via HMAC-SHA256—raw codes never appear in server logs or public APIs.'],
                        ['heading' => 'Server-Verified Payment Confirmations', 'body' => 'We never mark an order paid based solely on a browser redirect. Delivery triggers exclusively after server-to-server cryptographic verification from FKWallet.io.'],
                    ],
                    'ru' => [
                        ['heading' => 'Шифрование AES-256 и защита от дублей', 'body' => 'Все цифровые коды в базе шифруются алгоритмом AES-256 и контролируются по HMAC-SHA256 хэшу, благодаря чему один и тот же ключ невозможно продать дважды.'],
                        ['heading' => 'Серверное подтверждение оплаты', 'body' => 'Возврат пользователя в браузере никогда не подтверждает оплату — выдача запускается только после криптографически проверенного webhook от платёжного шлюза.'],
                    ],
                ],
                'faqs' => [
                    'en' => [
                        ['q' => 'Who can view my delivered digital code?', 'a' => 'Only the authenticated account owner or someone possessing your private hashed order access token link.'],
                    ],
                    'ru' => [
                        ['q' => 'Кто имеет доступ к выданному ключу?', 'a' => 'Только вы в своём личном кабинете или по приватной ссылке заказа с односторонне хэшированным токеном.'],
                    ],
                ],
            ],
        ];
    }
}
