<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiClient
{
    public const COOLDOWN_QUOTA = 60;
    public const COOLDOWN_QUOTA_DAILY = 3600;
    public const COOLDOWN_OVERLOADED = 30;
    public const COOLDOWN_GONE = 86400;

    private ?string $lastError = null;
    private ?int $lastStatus = null;
    private ?string $lastModel = null;

    public function __construct(
        private readonly HttpFactory $http,
    ) {
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function getLastModel(): ?string
    {
        return $this->lastModel;
    }

    public function isConfigured(): bool
    {
        return $this->geminiConfigured() || $this->fallbackProviderConfigured();
    }

    public function geminiConfigured(): bool
    {
        return trim((string) config('support_ai.gemini.api_key', '')) !== '';
    }

    public function fallbackProviderConfigured(): bool
    {
        return trim((string) config('support_ai.fallback_provider.api_key', '')) !== '';
    }

    /**
     * @return array<int, string>
     */
    public function modelChain(): array
    {
        $chain = [trim((string) config('support_ai.gemini.model', 'gemini-2.5-flash'))];
        foreach ((array) config('support_ai.gemini.fallback_models', []) as $model) {
            $chain[] = trim((string) $model);
        }

        return array_values(array_unique(array_filter($chain, static fn (string $m): bool => $m !== '')));
    }

    public function generateText(
        string $systemPrompt,
        string $userPrompt,
        ?int $timeoutSeconds = null,
        bool $jsonMode = false,
    ): ?string {
        $this->lastError = null;
        $this->lastModel = null;
        $errors = [];

        if ($this->geminiConfigured()) {
            $chain = $this->modelChain();
            $available = array_values(array_filter(
                $chain,
                fn (string $m): bool => ! Cache::has($this->cooldownKey($m))
            ));
            if ($available === []) {
                $available = [$chain[0]];
            }

            foreach ($available as $model) {
                $text = $this->requestModel($model, $systemPrompt, $userPrompt, $timeoutSeconds, $jsonMode);
                if ($text !== null) {
                    $this->lastModel = $model;

                    return $text;
                }

                $errors[] = $model . ': ' . $this->redact((string) $this->lastError);
                $cooldown = $this->cooldownFor($this->lastStatus, (string) $this->lastError);
                if ($cooldown === null) {
                    break;
                }
                Cache::put($this->cooldownKey($model), true, $cooldown);
            }
        } else {
            $errors[] = 'gemini_not_configured';
        }

        if ($this->fallbackProviderConfigured()) {
            $text = $this->requestFallbackProvider($systemPrompt, $userPrompt, $timeoutSeconds, $jsonMode);
            if ($text !== null) {
                $this->lastModel = 'fallback:' . config('support_ai.fallback_provider.model');

                return $text;
            }
            $errors[] = 'fallback: ' . $this->redact((string) $this->lastError);
        }

        $this->lastError = implode(' | ', $errors);
        Log::warning('support_ai.all_models_failed', ['errors' => mb_substr($this->lastError, 0, 800)]);

        return null;
    }

    public function cooldownFor(?int $status, string $error): ?int
    {
        if ($status === 429) {
            if (preg_match('/retry in ([0-9.]+)s/i', $error, $m)) {
                return max(10, (int) ceil((float) $m[1]));
            }

            return str_contains($error, 'PerDay') ? self::COOLDOWN_QUOTA_DAILY : self::COOLDOWN_QUOTA;
        }
        if ($status === 404) {
            return self::COOLDOWN_GONE;
        }
        if ($status !== null && $status >= 500) {
            return self::COOLDOWN_OVERLOADED;
        }
        if ($status === null && str_starts_with($error, 'connection')) {
            return self::COOLDOWN_OVERLOADED;
        }

        return null;
    }

    private function requestModel(
        string $model,
        string $systemPrompt,
        string $userPrompt,
        ?int $timeoutSeconds,
        bool $jsonMode,
    ): ?string {
        $this->lastError = null;
        $this->lastStatus = null;

        $apiKey = trim((string) config('support_ai.gemini.api_key', ''));
        $baseUrl = rtrim((string) config('support_ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(10, $timeoutSeconds ?? (int) config('support_ai.gemini.timeout', 35));

        $generationConfig = [
            'temperature' => (float) config('support_ai.gemini.temperature', 0.25),
            'maxOutputTokens' => (int) config('support_ai.gemini.max_output_tokens', 2048),
        ];
        if ($jsonMode) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        try {
            $response = $this->http
                ->asJson()
                ->timeout($timeout)
                ->post(sprintf('%s/models/%s:generateContent?key=%s', $baseUrl, $model, $apiKey), [
                    'system_instruction' => [
                        'parts' => [
                            ['text' => $systemPrompt],
                        ],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $userPrompt],
                            ],
                        ],
                    ],
                    'generationConfig' => $generationConfig,
                ]);
        } catch (Throwable $e) {
            $this->lastError = 'connection: ' . $this->redact($e->getMessage());

            return null;
        }

        if (! $response->successful()) {
            $this->lastStatus = $response->status();
            $message = (string) (data_get($response->json(), 'error.message') ?: $response->body());
            $this->lastError = 'http_' . $response->status() . ': ' . mb_substr($this->redact($message), 0, 300);

            return null;
        }

        $parts = (array) data_get($response->json(), 'candidates.0.content.parts', []);
        $chunks = [];
        foreach ($parts as $part) {
            if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        $text = trim(implode("\n", $chunks));
        if ($text === '') {
            $this->lastError = 'empty_text:' . (string) data_get($response->json(), 'candidates.0.finishReason', 'unknown');

            return null;
        }

        return $text;
    }

    private function requestFallbackProvider(
        string $systemPrompt,
        string $userPrompt,
        ?int $timeoutSeconds,
        bool $jsonMode,
    ): ?string {
        $this->lastStatus = null;
        $baseUrl = rtrim((string) config('support_ai.fallback_provider.base_url', 'https://openrouter.ai/api/v1'), '/');
        $model = (string) config('support_ai.fallback_provider.model', 'openai/gpt-4o-mini');
        $timeout = max(10, $timeoutSeconds ?? (int) config('support_ai.fallback_provider.timeout', 40));

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
            'temperature' => (float) config('support_ai.gemini.temperature', 0.25),
            'max_tokens' => (int) config('support_ai.gemini.max_output_tokens', 2048),
        ];
        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $response = $this->http
                ->asJson()
                ->withToken(trim((string) config('support_ai.fallback_provider.api_key', '')))
                ->timeout($timeout)
                ->post($baseUrl . '/chat/completions', $payload);
        } catch (Throwable $e) {
            $this->lastError = 'connection: ' . $this->redact($e->getMessage());

            return null;
        }

        if (! $response->successful()) {
            $this->lastStatus = $response->status();
            $message = (string) (data_get($response->json(), 'error.message') ?: $response->body());
            $this->lastError = 'http_' . $response->status() . ': ' . mb_substr($this->redact($message), 0, 300);

            return null;
        }

        $text = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
        if ($text === '') {
            $this->lastError = 'empty_text:fallback';

            return null;
        }

        return $text;
    }

    private function cooldownKey(string $model): string
    {
        return 'ai:gemini:cooldown:' . $model;
    }

    private function redact(string $text): string
    {
        return (string) preg_replace('/key=[^&\s"\']+/i', 'key=[REDACTED]', $text);
    }
}
