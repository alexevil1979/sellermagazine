<?php

namespace App\Services\Payments\Support;

final class FriendlyPaySignature
{
    public static function sign(
        int|string $timestamp,
        string $nonce,
        ?string $body,
        string $secretKey,
        string $encoding = 'hex',
    ): string {
        $stringToSign = self::stringToSign($timestamp, $nonce, $body);
        $raw = hash_hmac('sha256', $stringToSign, $secretKey, true);

        return match (strtolower(trim($encoding))) {
            'base64' => base64_encode($raw),
            default => bin2hex($raw),
        };
    }

    public static function verify(
        int|string $timestamp,
        string $nonce,
        ?string $body,
        string $secretKey,
        string $receivedSignature,
        string $encoding = 'hex',
    ): bool {
        $receivedSignature = trim($receivedSignature);
        if ($receivedSignature === '') {
            return false;
        }

        $expected = self::sign($timestamp, $nonce, $body, $secretKey, $encoding);

        return hash_equals(strtolower($expected), strtolower($receivedSignature));
    }

    public static function stringToSign(int|string $timestamp, string $nonce, ?string $body): string
    {
        $body = $body ?? '';
        if ($body === '') {
            return (string) $timestamp . '_' . $nonce;
        }

        return (string) $timestamp . '_' . $nonce . '_' . $body;
    }
}
