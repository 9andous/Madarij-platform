<?php

namespace App\Support\Auth;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cloudflare Turnstile on the sign-in form (security plan 4.1). Off until both
 * keys are configured; when on, a missing or failed token is refused, and an
 * unreachable verifier fails closed.
 */
final class Turnstile
{
    public static function enabled(): bool
    {
        return filled(config('madarij.turnstile.site_key')) && filled(config('madarij.turnstile.secret'));
    }

    public static function passes(?string $token, ?string $ip): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (blank($token) || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('madarij.turnstile.secret'),
                'response' => $token,
                'remoteip' => $ip,
            ]);
        } catch (Throwable) {
            return false;
        }

        return $response->ok() && $response->json('success') === true;
    }
}
