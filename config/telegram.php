<?php

return [
    'enabled' => filter_var(env('TELEGRAM_BOT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
    'bot_username' => env('TELEGRAM_BOT_USERNAME', ''),
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET', ''),
    'mini_app_url' => env('TELEGRAM_MINI_APP_URL', ''),
    'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID', ''),
    'admin_ids' => array_values(array_filter(array_map(
        fn (string $v): int => (int) trim($v),
        explode(',', (string) env('TELEGRAM_ADMIN_IDS', ''))
    ), fn (int $id): bool => $id > 0)),
    'init_data_ttl_seconds' => (int) env('TELEGRAM_INIT_DATA_TTL', 86400),
    'rate_limit_per_minute' => (int) env('TELEGRAM_RATE_LIMIT', 60),
    'api_base_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),
    'timeout_seconds' => (int) env('TELEGRAM_TIMEOUT_SECONDS', 10),
];
