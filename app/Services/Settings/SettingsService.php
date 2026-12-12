<?php

namespace App\Services\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SettingsService
{
    private const CACHE_PREFIX = 'store_setting:';

    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever(self::CACHE_PREFIX . $key, function () use ($key, $default) {
            $setting = Setting::query()->where('key', $key)->first();

            if (! $setting) {
                return $default;
            }

            $raw = $setting->is_encrypted && $setting->value !== null
                ? Crypt::decryptString($setting->value)
                : $setting->value;

            return match ($setting->type) {
                'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
                'integer' => (int) $raw,
                'float' => (float) $raw,
                'json' => json_decode((string) $raw, true) ?? $default,
                default => $raw ?? $default,
            };
        });
    }

    public function set(
        string $key,
        mixed $value,
        string $group = 'general',
        bool $encrypt = false,
        string $type = 'string',
    ): Setting {
        $serialized = match ($type) {
            'boolean' => $value ? '1' : '0',
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => $value === null ? null : (string) $value,
        };

        $storedValue = ($encrypt && $serialized !== null)
            ? Crypt::encryptString($serialized)
            : $serialized;

        $setting = Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $storedValue,
                'is_encrypted' => $encrypt,
                'type' => $type,
            ]
        );

        Cache::forget(self::CACHE_PREFIX . $key);
        Cache::forget(self::CACHE_PREFIX . 'group:' . $group);

        return $setting;
    }

    public function brandName(): string
    {
        return (string) $this->get('store.brand_name', config('store.brand_name', 'VaultKey Digital'));
    }

    public function getGroup(string $group): array
    {
        return Cache::rememberForever(self::CACHE_PREFIX . 'group:' . $group, function () use ($group) {
            $settings = Setting::query()->where('group', $group)->get();
            $result = [];

            foreach ($settings as $setting) {
                $result[$setting->key] = $this->get($setting->key);
            }

            return $result;
        });
    }
}
