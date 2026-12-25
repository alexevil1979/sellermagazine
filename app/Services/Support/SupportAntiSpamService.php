<?php

namespace App\Services\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SupportAntiSpamService
{
    private const SPAM_PATTERNS = [
        '/\binstagram\s+growth\b/i',
        '/\bpromotion\s+idea\s+for\b/i',
        '/\bvideo\s+promotion\s+for\b/i',
        '/\bseo\s+services?\b/i',
        '/\brank\s+your\s+(?:web)?site\b/i',
        '/\bfirst\s+page\s+of\s+google\b/i',
        '/\bbuy\s+(?:real\s+)?followers\b/i',
        '/\blink\s+building\b/i',
        '/\bguest\s+post(?:ing|s)?\b/i',
        '/\bbacklinks?\s+for\b/i',
        '/\bweb\s+design\s+proposal\b/i',
        '/\bupgrade\s+or\s+build\b/i',
        '/\bboost\s+your\s+traffic\b/i',
        '/\bmarketing\s+proposal\b/i',
        '/\bsocial\s+media\s+growth\b/i',
    ];

    public function issueFormToken(?Carbon $issuedAt = null): string
    {
        $ts = ($issuedAt ?? now())->timestamp;
        $sig = $this->signTimestamp($ts);

        return "{$ts}.{$sig}";
    }

    /**
     * @return array{blocked: bool, reason: ?string}
     */
    public function inspect(Request $request, string $subject, string $message, string $email): array
    {
        if (trim((string) $request->input('website', '')) !== '') {
            return ['blocked' => true, 'reason' => 'honeypot'];
        }

        $token = trim((string) $request->input('_vk_ts', ''));
        $tokenCheck = $this->validateToken($token);
        if ($tokenCheck !== null) {
            return ['blocked' => true, 'reason' => $tokenCheck];
        }

        if (preg_match('#(?:https?://|www\.)\S+#i', $subject) === 1) {
            return ['blocked' => true, 'reason' => 'url_in_subject'];
        }

        $urlMatches = preg_match_all('#(?:https?://|www\.)\S+#i', $message);
        if ($urlMatches !== false && $urlMatches >= 3) {
            return ['blocked' => true, 'reason' => 'too_many_urls'];
        }

        $haystack = $subject . "\n" . $message;
        foreach (self::SPAM_PATTERNS as $pattern) {
            if (preg_match($pattern, $haystack) === 1) {
                return ['blocked' => true, 'reason' => 'spam_pattern'];
            }
        }

        return ['blocked' => false, 'reason' => null];
    }

    private function validateToken(string $token): ?string
    {
        if ($token === '' || ! str_contains($token, '.')) {
            return 'invalid_token';
        }

        [$tsStr, $sig] = explode('.', $token, 2);
        if (! ctype_digit($tsStr) || $sig === '') {
            return 'invalid_token';
        }

        $ts = (int) $tsStr;
        $expected = $this->signTimestamp($ts);
        if (! hash_equals($expected, $sig)) {
            return 'invalid_token';
        }

        $elapsed = now()->timestamp - $ts;
        $minSeconds = max(0, (int) config('support_ai.antispam.min_seconds', 3));
        $maxAge = max(60, (int) config('support_ai.antispam.max_token_age_seconds', 7200));

        if ($elapsed < $minSeconds) {
            return 'too_fast';
        }

        if ($elapsed > $maxAge) {
            return 'token_expired';
        }

        return null;
    }

    private function signTimestamp(int $timestamp): string
    {
        return hash_hmac('sha256', 'support_form:' . $timestamp, (string) config('app.key'));
    }
}
