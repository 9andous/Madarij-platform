<?php

namespace App\Support\Auth;

/**
 * Time-based one-time passwords (RFC 6238, SHA-1, 6 digits, 30 seconds),
 * the format every authenticator app reads. No third-party library.
 */
final class Totp
{
    public const PERIOD = 30;

    public static function generateSecret(): string
    {
        return Base32::encode(random_bytes(20));
    }

    public static function code(string $secret, int $timestamp): string
    {
        return self::codeForStep($secret, intdiv($timestamp, self::PERIOD));
    }

    /**
     * Returns the matching time step, or null. Accepts one step of clock
     * drift either way and never a step at or before $lastStep (no replay).
     */
    public static function verify(string $secret, string $code, ?int $timestamp = null, ?int $lastStep = null): ?int
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $step = intdiv($timestamp ?? time(), self::PERIOD);

        foreach ([$step - 1, $step, $step + 1] as $candidate) {
            if ($lastStep !== null && $candidate <= $lastStep) {
                continue;
            }

            if (hash_equals(self::codeForStep($secret, $candidate), $code)) {
                return $candidate;
            }
        }

        return null;
    }

    public static function uri(string $secret, string $account): string
    {
        return 'otpauth://totp/'.rawurlencode('Madarij:'.$account)
            .'?secret='.$secret.'&issuer=Madarij&period='.self::PERIOD.'&digits=6&algorithm=SHA1';
    }

    private static function codeForStep(string $secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('N2', 0, $step), Base32::decode($secret), true);
        $offset = ord($hash[19]) & 0x0F;

        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3]);

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
