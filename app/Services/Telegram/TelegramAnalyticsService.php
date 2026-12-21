<?php

namespace App\Services\Telegram;

use App\Models\TelegramAnalyticsEvent;
use Throwable;

class TelegramAnalyticsService
{
    /**
     * Sensitive keys that must never be stored in analytics metadata.
     *
     * @var list<string>
     */
    private const BLOCKED_META_KEYS = [
        'code', 'codes', 'key', 'pin', 'voucher', 'token', 'secret',
        'password', 'sign', 'signature', 'email', 'card', 'cvv', 'encrypted',
    ];

    /**
     * @param  array{customer_id?: int|null, category_id?: int|null, product_id?: int|null, order_id?: int|null}  $ids
     * @param  array<string, mixed>  $metadata
     */
    public function track(
        string $eventName,
        ?int $telegramId = null,
        string $channel = 'bot',
        string $locale = 'en',
        array $ids = [],
        array $metadata = [],
    ): void {
        try {
            TelegramAnalyticsEvent::create([
                'telegram_id' => $telegramId,
                'customer_id' => $ids['customer_id'] ?? null,
                'channel' => in_array($channel, ['bot', 'miniapp', 'system'], true) ? $channel : 'bot',
                'event_name' => mb_substr(trim($eventName), 0, 64),
                'locale' => mb_substr($locale, 0, 8),
                'category_id' => $ids['category_id'] ?? null,
                'product_id' => $ids['product_id'] ?? null,
                'order_id' => $ids['order_id'] ?? null,
                'metadata' => $metadata !== [] ? $this->sanitizeMetadata($metadata) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Analytics must never interrupt commercial flows
        }
    }

    /**
     * @return array<string, int|float>
     */
    public function funnelSummary(int $days = 30): array
    {
        $since = now()->subDays(max(1, min(365, $days)));

        $counts = TelegramAnalyticsEvent::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('event_name, COUNT(*) as cnt')
            ->groupBy('event_name')
            ->pluck('cnt', 'event_name')
            ->map(fn ($v): int => (int) $v)
            ->all();

        $starts = $counts['bot_start'] ?? 0;
        $productViews = $counts['product_view'] ?? 0;
        $ordersCreated = $counts['order_created'] ?? 0;
        $paymentsConfirmed = $counts['payment_confirmed'] ?? 0;

        return [
            'bot_start' => $starts,
            'catalog_open' => $counts['catalog_open'] ?? 0,
            'category_view' => $counts['category_view'] ?? 0,
            'search' => $counts['search'] ?? 0,
            'product_view' => $productViews,
            'cart_add' => $counts['cart_add'] ?? 0,
            'checkout_start' => $counts['checkout_start'] ?? 0,
            'order_created' => $ordersCreated,
            'payment_start' => $counts['payment_start'] ?? 0,
            'payment_confirmed' => $paymentsConfirmed,
            'item_delivered' => $counts['item_delivered'] ?? 0,
            'support_ticket_created' => $counts['support_ticket_created'] ?? 0,
            'conversion_view_to_order' => $productViews > 0 ? round(($ordersCreated / $productViews) * 100, 1) : 0.0,
            'conversion_order_to_paid' => $ordersCreated > 0 ? round(($paymentsConfirmed / $ordersCreated) * 100, 1) : 0.0,
        ];
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $k => $v) {
            $lowerKey = strtolower((string) $k);
            $blocked = false;
            foreach (self::BLOCKED_META_KEYS as $needle) {
                if (str_contains($lowerKey, $needle)) {
                    $blocked = true;
                    break;
                }
            }
            if ($blocked) {
                continue;
            }
            if (is_array($v)) {
                $clean[$k] = $this->sanitizeMetadata($v);
            } elseif (is_scalar($v) || $v === null) {
                $clean[$k] = is_string($v) ? mb_substr($v, 0, 200) : $v;
            }
        }

        return $clean;
    }
}
