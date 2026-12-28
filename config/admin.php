<?php

return [
    'path' => env('ADMIN_PATH', 'admin'),
    'default_locale' => env('ADMIN_DEFAULT_LOCALE', 'ru'),
    'locales' => [
        'ru' => 'RU',
        'en' => 'EN',
    ],
    'require_2fa' => filter_var(env('ADMIN_REQUIRE_2FA', true), FILTER_VALIDATE_BOOLEAN),
    'remember_minutes' => max(120, (int) env('ADMIN_REMEMBER_MINUTES', 43200)),
    'two_factor_trust_cookie' => env('ADMIN_2FA_TRUST_COOKIE', 'admin_2fa_trust'),
    'ip_whitelist' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_IP_WHITELIST', ''))
    ))),
];
