<?php

namespace App\Services\Telegram;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\TelegramUser;
use RuntimeException;

class TelegramUserService
{
    /**
     * @param  array<string, mixed>  $from
     */
    public function upsertFromPayload(array $from): TelegramUser
    {
        $telegramId = (int) ($from['id'] ?? 0);
        if ($telegramId <= 0) {
            throw new RuntimeException('Invalid Telegram user payload: missing id.');
        }

        $languageCode = isset($from['language_code']) ? strtolower(trim((string) $from['language_code'])) : null;
        $username = isset($from['username']) && trim((string) $from['username']) !== ''
            ? ltrim(trim((string) $from['username']), '@')
            : null;
        $firstName = isset($from['first_name']) ? mb_substr(trim((string) $from['first_name']), 0, 120) : null;
        $lastName = isset($from['last_name']) ? mb_substr(trim((string) $from['last_name']), 0, 120) : null;

        $existing = TelegramUser::query()->where('telegram_id', $telegramId)->first();

        if ($existing) {
            $existing->fill([
                'username' => $username ?: $existing->username,
                'first_name' => $firstName ?: $existing->first_name,
                'last_name' => $lastName ?: $existing->last_name,
                'language_code' => $languageCode ?: $existing->language_code,
                'last_active_at' => now(),
            ]);

            if (empty($existing->contact_telegram) && $username) {
                $existing->contact_telegram = '@' . $username;
            }
            if (empty($existing->contact_name)) {
                $full = trim(($firstName ?? '') . ' ' . ($lastName ?? ''));
                if ($full !== '') {
                    $existing->contact_name = $full;
                }
            }

            $existing->save();

            return $existing;
        }

        $detectedLocale = $this->mapLanguageCode($languageCode);
        $fullName = trim(($firstName ?? '') . ' ' . ($lastName ?? ''));

        $tgUser = TelegramUser::create([
            'telegram_id' => $telegramId,
            'username' => $username,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'language_code' => $languageCode,
            'preferred_locale' => $detectedLocale,
            'contact_name' => $fullName !== '' ? $fullName : null,
            'contact_telegram' => $username ? '@' . $username : null,
            'last_active_at' => now(),
        ]);

        // Auto-link if a customer record already has this telegram_user_id
        $customer = Customer::query()->where('telegram_user_id', $telegramId)->first();
        if ($customer) {
            $tgUser->update(['customer_id' => $customer->id]);
        }

        return $tgUser;
    }

    public function setLocale(TelegramUser $user, string $locale): TelegramUser
    {
        $supported = array_keys(config('store.locales', ['en' => []]));
        $normalized = in_array($locale, $supported, true) ? $locale : config('store.default_locale', 'en');

        $user->update(['preferred_locale' => $normalized]);

        if ($user->customer_id) {
            Customer::query()
                ->where('id', $user->customer_id)
                ->update(['preferred_locale' => $normalized]);
        }

        return $user->fresh();
    }

    public function resolveOrCreateCustomer(
        TelegramUser $user,
        string $name,
        string $email,
        ?string $telegramContact = null,
    ): Customer {
        $normalizedEmail = strtolower(trim($email));
        $normalizedName = trim($name) !== '' ? trim($name) : $user->displayName();
        $normalizedTg = $telegramContact !== null && trim($telegramContact) !== ''
            ? trim($telegramContact)
            : $user->displayContact();

        $user->update([
            'contact_name' => $normalizedName,
            'contact_email' => $normalizedEmail,
            'contact_telegram' => $normalizedTg,
        ]);

        // 1. Existing linked customer for this Telegram user
        $customer = $user->customer_id ? Customer::query()->find($user->customer_id) : null;
        if (! $customer) {
            $customer = Customer::query()->where('telegram_user_id', $user->telegram_id)->first();
        }

        if ($customer) {
            $updates = [
                'telegram_user_id' => $user->telegram_id,
                'telegram_username' => $user->username,
                'preferred_locale' => $user->preferred_locale,
            ];
            if (empty($customer->telegram)) {
                $updates['telegram'] = $normalizedTg;
            }
            $customer->update($updates);
            if ($user->customer_id !== $customer->id) {
                $user->update(['customer_id' => $customer->id]);
            }

            return $customer;
        }

        // 2. Existing customer by email — only bind telegram_user_id if NOT owned by another Telegram user
        $byEmail = Customer::query()->whereRaw('LOWER(email) = ?', [$normalizedEmail])->first();
        if ($byEmail) {
            if ($byEmail->telegram_user_id !== null && (int) $byEmail->telegram_user_id !== (int) $user->telegram_id) {
                throw new RuntimeException('This email is already linked to another Telegram account.');
            }

            $byEmail->update([
                'telegram' => $byEmail->telegram ?: $normalizedTg,
                'telegram_username' => $user->username ?: $byEmail->telegram_username,
                'preferred_locale' => $user->preferred_locale,
            ]);

            return $byEmail;
        }

        // 3. Create new Customer linked to this Telegram user
        $created = Customer::create([
            'name' => $normalizedName,
            'email' => $normalizedEmail,
            'telegram' => $normalizedTg,
            'telegram_user_id' => $user->telegram_id,
            'telegram_username' => $user->username,
            'preferred_locale' => $user->preferred_locale,
            'status' => CustomerStatus::Active,
        ]);

        $user->update(['customer_id' => $created->id]);

        return $created;
    }

    public function mapLanguageCode(?string $code): string
    {
        if (! $code) {
            return (string) config('store.default_locale', 'en');
        }

        $primary = strtolower(explode('-', explode('_', $code)[0])[0]);
        $supported = array_keys(config('store.locales', ['en' => []]));

        if (in_array($primary, $supported, true)) {
            return $primary;
        }

        return match ($primary) {
            'uk', 'be', 'kk' => 'ru',
            'az' => 'tr',
            default => (string) config('store.default_locale', 'en'),
        };
    }
}
