<?php

namespace App\Http\Middleware;

use App\Support\Auth\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Strict response headers for every web response (security plan 4.8):
     * a nonce-based content security policy with no unsafe-inline, no
     * framing, and no third-party origins.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $self = "'self'";
        $hot = $this->hotOrigin();
        // Cloudflare Turnstile, only when it is configured (Safwan's decision, 7 Dec 2026).
        $challenge = Turnstile::enabled() ? 'https://challenges.cloudflare.com' : '';

        $policy = [
            'default-src' => $self,
            'script-src' => trim("{$self} 'nonce-{$nonce}' {$hot} {$challenge}"),
            'style-src' => trim("{$self} 'nonce-{$nonce}' {$hot}"),
            'img-src' => "{$self} data:",
            'font-src' => trim("{$self} {$hot}"),
            'connect-src' => trim("{$self} {$this->hotSocket($hot)}"),
            'media-src' => $self,
            'object-src' => "'none'",
            'base-uri' => $self,
            'form-action' => $self,
            'frame-ancestors' => "'none'",
            'frame-src' => $challenge === '' ? "'none'" : $challenge,
        ];

        $csp = collect($policy)->map(fn (string $value, string $key) => "{$key} {$value}")->implode('; ');

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'X-XSS-Protection' => '0',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }

    /**
     * The Vite dev server origin, only while `npm run dev` is running locally.
     */
    private function hotOrigin(): string
    {
        $file = public_path('hot');

        if (! app()->isLocal() || ! is_file($file)) {
            return '';
        }

        return trim((string) file_get_contents($file));
    }

    private function hotSocket(string $origin): string
    {
        return $origin === '' ? '' : preg_replace('/^http/', 'ws', $origin);
    }
}
