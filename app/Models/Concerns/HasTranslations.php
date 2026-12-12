<?php

namespace App\Models\Concerns;

trait HasTranslations
{
    /**
     * Resolve a localized value from a JSON-casted attribute.
     */
    public function t(string $attribute, ?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $fallback = config('store.fallback_locale', 'en');
        $translations = $this->getAttribute($attribute);

        if (is_string($translations)) {
            return $translations;
        }

        if (! is_array($translations) || $translations === []) {
            return '';
        }

        if (! empty($translations[$locale]) && is_string($translations[$locale])) {
            return $translations[$locale];
        }

        if (! empty($translations[$fallback]) && is_string($translations[$fallback])) {
            return $translations[$fallback];
        }

        foreach ($translations as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return '';
    }
}
