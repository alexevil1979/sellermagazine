<?php

return [
    'enabled' => filter_var(env('TELEGRAM_BOT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
    'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID', ''),
    'api_base_url' => env('TELEGRAM_API_URL', 'https://api.telegram.org'),
    'timeout_seconds' => (int) env('TELEGRAM_TIMEOUT_SECONDS', 10),
];
