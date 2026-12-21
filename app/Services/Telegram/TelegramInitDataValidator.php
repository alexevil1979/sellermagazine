<?php

namespace App\Services\Telegram;

class TelegramInitDataValidator
{
    /**
     * Validate Telegram WebApp initData per official specification:
     * https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
     *
     * @return array{auth_date: int, user: array<string, mixed>, start_param: ?string, query_id: ?string, raw: array<string, string>}|null
     */
    public function validate(string $initData, ?string $botToken = null, ?int $maxAgeSeconds = null): ?array
    {
        $token = $botToken !== null ? trim($botToken) : trim((string) config('telegram.bot_token', ''));
        if ($initData === '' || $token === '') {
            return null;
        }

        parse_str($initData, $parsed);
        if (! is_array($parsed) || empty($parsed['hash']) || ! is_string($parsed['hash'])) {
            return null;
        }

        $providedHash = strtolower(trim($parsed['hash']));
        unset($parsed['hash']);

        $pairs = [];
        foreach ($parsed as $key => $value) {
            if (is_array($value)) {
                return null;
            }
            $pairs[$key] = "{$key}={$value}";
        }
        ksort($pairs);
        $dataCheckString = implode("\n", $pairs);

        $secretKey = hash_hmac('sha256', $token, 'WebAppData', true);
        $calculatedHash = strtolower(hash_hmac('sha256', $dataCheckString, $secretKey));

        if (! hash_equals($calculatedHash, $providedHash)) {
            return null;
        }

        $authDate = isset($parsed['auth_date']) && ctype_digit((string) $parsed['auth_date'])
            ? (int) $parsed['auth_date']
            : 0;
        if ($authDate <= 0) {
            return null;
        }

        $ttl = $maxAgeSeconds ?? (int) config('telegram.init_data_ttl_seconds', 86400);
        if ($ttl > 0 && (time() - $authDate) > $ttl) {
            return null;
        }

        if ($authDate > (time() + 300)) {
            return null;
        }

        $userRaw = $parsed['user'] ?? '';
        $user = is_string($userRaw) ? json_decode($userRaw, true) : null;
        if (! is_array($user) || empty($user['id']) || ! is_numeric($user['id'])) {
            return null;
        }

        return [
            'auth_date' => $authDate,
            'user' => $user,
            'start_param' => isset($parsed['start_param']) ? (string) $parsed['start_param'] : null,
            'query_id' => isset($parsed['query_id']) ? (string) $parsed['query_id'] : null,
            'raw' => array_map('strval', $parsed),
        ];
    }

    /**
     * Helper to generate a signed initData string for tests.
     *
     * @param  array<string, mixed>  $user
     * @param  array<string, string>  $extra
     */
    public static function signForTesting(array $user, string $botToken, ?int $authDate = null, array $extra = []): string
    {
        $data = array_merge($extra, [
            'auth_date' => (string) ($authDate ?? time()),
            'user' => json_encode($user, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        ksort($data);

        $checkPairs = [];
        foreach ($data as $k => $v) {
            $checkPairs[] = "{$k}={$v}";
        }
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', true);
        $data['hash'] = hash_hmac('sha256', implode("\n", $checkPairs), $secretKey);

        return http_build_query($data);
    }
}
