<?php

namespace App\Services\FKWallet;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FKWalletOnlineProductsClient
{
    public function isConfigured(): bool
    {
        return $this->publicKey() !== '' && $this->privateKey() !== '';
    }

    public function sign(?string $rawJsonBody = null): string
    {
        return hash('sha256', ($rawJsonBody ?? '') . $this->privateKey());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCurrencies(): array
    {
        $json = $this->get('currencies');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * Fetch wallet balances across all currencies.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBalances(): array
    {
        $json = $this->get('balance');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        $json = $this->get('op/categories');

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCategoryProducts(int $categoryId): array
    {
        $json = $this->get("op/categories/{$categoryId}/products");

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * Fetch products for multiple leaf categories concurrently in batches.
     *
     * @param  array<int, int>  $categoryIds
     * @return array{products_by_category: array<int, array<int, array<string, mixed>>>, errors: int}
     */
    public function getCategoryProductsBatch(array $categoryIds, int $concurrency = 10): array
    {
        $this->assertConfigured();

        $publicKey = $this->publicKey();
        $baseUrl = $this->baseUrl();
        $sign = $this->sign(null);
        $timeout = (int) config('fkwallet.timeout_seconds', 20);

        $results = [];
        $errors = 0;

        foreach (array_chunk(array_values($categoryIds), max(1, $concurrency)) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $baseUrl, $publicKey, $sign, $timeout): array {
                $requests = [];
                foreach ($chunk as $categoryId) {
                    $url = "{$baseUrl}/{$publicKey}/op/categories/{$categoryId}/products";
                    $requests[] = $pool->as((string) $categoryId)
                        ->timeout($timeout)
                        ->retry(1, 200, throw: false)
                        ->withHeaders([
                            'Accept' => 'application/json',
                            'Content-Type' => 'application/json',
                            'Authorization' => "Bearer {$sign}",
                        ])
                        ->get($url);
                }

                return $requests;
            });

            foreach ($chunk as $categoryId) {
                $key = (string) $categoryId;
                $response = $responses[$key] ?? null;

                if ($response instanceof Throwable || ! ($response instanceof Response) || ! $response->successful()) {
                    $errors++;
                    Log::warning('FKWallet category products fetch failed', [
                        'category_id' => $categoryId,
                        'status' => $response instanceof Response ? $response->status() : null,
                        'error' => $response instanceof Throwable ? $response->getMessage() : null,
                    ]);
                    continue;
                }

                $json = $response->json();
                if (! is_array($json) || ($json['status'] ?? null) !== 'ok') {
                    $errors++;
                    continue;
                }

                $results[(int) $categoryId] = is_array($json['data'] ?? null) ? $json['data'] : [];
            }
        }

        return [
            'products_by_category' => $results,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function validateOrder(
        int $onlineProductId,
        int $currencyId,
        ?float $amount = null,
        array $fields = [],
    ): array {
        $payload = [
            'online_product_id' => $onlineProductId,
            'currency_id' => $currencyId,
            'fields' => $fields === [] ? new \stdClass() : $fields,
        ];

        if ($amount !== null && $amount > 0) {
            $payload['amount'] = round($amount, 2);
        }

        return $this->postJson('op/validate', $payload);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    public function createOrder(
        int $onlineProductId,
        int $currencyId,
        ?float $amount,
        array $fields,
        string $idempotenceKey,
    ): array {
        $payload = [
            'online_product_id' => $onlineProductId,
            'currency_id' => $currencyId,
            'fields' => $fields === [] ? new \stdClass() : $fields,
            'idempotence_key' => $idempotenceKey,
        ];

        if ($amount !== null && $amount > 0) {
            $payload['amount'] = round($amount, 2);
        }

        return $this->postJson('op/create', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrderStatus(string $orderId): array
    {
        return $this->get('op/status', ['order_id' => $orderId]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $endpoint, array $query = []): array
    {
        $this->assertConfigured();

        $url = $this->baseUrl() . '/' . $this->publicKey() . '/' . ltrim($endpoint, '/');
        $sign = $this->sign(null);

        try {
            $response = Http::timeout((int) config('fkwallet.timeout_seconds', 20))
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => "Bearer {$sign}",
                ])
                ->get($url, $query);
        } catch (Throwable $e) {
            throw new PaymentGatewayException("FKWallet GET /{$endpoint} connection error: {$e->getMessage()}", 0, $e);
        }

        if (! $response->successful()) {
            $msg = $response->json('message') ?? "HTTP {$response->status()}";
            throw new PaymentGatewayException("FKWallet GET /{$endpoint} failed: {$msg}");
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new PaymentGatewayException("FKWallet GET /{$endpoint} returned invalid JSON.");
        }

        if (isset($json['status']) && $json['status'] !== 'ok') {
            $msg = (string) ($json['message'] ?? $json['error'] ?? 'Unknown API error');
            throw new PaymentGatewayException("FKWallet GET /{$endpoint} error: {$msg}");
        }

        return $json;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function postJson(string $endpoint, array $payload): array
    {
        $this->assertConfigured();

        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($rawBody === false) {
            throw new PaymentGatewayException('Failed to encode FKWallet JSON payload.');
        }

        $url = $this->baseUrl() . '/' . $this->publicKey() . '/' . ltrim($endpoint, '/');
        $sign = $this->sign($rawBody);

        try {
            $response = Http::timeout((int) config('fkwallet.timeout_seconds', 20))
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Authorization' => "Bearer {$sign}",
                ])
                ->withBody($rawBody, 'application/json')
                ->post($url);
        } catch (Throwable $e) {
            throw new PaymentGatewayException("FKWallet POST /{$endpoint} connection error: {$e->getMessage()}", 0, $e);
        }

        $json = $response->json();
        if (! $response->successful() || ! is_array($json) || ($json['status'] ?? null) !== 'ok') {
            $msg = is_array($json)
                ? (string) ($json['message'] ?? $json['error'] ?? "HTTP {$response->status()}")
                : "HTTP {$response->status()}";
            throw new PaymentGatewayException("FKWallet POST /{$endpoint} failed: {$msg}");
        }

        return $json;
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('FKWallet API keys (public_key / private_key) are not configured.');
        }
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('fkwallet.fkwallet.base_url', 'https://api.fkwallet.io/v1'), '/');
    }

    private function publicKey(): string
    {
        return trim((string) config('fkwallet.fkwallet.public_key', ''));
    }

    private function privateKey(): string
    {
        return trim((string) config('fkwallet.fkwallet.private_key', ''));
    }
}
