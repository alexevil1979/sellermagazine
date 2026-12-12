<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    private const SENSITIVE_KEYS = [
        'password',
        'code',
        'plain_code',
        'code_encrypted',
        'code_hash',
        'secret',
        'token',
        'public_access_token_hash',
        'private_key',
        'api_key',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'contract_details',
    ];

    public function log(
        string $action,
        ?Model $auditable = null,
        array $oldValues = [],
        array $newValues = [],
        ?User $actor = null,
        string $actorType = 'user',
    ): AuditLog {
        $resolvedUser = $actor;
        if ($resolvedUser === null && auth()->check() && auth()->user() instanceof User) {
            $resolvedUser = auth()->user();
        }

        $request = app()->bound('request') ? request() : null;

        return AuditLog::create([
            'user_id' => $resolvedUser?->id,
            'actor_type' => $resolvedUser ? 'user' : $actorType,
            'action' => $action,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues !== [] ? $this->scrub($oldValues) : null,
            'new_values' => $newValues !== [] ? $this->scrub($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 512) : null,
            'created_at' => now(),
        ]);
    }

    private function scrub(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if ($this->isSensitiveKey($normalizedKey)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            $clean[$key] = is_array($value) ? $this->scrub($value) : $value;
        }

        return $clean;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
