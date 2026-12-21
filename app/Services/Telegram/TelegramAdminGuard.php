<?php

namespace App\Services\Telegram;

use App\Models\User;
use App\Services\Settings\SettingsService;

class TelegramAdminGuard
{
    public function __construct(
        private readonly SettingsService $settings,
    ) {
    }

    /**
     * @return list<int>
     */
    public function allowedAdminIds(): array
    {
        $fromSettings = (string) $this->settings->get('telegram.admin_ids', '');
        if (trim($fromSettings) !== '') {
            $parsed = array_values(array_filter(array_map(
                fn (string $v): int => (int) trim($v),
                explode(',', $fromSettings)
            ), fn (int $id): bool => $id > 0));

            if ($parsed !== []) {
                return $parsed;
            }
        }

        return array_values(array_map('intval', (array) config('telegram.admin_ids', [])));
    }

    /**
     * Resolve an authorized staff User for Telegram Admin console.
     * Requires BOTH allowlisted Telegram ID AND an active RBAC staff User linked to that Telegram ID.
     */
    public function resolveAdminUser(int $telegramId): ?User
    {
        if ($telegramId <= 0) {
            return null;
        }

        $allowed = $this->allowedAdminIds();
        if (! in_array($telegramId, $allowed, true)) {
            return null;
        }

        return User::query()
            ->where('telegram_user_id', $telegramId)
            ->where('is_active', true)
            ->first();
    }

    public function isAdmin(int $telegramId): bool
    {
        return $this->resolveAdminUser($telegramId) !== null;
    }
}
