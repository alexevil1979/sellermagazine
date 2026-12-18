<?php

return [
    'brand_name' => env('STORE_BRAND_NAME', 'VaultKey Digital'),
    'brand_domain' => env('STORE_BRAND_DOMAIN', 'vaultkey.store'),
    'support_email' => env('STORE_SUPPORT_EMAIL', 'support@vaultkey.store'),
    'support_telegram' => env('STORE_SUPPORT_TELEGRAM', '@vaultkey_support'),

    'currency' => 'USD',
    'default_locale' => 'en',
    'fallback_locale' => 'en',
    'noindex_site' => filter_var(env('SEO_NOINDEX_SITE', false), FILTER_VALIDATE_BOOLEAN),

    'locales' => [
        'en' => [
            'code' => 'en',
            'label' => 'EN',
            'native' => 'English',
            'html_lang' => 'en',
            'hreflang' => 'en',
            'dir' => 'ltr',
        ],
        'ru' => [
            'code' => 'ru',
            'label' => 'RU',
            'native' => 'Русский',
            'html_lang' => 'ru',
            'hreflang' => 'ru',
            'dir' => 'ltr',
        ],
        'zh' => [
            'code' => 'zh',
            'label' => '中文',
            'native' => '简体中文',
            'html_lang' => 'zh-Hans',
            'hreflang' => 'zh-CN',
            'dir' => 'ltr',
        ],
        'tr' => [
            'code' => 'tr',
            'label' => 'TR',
            'native' => 'Türkçe',
            'html_lang' => 'tr',
            'hreflang' => 'tr',
            'dir' => 'ltr',
        ],
        'fa' => [
            'code' => 'fa',
            'label' => 'فا',
            'native' => 'فارسی',
            'html_lang' => 'fa',
            'hreflang' => 'fa-IR',
            'dir' => 'rtl',
        ],
        'ar' => [
            'code' => 'ar',
            'label' => 'ع',
            'native' => 'العربية',
            'html_lang' => 'ar',
            'hreflang' => 'ar',
            'dir' => 'rtl',
        ],
    ],
];
