<?php

namespace Database\Seeders;

use App\Services\Settings\SettingsService;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(SettingsService $settings): void
    {
        $defaults = [
            ['group' => 'store', 'key' => 'store.brand_name', 'value' => config('store.brand_name', 'VaultKey Digital'), 'type' => 'string'],
            ['group' => 'store', 'key' => 'store.brand_domain', 'value' => config('store.brand_domain', 'vaultkey.store'), 'type' => 'string'],
            ['group' => 'store', 'key' => 'store.support_email', 'value' => config('store.support_email', 'support@vaultkey.store'), 'type' => 'string'],
            ['group' => 'store', 'key' => 'store.support_telegram', 'value' => config('store.support_telegram', '@vaultkey_support'), 'type' => 'string'],
            ['group' => 'store', 'key' => 'store.currency', 'value' => 'USD', 'type' => 'string'],

            ['group' => 'seo', 'key' => 'seo.default_title', 'value' => 'VaultKey Digital — Digital Gift Cards & Game Codes', 'type' => 'string'],
            ['group' => 'seo', 'key' => 'seo.default_description', 'value' => 'Independent international digital goods store for PlayStation gift cards, subscriptions, and game codes with instant encrypted delivery.', 'type' => 'string'],
            ['group' => 'seo', 'key' => 'seo.google_analytics_id', 'value' => '', 'type' => 'string'],
            ['group' => 'seo', 'key' => 'seo.google_site_verification', 'value' => '', 'type' => 'string'],

            ['group' => 'payments', 'key' => 'payments.fkwallet_mode', 'value' => config('fkwallet.mode', 'fk_merchant'), 'type' => 'string'],
            ['group' => 'notifications', 'key' => 'notifications.email_enabled', 'value' => '1', 'type' => 'boolean'],
            ['group' => 'notifications', 'key' => 'notifications.telegram_enabled', 'value' => '0', 'type' => 'boolean'],
        ];

        foreach ($defaults as $item) {
            if ($settings->get($item['key']) === null) {
                $settings->set(
                    key: $item['key'],
                    value: $item['type'] === 'boolean' ? (bool) $item['value'] : $item['value'],
                    group: $item['group'],
                    encrypt: false,
                    type: $item['type'],
                );
            }
        }
    }
}
