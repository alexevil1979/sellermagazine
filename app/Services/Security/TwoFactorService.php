<?php

namespace App\Services\Security;

use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Settings\SettingsService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    private Google2FA $google2fa;

    public function __construct(
        private readonly SettingsService $settings,
        private readonly AuditLogService $auditLogService,
    ) {
        $this->google2fa = new Google2FA();
    }

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function generateQrCodeSvg(User $user, string $secret): string
    {
        $issuer = $this->settings->brandName();
        $otpAuthUrl = $this->google2fa->getQRCodeUrl($issuer, $user->email, $secret);

        $renderer = new ImageRenderer(
            new RendererStyle(220),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);

        return $writer->writeString($otpAuthUrl);
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5) . '-' . Str::random(5));
        }

        return $codes;
    }

    public function verifyCode(string $secret, string $code): bool
    {
        $normalized = preg_replace('/\s+/', '', $code) ?? '';
        if ($normalized === '') {
            return false;
        }

        return (bool) $this->google2fa->verifyKey($secret, $normalized, 1);
    }

    /**
     * @return list<string>
     */
    public function enableForUser(User $user, string $secret, string $code): array
    {
        if (! $this->verifyCode($secret, $code)) {
            throw new InvalidArgumentException('Invalid authenticator verification code.');
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $user->update([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->auditLogService->log(
            action: 'user.2fa_enabled',
            auditable: $user,
            actor: $user,
        );

        return $recoveryCodes;
    }

    public function verifyForUser(User $user, string $codeOrRecovery): bool
    {
        $secret = (string) $user->two_factor_secret;
        if ($secret === '') {
            return false;
        }

        if ($this->verifyCode($secret, $codeOrRecovery)) {
            return true;
        }

        $candidate = strtoupper(trim($codeOrRecovery));
        $recoveryCodes = (array) ($user->two_factor_recovery_codes ?? []);

        foreach ($recoveryCodes as $idx => $storedCode) {
            if (hash_equals(strtoupper((string) $storedCode), $candidate)) {
                unset($recoveryCodes[$idx]);
                $user->update(['two_factor_recovery_codes' => array_values($recoveryCodes)]);

                $this->auditLogService->log(
                    action: 'user.2fa_recovery_used',
                    auditable: $user,
                    actor: $user,
                );

                return true;
            }
        }

        return false;
    }

    public function resetForUser(User $targetUser, User $actor): void
    {
        $targetUser->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        $this->auditLogService->log(
            action: 'user.2fa_reset',
            auditable: $targetUser,
            actor: $actor,
        );
    }
}
