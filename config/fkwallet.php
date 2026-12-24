<?php

return [
    'mode' => env('FKWALLET_MODE', 'fk_merchant'), // fk_merchant | fkwallet_direct

    'fkwallet' => [
        'base_url' => env('FKWALLET_API_URL', 'https://api.fkwallet.io/v1'),
        'public_key' => env('FKWALLET_PUBLIC_KEY', ''),
        'private_key' => env('FKWALLET_PRIVATE_KEY', ''),
        'currency_id' => (int) env('FKWALLET_CURRENCY_ID', 2), // USD currency ID in FKWallet
        'preferred_currency_ids' => array_values(array_filter(array_map(
            'intval',
            explode(',', (string) env('FKWALLET_PREFERRED_CURRENCY_IDS', '2,11,1,3,20'))
        ))), // USD -> USDT -> RUB -> EUR -> TON
        'auto_retry_on_insufficient_balance' => filter_var(env('FKWALLET_AUTO_RETRY_INSUFFICIENT', true), FILTER_VALIDATE_BOOLEAN),
        'auto_retry_max_minutes' => (int) env('FKWALLET_AUTO_RETRY_MAX_MINUTES', 180),
        'account' => env('FKWALLET_ACCOUNT', ''),
    ],

    'freekassa' => [
        'api_base_url' => env('FREEKASSA_API_URL', 'https://api.fk.life/v1'),
        'sci_url' => env('FREEKASSA_SCI_URL', 'https://pay.fk.money/'),
        'shop_id' => env('FREEKASSA_SHOP_ID', ''),
        'api_key' => env('FREEKASSA_API_KEY', ''),
        'secret_word_1' => env('FREEKASSA_SECRET_WORD_1', ''),
        'secret_word_2' => env('FREEKASSA_SECRET_WORD_2', ''),
        'payment_system_id' => env('FREEKASSA_PAYMENT_SYSTEM_ID', ''),
        'use_sci_checkout' => filter_var(env('FREEKASSA_USE_SCI_CHECKOUT', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', env('FKWALLET_ALLOWED_IPS', '168.119.157.136,168.119.60.227,178.154.197.79,51.250.54.238,141.133.135.95'))
    ))),

    'verify_ip' => filter_var(env('FKWALLET_VERIFY_IP', true), FILTER_VALIDATE_BOOLEAN),
    'timeout_seconds' => (int) env('FKWALLET_TIMEOUT_SECONDS', 15),
];
