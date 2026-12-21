<?php

namespace App\Services\Telegram;

use App\Services\Seo\GuideRepository;

class TelegramHelpService
{
    public function __construct(
        private readonly GuideRepository $guides,
    ) {
    }

    /**
     * @return list<array{key: string, title: string, excerpt: string}>
     */
    public function topics(string $locale = 'en'): array
    {
        $keys = [
            'how_to_buy',
            'how_to_pay',
            'how_to_receive',
            'steam',
            'psn_redeem',
            'psn_region',
            'gift_cards',
            'esim',
            'telegram_stars',
            'code_issue',
            'refunds',
            'faq',
        ];

        $result = [];
        foreach ($keys as $key) {
            $article = $this->article($key, $locale);
            $result[] = [
                'key' => $key,
                'title' => $article['title'],
                'excerpt' => mb_substr(strip_tags($article['body']), 0, 140),
            ];
        }

        return $result;
    }

    /**
     * @return array{key: string, title: string, body: string, url: ?string}
     */
    public function article(string $key, string $locale = 'en'): array
    {
        $loc = $this->normalizeLocale($locale);

        if (str_starts_with($key, 'guide:')) {
            $slug = substr($key, 6);
            $guide = $this->guides->findBySlug($slug, $loc);
            if ($guide !== null) {
                return [
                    'key' => $key,
                    'title' => (string) ($guide['title'] ?: $slug),
                    'body' => $this->formatGuideText($guide),
                    'url' => route('store.guides.show', ['locale' => $loc, 'slug' => $guide['slug']]),
                ];
            }
        }

        $title = trans("telegram.help.topics.{$key}", [], $loc);

        $guideMap = [
            'steam' => 'steam-gifts-region-rules-guide',
            'psn_redeem' => 'how-to-redeem-playstation-gift-card',
            'psn_region' => 'how-to-check-psn-account-region',
            'gift_cards' => 'apple-gift-card-turkey-us-redemption-guide',
            'esim' => 'how-to-install-activate-esim-iphone-android',
            'telegram_stars' => 'how-to-buy-telegram-stars-safely',
        ];

        if (isset($guideMap[$key])) {
            $guide = $this->guides->findBySlug($guideMap[$key], $loc);
            if ($guide !== null) {
                $body = $this->formatGuideText($guide);

                return [
                    'key' => $key,
                    'title' => $guide['title'] ?: $title,
                    'body' => $body,
                    'url' => route('store.guides.show', ['locale' => $loc, 'slug' => $guide['slug']]),
                ];
            }
        }

        if ($key === 'how_to_buy') {
            $steps = (array) trans('store.how_steps', [], $loc);
            $lines = [];
            foreach ($steps as $step) {
                $lines[] = ($step['step'] ?? '') . '. <b>' . ($step['title'] ?? '') . "</b>\n" . ($step['text'] ?? '');
            }

            return [
                'key' => $key,
                'title' => $title,
                'body' => implode("\n\n", $lines),
                'url' => route('store.how-to-buy', ['locale' => $loc]),
            ];
        }

        if ($key === 'how_to_pay') {
            $terms = (array) trans('store.legal.terms_sections', [], $loc);
            $section = $terms[2]['text'] ?? trans('store.legal.terms_body', [], $loc);

            return [
                'key' => $key,
                'title' => $title,
                'body' => (string) $section,
                'url' => route('store.how-to-buy', ['locale' => $loc]),
            ];
        }

        if ($key === 'how_to_receive') {
            $security = $this->guides->findBySlug('zero-trust-aes-256-digital-key-security', $loc);
            $body = $security ? $this->formatGuideText($security) : (string) trans('store.legal.privacy_body', [], $loc);

            return [
                'key' => $key,
                'title' => $title,
                'body' => $body,
                'url' => route('store.security', ['locale' => $loc]),
            ];
        }

        if ($key === 'refunds') {
            $sections = (array) trans('store.legal.refunds_sections', [
                'email' => config('store.support_email'),
                'telegram' => config('store.support_telegram'),
            ], $loc);
            $lines = [];
            foreach ($sections as $s) {
                $lines[] = '<b>' . ($s['title'] ?? '') . "</b>\n" . ($s['text'] ?? '');
            }

            return [
                'key' => $key,
                'title' => $title,
                'body' => implode("\n\n", $lines),
                'url' => route('store.refunds', ['locale' => $loc]),
            ];
        }

        if ($key === 'code_issue') {
            $refunds = (string) trans('store.legal.refunds_body', [], $loc);
            $support = (string) config('store.support_telegram', '@vaultkey_support');

            return [
                'key' => $key,
                'title' => $title,
                'body' => $refunds . "\n\n" . trans('store.sections.support_cta_text', [], $loc) . "\n" . $support,
                'url' => route('store.contacts', ['locale' => $loc]),
            ];
        }

        // FAQ default
        $faqs = (array) trans('store.faq_items', [], $loc);
        $lines = [];
        foreach ($faqs as $faq) {
            $lines[] = '<b>' . ($faq['q'] ?? '') . "</b>\n" . ($faq['a'] ?? '');
        }

        return [
            'key' => 'faq',
            'title' => $title,
            'body' => implode("\n\n", $lines),
            'url' => route('store.faq', ['locale' => $loc]),
        ];
    }

