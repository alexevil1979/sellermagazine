<?php

namespace App\Services\Orders;

use App\Models\Product;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductFieldsValidator
{
    /**
     * Validate and normalize dynamic supplier/product fields for an order item.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     *
     * @throws ValidationException
     */
    public function validate(Product $product, array $input): array
    {
        $definitions = is_array($product->required_fields) ? $product->required_fields : [];
        if ($definitions === []) {
            return [];
        }

        $rules = [];
        $attributes = [];

        foreach ($definitions as $field) {
            $key = (string) ($field['key'] ?? '');
            if ($key === '') {
                continue;
            }

            $fieldRule = ! empty($field['required'])
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'];

            if (! empty($field['values']) && is_array($field['values'])) {
                $allowed = [];
                foreach ($field['values'] as $opt) {
                    if (is_array($opt)) {
                        $allowed[] = (string) ($opt['value'] ?? $opt['id'] ?? $opt['key'] ?? '');
                    } else {
                        $allowed[] = (string) $opt;
                    }
                }
                $allowed = array_values(array_filter($allowed, fn (string $v): bool => $v !== ''));
                if ($allowed !== []) {
                    $fieldRule[] = Rule::in($allowed);
                }
            }

            if (! empty($field['regex']) && is_string($field['regex'])) {
                $safeRegex = $this->normalizeSafeRegex($field['regex']);
                if ($safeRegex !== null) {
                    $fieldRule[] = 'regex:' . $safeRegex;
                }
            }

            $rules[$key] = $fieldRule;
            $attributes[$key] = (string) ($field['label'] ?? $field['placeholder'] ?? $key);
        }

        if ($rules === []) {
            return [];
        }

        $validated = Validator::make($input, $rules, [], $attributes)->validate();

        $clean = [];
        foreach ($validated as $k => $v) {
            if ($v !== null && trim((string) $v) !== '') {
                $clean[(string) $k] = trim((string) $v);
            }
        }

        return $clean;
    }

    public function normalizeSafeRegex(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '/') && preg_match('/^\/.+\/[imsxuADU]*$/', $trimmed)) {
            if (@preg_match($trimmed, '') !== false) {
                return $trimmed;
            }
        }

        $candidate = '/' . str_replace('/', '\/', $trimmed) . '/u';
        if (@preg_match($candidate, '') !== false) {
            return $candidate;
        }

        $fallback = '/' . str_replace('/', '\/', $trimmed) . '/';

        return @preg_match($fallback, '') !== false ? $fallback : null;
    }
}
