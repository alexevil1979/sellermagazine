<?php

return [
    'path' => env('ADMIN_PATH', 'admin'),
    'default_locale' => env('ADMIN_DEFAULT_LOCALE', 'ru'),
    'locales' => [
        'ru' => 'RU',
        'en' => 'EN',
    ],
    'require_2fa' => filter_var(env('ADMIN_REQUIRE_2FA', true), FILTER_VALIDATE_BOOLEAN),
    'ip_whitelist' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ADMIN_IP_WHITELIST', ''))
    ))),
];