    /**
     * @return list<array{key: string, title: string, excerpt: string, url: ?string}>
     */
    public function search(string $query, string $locale = 'en'): array
    {
        $loc = $this->normalizeLocale($locale);
        $term = mb_strtolower(trim($query));
        if ($term === '') {
            return $this->topics($loc);
        }

        $results = [];

        foreach ($this->topics($loc) as $topic) {
            $article = $this->article($topic['key'], $loc);
            $haystack = mb_strtolower($article['title'] . ' ' . strip_tags($article['body']));
            if (str_contains($haystack, $term)) {
                $results[] = [
                    'key' => $topic['key'],
                    'title' => $article['title'],
                    'excerpt' => mb_substr(strip_tags($article['body']), 0, 160),
                    'url' => $article['url'],
                ];
            }
        }

        // Also match any additional guide articles from GuideRepository
        foreach ($this->guides->all($loc) as $guide) {
            $haystack = mb_strtolower($guide['title'] . ' ' . $guide['excerpt'] . ' ' . json_encode($guide['sections'], JSON_UNESCAPED_UNICODE));
            if (str_contains($haystack, $term)) {
                $url = route('store.guides.show', ['locale' => $loc, 'slug' => $guide['slug']]);
                $already = collect($results)->contains(fn ($r) => $r['url'] === $url);
                if (! $already) {
                    $results[] = [
                        'key' => 'guide:' . $guide['slug'],
                        'title' => $guide['title'],
                        'excerpt' => mb_substr($guide['excerpt'], 0, 160),
                        'url' => $url,
                    ];
                }
            }
        }

        return array_slice($results, 0, 10);
    }

    /**
     * @param  array<string, mixed>  $guide
     */
    private function formatGuideText(array $guide): string
    {
        $parts = [];
        if (! empty($guide['excerpt'])) {
            $parts[] = (string) $guide['excerpt'];
        }

        foreach (array_slice((array) ($guide['sections'] ?? []), 0, 4) as $section) {
            $heading = trim((string) ($section['heading'] ?? ''));
            $body = trim((string) ($section['body'] ?? ''));
            if ($heading !== '' || $body !== '') {
                $parts[] = ($heading !== '' ? "<b>{$heading}</b>\n" : '') . $body;
            }
        }

        return mb_substr(implode("\n\n", $parts), 0, 3200);
    }

    private function normalizeLocale(string $locale): string
    {
        $supported = array_keys(config('store.locales', ['en' => []]));

        return in_array($locale, $supported, true) ? $locale : 'en';
    }
}
