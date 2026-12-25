<?php

return [
    'enabled' => (bool) env('SUPPORT_AI_ENABLED', false),

    'project_label' => env('SUPPORT_AI_PROJECT_LABEL', env('STORE_BRAND_NAME', 'VaultKey Digital')),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'fallback_models' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('GEMINI_FALLBACK_MODELS', 'gemini-flash-latest,gemini-flash-lite-latest'))
        ))),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'temperature' => (float) env('GEMINI_TEMPERATURE', 0.25),
        'max_output_tokens' => (int) env('GEMINI_MAX_OUTPUT_TOKENS', 2048),
        'timeout' => (int) env('GEMINI_TIMEOUT', 35),
    ],

    'fallback_provider' => [
        'api_key' => env('AI_FALLBACK_API_KEY', ''),
        'base_url' => env('AI_FALLBACK_BASE_URL', 'https://openrouter.ai/api/v1'),
        'model' => env('AI_FALLBACK_MODEL', 'openai/gpt-4o-mini'),
        'timeout' => (int) env('AI_FALLBACK_TIMEOUT', 40),
    ],

    'imap' => [
        'enabled' => (bool) env('SUPPORT_IMAP_ENABLED', false),
        'host' => env('SUPPORT_IMAP_HOST', 'mail.hiddifysales.com'),
        'port' => (int) env('SUPPORT_IMAP_PORT', 993),
        'encryption' => env('SUPPORT_IMAP_ENCRYPTION', 'ssl'),
        'folder' => env('SUPPORT_IMAP_FOLDER', 'INBOX'),
        'username' => env('SUPPORT_IMAP_USERNAME', ''),
        'password' => env('SUPPORT_IMAP_PASSWORD', ''),
        'limit' => (int) env('SUPPORT_IMAP_SYNC_LIMIT', 30),
    ],

    'antispam' => [
        'min_seconds' => (int) env('SUPPORT_ANTISPAM_MIN_SECONDS', 3),
        'max_token_age_seconds' => (int) env('SUPPORT_ANTISPAM_MAX_TOKEN_AGE', 7200),
    ],
];
