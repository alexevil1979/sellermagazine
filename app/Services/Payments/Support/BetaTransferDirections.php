<?php

namespace App\Services\Payments\Support;

use App\Models\PaymentGateway;

final class BetaTransferDirections
{
    public const GATEWAY_CODE = 'betatransfer';

    public const OFFER_SEPARATOR = '__';

    /**
     * @return list<array{
     *     code: string,
     *     title: string,
     *     order_currency: string,
     *     balance_currency: string,
     *     min_order: float,
     *     order_to_rub: float,
     *     min_rub: float,
     *     enabled: bool,
     *     client_label: string,
     * }>
     */
    public static function defaultRows(): array
    {
        $rubPerUsd = max(0.0001, (float) config('payments.default_usd_rub_rate', 90.0));
        $rubPerUah = max(0.0001, (float) config('payments.default_rub_per_uah', 2.15));

        $rows = [
            ['code' => 'Card4', 'title' => 'Cascade RU', 'order_currency' => 'RUB', 'balance_currency' => 'RUB', 'min_order' => 1000, 'usd_rate' => 1.0],
            ['code' => 'Card3', 'title' => 'Kaspi', 'order_currency' => 'KZT', 'balance_currency' => 'USD', 'min_order' => 4000, 'usd_rate' => 531.1],
            ['code' => 'P2R_KZT', 'title' => 'Visa/Mastercard KZT P2R', 'order_currency' => 'KZT', 'balance_currency' => 'USD', 'min_order' => 4000, 'usd_rate' => 531.1],
            ['code' => 'P2R_AZN', 'title' => 'AZN P2P', 'order_currency' => 'AZN', 'balance_currency' => 'USD', 'min_order' => 10, 'usd_rate' => 1.78],
            ['code' => 'Card8', 'title' => 'Card KGS Mbank', 'order_currency' => 'KGS', 'balance_currency' => 'USD', 'min_order' => 500, 'usd_rate' => 89.11],
            ['code' => 'Card9', 'title' => 'Card KGS Optima', 'order_currency' => 'KGS', 'balance_currency' => 'USD', 'min_order' => 500, 'usd_rate' => 89.11],
            ['code' => 'P2R_UZS', 'title' => 'UZK P2P', 'order_currency' => 'UZS', 'balance_currency' => 'USD', 'min_order' => 30000, 'usd_rate' => 12686.4],
            ['code' => 'Card5', 'title' => 'Visa/Mastercard UAH', 'order_currency' => 'UAH', 'balance_currency' => 'UAH', 'min_order' => 300, 'usd_rate' => null],
            ['code' => 'Crypto', 'title' => 'Crypto multi', 'order_currency' => 'USD', 'balance_currency' => 'USD', 'min_order' => 5, 'usd_rate' => 1.0],
        ];

        $out = [];
        foreach ($rows as $row) {
            $orderCurrency = strtoupper((string) $row['order_currency']);
            $minOrder = (float) $row['min_order'];
            $orderToRub = self::orderToRubRate($orderCurrency, $row['usd_rate'], $rubPerUsd, $rubPerUah);
            $minRub = round($minOrder * $orderToRub, 2);

            $out[] = [
                'code' => (string) $row['code'],
                'title' => (string) $row['title'],
                'order_currency' => $orderCurrency,
                'balance_currency' => strtoupper((string) $row['balance_currency']),
                'min_order' => $minOrder,
                'order_to_rub' => $orderToRub,
                'min_rub' => $minRub,
                'enabled' => in_array($row['code'], ['Card4', 'Crypto'], true),
                'client_label' => trim((string) $row['title']) . ' (' . $orderCurrency . ')',
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rowsFromGateway(?PaymentGateway $gateway): array
    {
        if ($gateway === null || strtolower((string) $gateway->code) !== self::GATEWAY_CODE) {
            return [];
        }

        $raw = $gateway->cfg('payment_directions');
        if (! is_array($raw) || $raw === []) {
            return self::defaultRows();
        }

        $rows = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $code = trim((string) ($item['code'] ?? ''));
            if ($code === '') {
                continue;
            }
            $orderCurrency = strtoupper(trim((string) ($item['order_currency'] ?? 'RUB')));
            $minOrder = (float) ($item['min_order'] ?? 0);
            $orderToRub = max(0.0001, (float) ($item['order_to_rub'] ?? 1.0));
            $minRub = isset($item['min_rub']) ? (float) $item['min_rub'] : round($minOrder * $orderToRub, 2);
            $label = trim((string) ($item['client_label'] ?? ''));
            if ($label === '') {
                $label = trim((string) ($item['title'] ?? $code)) . ' (' . $orderCurrency . ')';
            }

            $rows[] = [
                'code' => $code,
                'title' => trim((string) ($item['title'] ?? $code)),
                'order_currency' => $orderCurrency,
                'balance_currency' => strtoupper(trim((string) ($item['balance_currency'] ?? $orderCurrency))),
                'min_order' => $minOrder,
                'order_to_rub' => $orderToRub,
                'min_rub' => $minRub,
                'enabled' => (bool) ($item['enabled'] ?? false),
                'client_label' => $label,
            ];
        }

        return $rows !== [] ? $rows : self::defaultRows();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findRow(?PaymentGateway $gateway, string $directionCode): ?array
    {
        $code = trim($directionCode);
        foreach (self::rowsFromGateway($gateway) as $row) {
            if ((string) ($row['code'] ?? '') === $code) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function enabledRowsForAmountRub(?PaymentGateway $gateway, float $amountRub): array
    {
        $amountRub = round($amountRub, 2);

        return array_values(array_filter(
            self::rowsFromGateway($gateway),
            static fn (array $row): bool => (bool) ($row['enabled'] ?? false)
                && (float) ($row['min_rub'] ?? 0) <= $amountRub
        ));
    }

    public static function offerCode(string $directionCode): string
    {
        return self::GATEWAY_CODE . self::OFFER_SEPARATOR . trim($directionCode);
    }

    /**
     * @return array{gateway: string, direction: string}|null
     */
    public static function parseOfferCode(string $code): ?array
    {
        $code = trim($code);
        $prefix = self::GATEWAY_CODE . self::OFFER_SEPARATOR;
        if (! str_starts_with(strtolower($code), $prefix)) {
            return null;
        }
        $direction = substr($code, strlen($prefix));

        return $direction !== '' ? ['gateway' => self::GATEWAY_CODE, 'direction' => $direction] : null;
    }

    private static function orderToRubRate(string $orderCurrency, ?float $usdRate, float $rubPerUsd, float $rubPerUah): float
    {
        return match ($orderCurrency) {
            'RUB' => 1.0,
            'UAH' => $rubPerUah,
            'USD' => $rubPerUsd,
            default => ($usdRate !== null && $usdRate > 0) ? ($rubPerUsd / $usdRate) : 1.0,
        };
    }
}
