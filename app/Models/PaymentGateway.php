<?php

namespace App\Models;

use App\Services\Audit\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $fillable = [
        'code',
        'name',
        'enabled',
        'test_mode',
        'sort_order',
        'min_amount_usd',
        'extra_commission_percent',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'test_mode' => 'boolean',
            'sort_order' => 'integer',
            'min_amount_usd' => 'decimal:2',
            'extra_commission_percent' => 'decimal:2',
            'config' => 'encrypted:array',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $gateway): void {
            if (! auth()->check()) {
                return;
            }

            try {
                $config = is_array($gateway->config) ? $gateway->config : [];
                app(AuditLogService::class)->log(
                    action: 'payment_gateway.updated',
                    auditable: $gateway,
                    oldValues: [
                        'enabled' => (bool) $gateway->getOriginal('enabled'),
                        'test_mode' => (bool) $gateway->getOriginal('test_mode'),
                        'min_amount_usd' => (string) $gateway->getOriginal('min_amount_usd'),
                        'extra_commission_percent' => (string) $gateway->getOriginal('extra_commission_percent'),
                    ],
                    newValues: [
                        'code' => $gateway->code,
                        'enabled' => (bool) $gateway->enabled,
                        'test_mode' => (bool) $gateway->test_mode,
                        'min_amount_usd' => (string) $gateway->min_amount_usd,
                        'extra_commission_percent' => (string) $gateway->extra_commission_percent,
                        'config_keys' => array_values(array_keys($config)),
                    ],
                    actor: auth()->user(),
                );
            } catch (\Throwable) {
                // Never break admin toggle/save if audit logging is unavailable
            }
        });
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }

    public function cfg(string $key, mixed $default = null): mixed
    {
        $cfg = is_array($this->config) ? $this->config : [];

        return data_get($cfg, $key, $default);
    }

    public function chargeUsdFor(float $baseUsd): float
    {
        $base = round(max(0.0, $baseUsd), 2);
        $percent = max(0.0, min(100.0, (float) $this->extra_commission_percent));
        if ($percent <= 0.0) {
            return $base;
        }

        return round($base * (1.0 + ($percent / 100.0)), 2);
    }

    public function webhookSlug(): string
    {
        $code = strtolower(trim((string) $this->code));

        return match (true) {
            in_array($code, ['fk_merchant', 'freekassa', 'freekassa_sbp', 'freekassa_card', 'freekassa_world_card'], true) => 'freekassa',
            in_array($code, ['friendlypay', 'friendlypay_card', 'friendlypay_sbp'], true) => 'friendlypay',
            in_array($code, ['overpay', 'overpay_card'], true) => 'overpay',
            default => $code,
        };
    }

    public function webhookUrl(): string
    {
        if ($this->code === 'fk_merchant') {
            return url('/api/v1/webhooks/fkwallet');
        }

        return url('/api/v1/webhooks/payments/' . $this->webhookSlug());
    }
}
